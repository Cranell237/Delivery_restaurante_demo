<?php

namespace App\Http\Controllers;

use App\Actions\GenerateOrderReceipt;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga del comprobante PDF (web: /orders/{id}/receipt, API: /api/pedidos/{id}/comprobante).
 * El archivo vive en el disco privado: solo sale por aquí, pasando por OrderPolicy::view.
 */
class OrderReceiptController extends Controller
{
    public function __invoke(Order $order, GenerateOrderReceipt $receipts): StreamedResponse
    {
        Gate::authorize('view', $order);

        abort_unless($order->status === OrderStatus::Delivered, 404, __('El comprobante está disponible cuando el pedido se entrega.'));

        // Normalmente ya lo generó la cola; si todavía no (o se borró), se genera ahora.
        $path = $receipts->handle($order);

        return Storage::disk(config('delivery.receipts.disk'))
            ->download($path, "comprobante-{$order->code}.pdf", ['Content-Type' => 'application/pdf']);
    }
}
