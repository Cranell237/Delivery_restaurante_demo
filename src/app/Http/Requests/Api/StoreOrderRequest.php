<?php

namespace App\Http\Requests\Api;

use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /api/pedidos. Solo valida la forma del JSON: precios, stock, zona,
 * horario y mínimos los revisa PlaceOrder con los datos de la BD (RN-01…09).
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Order::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(OrderType::class)],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'address_id' => ['nullable', 'integer'],
            'phone' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:255'],
            'cash_tendered' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'card_number' => [Rule::requiredIf($this->input('payment_method') === PaymentMethod::Card->value), 'nullable', 'string', 'max:23'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:'.config('delivery.orders.min_quantity'), 'max:'.config('delivery.orders.max_quantity')],
            'items.*.option_ids' => ['nullable', 'array', 'max:20'],
            'items.*.option_ids.*' => ['integer'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Las líneas en el formato que usa el carrito y entiende PlaceOrder.
     *
     * @return array<string, array{product_id: int, option_ids: list<int>, quantity: int, notes: ?string}>
     */
    public function cartLines(): array
    {
        $lines = [];

        foreach ($this->validated('items') as $i => $item) {
            $lines["item{$i}"] = [
                'product_id' => (int) $item['product_id'],
                'option_ids' => array_map('intval', $item['option_ids'] ?? []),
                'quantity' => (int) $item['quantity'],
                'notes' => $item['notes'] ?? null,
            ];
        }

        return $lines;
    }

    /**
     * @return array<string, mixed>
     */
    public function orderData(): array
    {
        return $this->safe()->only(['type', 'payment_method', 'address_id', 'phone', 'notes', 'cash_tendered', 'card_number']);
    }
}
