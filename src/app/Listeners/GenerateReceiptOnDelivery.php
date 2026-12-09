<?php

namespace App\Listeners;

use App\Actions\GenerateOrderReceipt;
use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Notifications\OrderReceiptReady;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Caso práctico U3 T4: al entregarse el pedido, el worker de la cola genera el
 * comprobante PDF (tarea pesada fuera del request) y se lo manda al cliente.
 * Si falla, la cola lo reintenta; la acción es idempotente.
 */
class GenerateReceiptOnDelivery implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(private GenerateOrderReceipt $receipts) {}

    public function handle(OrderStatusChanged $event): void
    {
        if ($event->to !== OrderStatus::Delivered) {
            return;
        }

        // Fila fresca: el evento se serializó antes de que otro worker generara el PDF.
        $order = $event->order->fresh(['tenant', 'customer']);

        if ($order === null || $order->status !== OrderStatus::Delivered) {
            return;
        }

        $path = $this->receipts->handle($order);

        $order->customer?->notify(new OrderReceiptReady($order, $path));
    }
}
