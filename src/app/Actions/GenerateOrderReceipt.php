<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * Caso práctico U3 T4: comprobante de venta en PDF del pedido entregado.
 * No es una factura electrónica (sin validez tributaria, docs/00 §4.2).
 *
 * Idempotente: si el PDF ya existe devuelve la misma ruta, así un reintento
 * de la cola o una descarga no generan otro archivo.
 */
class GenerateOrderReceipt
{
    public function handle(Order $order): string
    {
        if ($order->status !== OrderStatus::Delivered) {
            throw new LogicException("El pedido {$order->code} aún no fue entregado.");
        }

        $disk = Storage::disk(config('delivery.receipts.disk'));

        if ($order->receipt_path && $disk->exists($order->receipt_path)) {
            return $order->receipt_path;
        }

        $order->loadMissing(['tenant', 'items.options', 'payment', 'deliveryZone']);

        $pdf = Pdf::loadView('pdf.receipt', ['order' => $order, 'tenant' => $order->tenant])
            ->setPaper('a5')
            // Solo incrusta las letras usadas de la fuente: ~40 KB en vez de ~900 KB.
            ->setOption('isFontSubsettingEnabled', true);

        $path = "tenants/{$order->tenant_id}/receipts/{$order->code}.pdf";
        $disk->put($path, $pdf->output());

        // receipt_path no es fillable: solo lo escribe esta acción.
        $order->forceFill(['receipt_path' => $path])->saveQuietly();

        return $path;
    }
}
