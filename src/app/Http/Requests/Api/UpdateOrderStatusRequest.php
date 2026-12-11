<?php

namespace App\Http\Requests\Api;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /api/pedidos/{id}/estado. Quién puede hacer cada cambio lo decide
 * OrderPolicy::transition (RN-10) dentro de TransitionOrder.
 */
class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('order'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /**
             * Estado destino.
             *
             * @example accepted
             */
            'status' => ['required', Rule::enum(OrderStatus::class)],
            /** Motivo: obligatorio al rechazar, marcar fallido o cancelar un pedido aceptado. */
            'reason' => ['nullable', 'string', 'max:255'],
            /**
             * Minutos de preparación al aceptar (5–120).
             *
             * @example 20
             */
            'prep_minutes' => ['nullable', 'integer', 'min:'.config('delivery.orders.prep_minutes_min'), 'max:'.config('delivery.orders.prep_minutes_max')],
            /** Repartidor a asignar (necesario para pasar a `on_the_way`). */
            'courier_id' => ['nullable', 'integer'],
        ];
    }
}
