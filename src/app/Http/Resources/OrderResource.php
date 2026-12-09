<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pedido con su snapshot de líneas y el pago (RF-PED-02). Los montos son los
 * guardados al crear el pedido, no los precios actuales del menú (RN-20).
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'type' => $this->type->value,
            'customer' => ['id' => $this->customer_id, 'name' => $this->customer_name, 'phone' => $this->customer_phone],
            'courier_id' => $this->courier_id,
            'delivery_address' => $this->delivery_address,
            'notes' => $this->notes,
            'subtotal' => $this->subtotal,
            'delivery_fee' => $this->delivery_fee,
            'discount' => $this->discount,
            'total' => $this->total,
            'prep_minutes' => $this->prep_minutes,
            'estimated_at' => $this->estimated_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'receipt_url' => $this->status === OrderStatus::Delivered ? route('api.orders.receipt', $this->resource) : null,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'name' => $item->product_name,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
                'line_total' => $item->line_total,
                'notes' => $item->notes,
                'options' => $item->options->map(fn ($option) => ['name' => $option->name, 'price' => $option->price]),
            ])),
            'payment' => $this->whenLoaded('payment', fn () => $this->payment ? [
                'method' => $this->payment->method->value,
                'status' => $this->payment->status->value,
                'amount' => $this->payment->amount,
                'cash_tendered' => $this->payment->cash_tendered,
                'card_last4' => $this->payment->card_last4,
            ] : null),
        ];
    }
}
