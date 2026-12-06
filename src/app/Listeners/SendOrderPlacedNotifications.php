<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\OrderPlaced;
use App\Models\User;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderConfirmation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/**
 * RF-NOT-01: correo de confirmación al cliente.
 * RF-NOT-02: aviso en la app (canal database) al personal del restaurante.
 * Corre en la cola: el checkout no espera al servidor de correo.
 */
class SendOrderPlacedNotifications implements ShouldQueue
{
    /** RF-AUTO-03: reintentos antes de ir a failed_jobs. */
    public int $tries = 3;

    public function handle(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing(['tenant', 'customer', 'items.options', 'payment', 'deliveryZone']);

        $order->customer?->notify(new OrderConfirmation($order));

        $staff = User::withoutGlobalScope('tenant')
            ->where('tenant_id', $order->tenant_id)
            ->whereIn('role', [UserRole::Admin->value, UserRole::Staff->value])
            ->where('is_active', true)
            ->get();

        Notification::send($staff, new NewOrderReceived($order));
    }
}
