<?php

namespace App\Http\Controllers;

use App\Actions\GenerateOrderReceipt;
use App\Enums\OrderStatus;
use App\Models\Order;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga del comprobante PDF (web: /orders/{id}/receipt, API: /api/pedidos/{id}/comprobante).
 * El archivo vive en el disco privado: solo sale por aquí, pasando por OrderPolicy::view.
 */
#[Group('Pedidos', weight: 3)]
class OrderReceiptController extends Controller
{
    /**
     * Descargar el comprobante PDF.
     *
     * Solo para pedidos entregados (si no, 404). Mismos permisos que ver el pedido.
     */
    #[PathParameter('order', 'ID del pedido entregado.', example: 1)]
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
