<?php

namespace App\Livewire\Storefront;

use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Seguimiento del pedido — Stitch 07 (RF-CLI-01, RF-CLI-03, HU-07).
 * Se refresca con wire:poll mientras el pedido no llegue a un estado final.
 */
class OrderTracking extends Component
{
    public Order $order;

    public ?string $error = null;

    public bool $confirmingCancel = false;

    public function mount(Order $order): void
    {
        Gate::authorize('view', $order);
        $this->order = $order;
    }

    /**
     * RF-CLI-03 / RN-12: solo mientras sigue pendiente. Lo decide
     * OrderPolicy::transition dentro de TransitionOrder, no la vista.
     */
    public function cancel(): void
    {
        $this->error = null;
        $this->confirmingCancel = false;

        try {
            $this->order = app(TransitionOrder::class)->handle($this->order, OrderStatus::Cancelled, auth()->user());
        } catch (InvalidOrderTransition|AuthorizationException) {
            $this->error = __('Tu pedido ya no se puede cancelar: el restaurante ya lo aceptó.');
        }
    }

    /**
     * Pasos de la línea de tiempo según el tipo (el retiro no pasa por "En camino").
     *
     * @return list<OrderStatus>
     */
    public static function steps(OrderType $type): array
    {
        return array_values(array_filter(
            [OrderStatus::Pending, OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::OnTheWay, OrderStatus::Delivered],
            fn (OrderStatus $s) => $type === OrderType::Delivery || $s !== OrderStatus::OnTheWay,
        ));
    }

    public function render(): View
    {
        $this->order->refresh()->load(['items.options', 'payment', 'deliveryZone', 'statusHistory']);

        // Hora en que se alcanzó cada estado (la última, por si se repitiera).
        $reachedAt = $this->order->statusHistory
            ->sortBy('id')
            ->mapWithKeys(fn ($h) => [$h->to_status->value => $h->created_at]);

        return view('livewire.storefront.order-tracking', [
            'steps' => self::steps($this->order->type),
            'reachedAt' => $reachedAt,
            // El botón es del cliente dueño; el admin cancela desde el tablero.
            'canCancel' => $this->order->customer_id === auth()->id()
                && auth()->user()->can('transition', [$this->order, OrderStatus::Cancelled]),
            'pollSeconds' => config('delivery.polling.tracking_seconds'),
        ]);
    }
}
