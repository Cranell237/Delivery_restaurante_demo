<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * RF-NOT-01 / HU-04: "Recibimos tu pedido" con el detalle y el enlace de seguimiento.
 */
class OrderConfirmation extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order;
        $tenant = $order->tenant;

        $mail = (new MailMessage)
            ->from(config('mail.from.address'), $tenant->name)
            ->salutation(__('Saludos,').PHP_EOL.PHP_EOL.$tenant->name)
            ->subject(__('Recibimos tu pedido :code', ['code' => $order->code]))
            ->greeting(__('¡Gracias, :name!', ['name' => $order->customer_name]))
            ->line(__(':tenant recibió tu pedido :code. Te avisaremos cuando lo acepte.', ['tenant' => $tenant->name, 'code' => $order->code]));

        foreach ($order->items as $item) {
            $options = $item->options->isNotEmpty() ? ' ('.$item->options->pluck('name')->implode(', ').')' : '';
            $mail->line("{$item->quantity}× {$item->product_name}{$options} — ".$tenant->money($item->line_total));
        }

        return $mail
            ->line(__('Total: :total · :method', ['total' => $tenant->money($order->total), 'method' => $order->payment?->method->label()]))
            ->line($order->isDelivery()
                ? __('Entrega en: :address', ['address' => $order->delivery_address])
                : __('Retiro en el local'))
            ->action(__('Seguir mi pedido'), $tenant->url("orders/{$order->id}"));
    }
}
