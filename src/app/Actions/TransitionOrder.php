<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusChanged;
use App\Exceptions\InvalidOrderTransition;
use App\Menu\MenuCache;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * El ÚNICO lugar donde cambia el estado de un pedido (RN-16).
 *
 * - Bloquea la fila del pedido (RN-15): si dos operadores aceptan a la vez,
 *   el segundo espera, ve el estado ya cambiado y falla.
 * - Valida el grafo (RN-10, RN-11), quién lo hace (OrderPolicy::transition)
 *   y el motivo obligatorio.
 * - Marca la hora del estado y guarda el historial (RN-13, RF-PED-07).
 * - Efectos en el pago: efectivo → pagado al entregar (RN-30);
 *   tarjeta → reembolsado si se rechaza o cancela (RN-33).
 *
 * $by = null significa "el sistema" (rechazo automático, RF-AUTO-01).
 */
class TransitionOrder
{
    /**
     * @param  int|null  $prepMinutes  Solo al aceptar (RN-41).
     */
    public function handle(Order $order, OrderStatus $to, ?User $by, ?string $reason = null, ?int $prepMinutes = null): Order
    {
        return DB::transaction(function () use ($order, $to, $by, $reason, $prepMinutes) {
            /** @var Order $locked */
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($to, $locked->type)) {
                throw InvalidOrderTransition::between($from, $to);
            }

            if ($by) {
                Gate::forUser($by)->authorize('transition', [$locked, $to]);
            }

            $reason = trim((string) $reason) ?: null;
            if ($this->needsReason($from, $to) && $reason === null) {
                throw InvalidOrderTransition::because(__('Indica el motivo.'));
            }

            if ($to === OrderStatus::OnTheWay && ! $locked->courier_id) {
                throw InvalidOrderTransition::because(__('Asigna un repartidor antes de despachar el pedido.'));
            }

            if ($to === OrderStatus::Accepted) {
                $this->accept($locked, $prepMinutes);
            }

            $locked->status = $to;
            if ($column = $to->timestampColumn()) {
                $locked->{$column} = now();
            }
            if ($to->requiresReason()) {
                $locked->cancel_reason = $reason;
            }
            $locked->save();

            $this->updatePayment($locked, $to);
            $this->restoreStock($locked, $to);

            $locked->statusHistory()->create([
                'user_id' => $by?->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $reason,
            ]);

            // RN-14 (se despacha al confirmar la transacción: ShouldDispatchAfterCommit).
            OrderStatusChanged::dispatch($locked, $from, $to, $by?->id);

            return $locked;
        });
    }

    /**
     * Motivo obligatorio: rechazar, marcar fallido y cancelar un pedido ya aceptado.
     * El cliente cancela su pedido pendiente sin dar motivo (RN-10).
     */
    private function needsReason(OrderStatus $from, OrderStatus $to): bool
    {
        return in_array($to, [OrderStatus::Rejected, OrderStatus::Failed], true)
            || ($to === OrderStatus::Cancelled && $from !== OrderStatus::Pending);
    }

    /**
     * RN-40 / RN-41: hora estimada = ahora + preparación + tiempo de la zona.
     */
    private function accept(Order $order, ?int $prepMinutes): void
    {
        $min = config('delivery.orders.prep_minutes_min');
        $max = config('delivery.orders.prep_minutes_max');
        $prep = $prepMinutes ?? $order->prep_minutes;

        if ($prep < $min || $prep > $max) {
            throw InvalidOrderTransition::because(__('Los minutos de preparación deben estar entre :min y :max.', ['min' => $min, 'max' => $max]));
        }

        $eta = $order->type === OrderType::Delivery ? (int) $order->deliveryZone?->eta_minutes : 0;

        $order->prep_minutes = $prep;
        $order->estimated_at = now()->addMinutes($prep + $eta);
    }

    private function updatePayment(Order $order, OrderStatus $to): void
    {
        $payment = $order->payment()->lockForUpdate()->first();
        if (! $payment) {
            return;
        }

        if ($to === OrderStatus::Delivered && $payment->method === PaymentMethod::Cash) {
            $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);
        }

        if (in_array($to, [OrderStatus::Rejected, OrderStatus::Cancelled], true) && $payment->status === PaymentStatus::Paid) {
            $payment->update(['status' => PaymentStatus::Refunded]);
        }
    }

    /**
     * Inventario: al rechazar o cancelar, la comida no se preparó y las unidades
     * vuelven al stock. Al fallar la entrega no (el pedido ya se preparó).
     */
    private function restoreStock(Order $order, OrderStatus $to): void
    {
        if (! in_array($to, [OrderStatus::Rejected, OrderStatus::Cancelled], true)) {
            return;
        }

        foreach ($order->items()->get(['product_id', 'quantity'])->groupBy('product_id') as $productId => $items) {
            Product::withTrashed()
                ->whereKey($productId)
                ->whereNotNull('stock')
                ->increment('stock', $items->sum('quantity'));
        }

        MenuCache::forget($order->tenant_id);
    }
}
