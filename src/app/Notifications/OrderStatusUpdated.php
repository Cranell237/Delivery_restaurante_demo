<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * RF-NOT-01 / HU-08: el pedido cambió de estado (aceptado, rechazado, en camino…).
 */
class OrderStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(public Order $order, public OrderStatus $status) {}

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
        $code = $order->code;

        [$subject, $line] = match ($this->status) {
            OrderStatus::Accepted => [
                __('Tu pedido :code fue aceptado', ['code' => $code]),
                $order->estimated_at
                    ? __(':tenant aceptó tu pedido. Hora estimada: :time.', ['tenant' => $tenant->name, 'time' => $order->estimated_at->format('H:i')])
                    : __(':tenant aceptó tu pedido.', ['tenant' => $tenant->name]),
            ],
            OrderStatus::Ready => [__('Tu pedido :code está listo', ['code' => $code]), __('Ya puedes pasar a retirarlo.')],
            OrderStatus::OnTheWay => [__('Tu pedido :code va en camino', ['code' => $code]), __('El repartidor ya salió con tu pedido.')],
            OrderStatus::Delivered => [__('Tu pedido :code fue entregado', ['code' => $code]), __('¡Buen provecho! Gracias por pedir en :tenant.', ['tenant' => $tenant->name])],
            OrderStatus::Rejected => [__('Tu pedido :code fue rechazado', ['code' => $code]), __(':tenant no pudo aceptar tu pedido.', ['tenant' => $tenant->name])],
            OrderStatus::Cancelled => [__('Tu pedido :code fue cancelado', ['code' => $code]), __(':tenant canceló tu pedido.', ['tenant' => $tenant->name])],
            OrderStatus::Failed => [__('No pudimos entregar tu pedido :code', ['code' => $code]), __('El repartidor no pudo entregar tu pedido.')],
            default => [__('Tu pedido :code: :status', ['code' => $code, 'status' => $this->status->label()]), ''],
        };

        $mail = (new MailMessage)
            ->from(config('mail.from.address'), $tenant->name)
            ->salutation(__('Saludos,').PHP_EOL.PHP_EOL.$tenant->name)
            ->subject($subject)
            ->greeting(__('Hola, :name', ['name' => $order->customer_name]))
            ->line($line);

        if ($order->cancel_reason && in_array($this->status, [OrderStatus::Rejected, OrderStatus::Cancelled, OrderStatus::Failed], true)) {
            $mail->line(__('Motivo: :r', ['r' => $order->cancel_reason]));
        }

        if (in_array($this->status, [OrderStatus::Rejected, OrderStatus::Cancelled], true) && $order->payment?->status === PaymentStatus::Refunded) {
            $mail->line(__('Reembolsamos el cobro de tu tarjeta.'));
        }

        return $mail->action(__('Ver mi pedido'), $tenant->url("orders/{$order->id}"));
    }
}
