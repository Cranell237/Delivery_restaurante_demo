<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * RF-NOT-02 / RF-NOT-04: aviso en la app (campana) para admin y staff.
 */
class NewOrderReceived extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'code' => $this->order->code,
            'customer' => $this->order->customer_name,
            'total' => $this->order->tenant->money($this->order->total),
            'type' => $this->order->type->value,
        ];
    }
}
