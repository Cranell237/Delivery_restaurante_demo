<?php

namespace App\Livewire\Staff;

use App\Actions\AssignCourier;
use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tablero de pedidos — Stitch 10 + panel de detalle de Stitch 11
 * (RF-PED-01…08, RF-REP-01). Se refresca con wire:poll (SUP-05).
 *
 * El componente no cambia estados: llama a TransitionOrder (RN-16).
 */
class OrderBoard extends Component
{
    public const COLUMNS = [
        OrderStatus::Pending, OrderStatus::Accepted, OrderStatus::Preparing,
        OrderStatus::Ready, OrderStatus::OnTheWay,
    ];

    /** Pedido abierto en el panel lateral (también llega desde el historial con ?order=). */
    #[Url(as: 'order')]
    public ?int $selected = null;

    /** Modal "Aceptar" / "Rechazar" / "Cancelar" (Stitch 11). */
    public ?int $dialogOrder = null;

    public ?string $dialog = null;

    public int $prepMinutes = 20;

    public string $reason = '';

    public ?int $courierId = null;

    public ?string $error = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', Order::class);
    }

    public function open(int $orderId): void
    {
        $this->selected = $orderId;
        $this->courierId = Order::find($orderId)?->courier_id;
        $this->error = null;
    }

    public function close(): void
    {
        $this->selected = null;
    }

    /**
     * Abre el modal de aceptar (con los minutos), rechazar o cancelar (con motivo).
     */
    public function ask(int $orderId, string $dialog): void
    {
        $this->resetErrorBag();
        $this->error = null;
        $this->dialogOrder = $orderId;
        $this->dialog = in_array($dialog, ['accept', 'reject', 'cancel', 'fail'], true) ? $dialog : null;
        $this->reason = '';
        $this->prepMinutes = (int) (Order::find($orderId)?->prep_minutes ?? app(TenantManager::class)->tenant()->prep_time_minutes);
    }

    public function cancelDialog(): void
    {
        $this->dialog = null;
        $this->dialogOrder = null;
    }

    public function confirmDialog(): void
    {
        $order = Order::findOrFail($this->dialogOrder);

        match ($this->dialog) {
            'accept' => $this->validate(['prepMinutes' => ['required', 'integer',
                'min:'.config('delivery.orders.prep_minutes_min'), 'max:'.config('delivery.orders.prep_minutes_max')]]),
            default => $this->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => __('motivo')]),
        };

        $to = match ($this->dialog) {
            'accept' => OrderStatus::Accepted,
            'reject' => OrderStatus::Rejected,
            'cancel' => OrderStatus::Cancelled,
            'fail' => OrderStatus::Failed,
            default => null,
        };

        if (! $to) {
            return;
        }

        if ($this->run(fn () => app(TransitionOrder::class)->handle($order, $to, auth()->user(), $this->reason, $this->prepMinutes))) {
            $this->cancelDialog();
        }
    }

    /**
     * Botones de avance directo (sin datos extra): preparar, listo, en camino, entregado.
     */
    public function advance(int $orderId, string $to): void
    {
        $status = OrderStatus::tryFrom($to);
        if (! $status || $status->requiresReason() || $status === OrderStatus::Accepted) {
            return;
        }

        $this->run(fn () => app(TransitionOrder::class)->handle(Order::findOrFail($orderId), $status, auth()->user()));
    }

    public function assignCourier(): void
    {
        $order = Order::findOrFail($this->selected);
        $courier = User::find($this->courierId);

        if (! $courier) {
            $this->error = __('Elige un repartidor.');

            return;
        }

        $this->run(fn () => app(AssignCourier::class)->handle($order, $courier, auth()->user()));
    }

    /**
     * Ejecuta una acción y convierte los errores de dominio en un mensaje
     * (p. ej. otro operador ya aceptó el pedido: RN-15).
     */
    private function run(callable $action): bool
    {
        $this->error = null;

        try {
            $action();

            return true;
        } catch (InvalidOrderTransition $e) {
            $this->error = $e->getMessage();
        } catch (AuthorizationException) {
            $this->error = __('No tienes permiso para esta acción.');
        }

        return false;
    }

    public function render(): View
    {
        $orders = Order::query()
            ->withStatus(...self::COLUMNS)
            ->with(['items', 'payment', 'deliveryZone', 'courier'])
            ->oldest()
            ->get()
            ->groupBy(fn (Order $o) => $o->status->value);

        $detail = $this->selected
            ? Order::with(['items.options', 'payment', 'deliveryZone', 'courier', 'statusHistory.user'])->find($this->selected)
            : null;

        return view('livewire.staff.order-board', [
            'columns' => self::COLUMNS,
            'orders' => $orders,
            'detail' => $detail,
            'dialogTarget' => $this->dialogOrder ? Order::find($this->dialogOrder) : null,
            'couriers' => User::where('role', UserRole::Courier)->where('is_active', true)->orderBy('name')->get(),
            'user' => auth()->user(),
            'pollSeconds' => config('delivery.polling.board_seconds'),
            'lateMinutes' => config('delivery.orders.auto_reject_minutes'),
        ]);
    }
}
