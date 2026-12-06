<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Notifications\OrderStatusUpdated;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * RF-NOT-01: correo al cliente cuando su pedido avanza o termina.
 * No se avisa de pasos internos (en preparación) ni de lo que hizo él mismo.
 */
class SendOrderStatusMail implements ShouldQueue
{
    public int $tries = 3;

    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing(['tenant', 'customer']);

        if (! $order->customer || ! self::notifies($event->to, $order->isDelivery(), $event->byUserId === $order->customer_id)) {
            return;
        }

        $order->customer->notify(new OrderStatusUpdated($order, $event->to));
    }

    public static function notifies(OrderStatus $to, bool $isDelivery, bool $byCustomer): bool
    {
        return match ($to) {
            OrderStatus::Accepted, OrderStatus::Rejected, OrderStatus::OnTheWay,
            OrderStatus::Delivered, OrderStatus::Failed => true,
            OrderStatus::Ready => ! $isDelivery,          // "ya puedes retirarlo"
            OrderStatus::Cancelled => ! $byCustomer,      // lo canceló el restaurante
            default => false,
        };
    }
}
