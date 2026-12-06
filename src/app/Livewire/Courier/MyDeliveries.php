<?php

namespace App\Livewire\Courier;

use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * "Mis entregas" del repartidor — Stitch 12 (RF-REP-02…06, HU-06).
 * Solo ve los pedidos que tiene asignados; los cambios pasan por TransitionOrder.
 */
class MyDeliveries extends Component
{
    public const PENDING = [OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::OnTheWay];

    public const DONE = [OrderStatus::Delivered, OrderStatus::Failed];

    #[Url]
    public string $tab = 'pending';

    /** Pedido para el que se pide el motivo de "No se pudo entregar". */
    public ?int $failing = null;

    public string $reason = '';

    public ?string $error = null;

    public function dispatchOrder(int $orderId): void
    {
        $this->move($orderId, OrderStatus::OnTheWay);
    }

    public function deliver(int $orderId): void
    {
        $this->move($orderId, OrderStatus::Delivered);
    }

    public function askFail(int $orderId): void
    {
        $this->resetErrorBag();
        $this->failing = $orderId;
        $this->reason = '';
    }

    public function cancelFail(): void
    {
        $this->failing = null;
    }

    public function confirmFail(): void
    {
        $this->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => __('motivo')]);

        if ($this->move($this->failing, OrderStatus::Failed, $this->reason)) {
            $this->failing = null;
        }
    }

    private function move(?int $orderId, OrderStatus $to, ?string $reason = null): bool
    {
        $this->error = null;

        try {
            // mine() limita a los pedidos asignados: el de otro repartidor da 404 (RF-REP-06).
            $order = $this->mine()->findOrFail($orderId);
            app(TransitionOrder::class)->handle($order, $to, auth()->user(), $reason);

            return true;
        } catch (InvalidOrderTransition $e) {
            $this->error = $e->getMessage();
        } catch (AuthorizationException) {
            $this->error = __('No tienes permiso para esta acción.');
        }

        return false;
    }

    /**
     * @return Builder<Order>
     */
    private function mine(): Builder
    {
        return Order::query()->where('courier_id', auth()->id());
    }

    public function render(): View
    {
        $pending = $this->mine()
            ->withStatus(...self::PENDING)
            ->with(['payment', 'deliveryZone', 'items'])
            ->orderByRaw("case status when 'on_the_way' then 0 when 'ready' then 1 else 2 end")
            ->oldest()
            ->get();

        $done = $this->mine()
            ->withStatus(...self::DONE)
            ->where(fn (Builder $q) => $q->where('delivered_at', '>=', today())->orWhere('cancelled_at', '>=', today()))
            ->with(['payment', 'deliveryZone'])
            ->latest('updated_at')
            ->get();

        return view('livewire.courier.my-deliveries', [
            'pending' => $pending,
            'done' => $done,
            'failingOrder' => $this->failing ? $pending->firstWhere('id', $this->failing) : null,
            'pollSeconds' => config('delivery.polling.board_seconds'),
        ]);
    }
}
