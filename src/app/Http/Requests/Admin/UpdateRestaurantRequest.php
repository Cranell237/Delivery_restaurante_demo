<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Datos del restaurante (RF-CFG-01) y "Pedidos y pagos" (RF-CFG-05, 06, 07).
 * La pestaña que se envía se indica con el campo oculto "section".
 */
class UpdateRestaurantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->user()->tenant);
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('section') === 'orders') {
            // Los checkbox desmarcados no se envían: se convierten en false.
            $this->merge(collect(['accepts_delivery', 'accepts_pickup', 'accepts_cash', 'accepts_card'])
                ->mapWithKeys(fn ($field) => [$field => $this->boolean($field)])
                ->all());
        }
    }

    public function rules(): array
    {
        $uploads = config('delivery.uploads');

        return match ($this->input('section')) {
            'orders' => [
                'section' => ['required', 'in:details,orders'],
                'accepts_delivery' => ['boolean'],
                'accepts_pickup' => ['boolean'],
                'accepts_cash' => ['boolean'],
                'accepts_card' => ['boolean'],
                'prep_time_minutes' => ['required', 'integer',
                    'min:'.config('delivery.orders.prep_minutes_min'),
                    'max:'.config('delivery.orders.prep_minutes_max')],
                'pickup_min_order' => ['required', 'numeric', 'min:0', 'max:99999'],
            ],
            default => [
                'section' => ['required', 'in:details,orders'],
                'name' => ['required', 'string', 'max:80'],
                'phone' => ['nullable', 'string', 'max:20'],
                'address' => ['nullable', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:500'],
                'currency' => ['required', 'string', 'in:'.implode(',', array_keys(config('delivery.currencies')))],
                'logo' => ['nullable', 'image', 'mimes:'.implode(',', $uploads['mimes']), 'max:'.$uploads['max_kb']],
                'cover' => ['nullable', 'image', 'mimes:'.implode(',', $uploads['mimes']), 'max:'.$uploads['max_kb']],
            ],
        };
    }

    /**
     * Debe quedar al menos un tipo de pedido y un método de pago.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('section') !== 'orders') {
                    return;
                }
                if (! $this->boolean('accepts_delivery') && ! $this->boolean('accepts_pickup')) {
                    $validator->errors()->add('accepts_delivery', __('Activa al menos un tipo de pedido.'));
                }
                if (! $this->boolean('accepts_cash') && ! $this->boolean('accepts_card')) {
                    $validator->errors()->add('accepts_cash', __('Activa al menos un método de pago.'));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'prep_time_minutes' => __('tiempo de preparación'),
            'pickup_min_order' => __('pedido mínimo para retiro'),
            'currency' => __('moneda'),
        ];
    }
}
