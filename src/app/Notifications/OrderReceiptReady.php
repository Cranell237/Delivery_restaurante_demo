<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Caso práctico U3 T4: correo con el comprobante PDF adjunto.
 */
class OrderReceiptReady extends Notification
{
    use Queueable;

    public function __construct(public Order $order, public string $path) {}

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

        return (new MailMessage)
            ->from(config('mail.from.address'), $tenant->name)
            ->salutation(__('Saludos,').PHP_EOL.PHP_EOL.$tenant->name)
            ->subject(__('Comprobante de tu pedido :code', ['code' => $order->code]))
            ->greeting(__('Hola, :name', ['name' => $order->customer_name]))
            ->line(__('Adjuntamos el comprobante de tu pedido :code por :total.', [
                'code' => $order->code,
                'total' => $tenant->money($order->total),
            ]))
            ->line(__('También puedes descargarlo cuando quieras desde el seguimiento del pedido.'))
            ->action(__('Ver mi pedido'), $tenant->url("orders/{$order->id}"))
            ->attachData(
                Storage::disk(config('delivery.receipts.disk'))->get($this->path),
                "comprobante-{$order->code}.pdf",
                ['mime' => 'application/pdf'],
            );
    }
}
