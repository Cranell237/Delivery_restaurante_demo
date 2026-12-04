<?php

namespace App\Http\Requests\Admin;

use App\Models\DeliveryZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Zona de reparto (RF-CFG-04).
 */
class DeliveryZoneRequest extends FormRequest
{
    /**
     * Los errores vuelven a la pestaña de zonas.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.settings.edit', ['tab' => 'zones']);
    }

    public function authorize(): bool
    {
        $zone = $this->route('zone');

        return $zone
            ? $this->user()->can('update', $zone)
            : $this->user()->can('create', DeliveryZone::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60',
                Rule::unique('delivery_zones')
                    ->where('tenant_id', $this->user()->tenant_id)
                    ->ignore($this->route('zone'))],
            'fee' => ['required', 'numeric', 'min:0', 'max:999'],
            'min_order' => ['required', 'numeric', 'min:0', 'max:99999'],
            'eta_minutes' => ['required', 'integer', 'min:1', 'max:240'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'fee' => __('costo de envío'),
            'min_order' => __('pedido mínimo'),
            'eta_minutes' => __('tiempo estimado'),
        ];
    }
}
