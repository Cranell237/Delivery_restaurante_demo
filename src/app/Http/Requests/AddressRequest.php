<?php

namespace App\Http\Requests;

use App\Models\Address;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dirección del cliente (RF-CLI-04, RF-CHK-03). La zona debe ser una zona
 * ACTIVA de este restaurante (RN-06).
 */
class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $address = $this->route('address');

        return $address
            ? $this->user()->can('update', $address)
            : $this->user()->can('create', Address::class);
    }

    /**
     * Reglas reutilizadas por el checkout (Livewire), que crea direcciones en línea.
     */
    public static function fields(int $tenantId): array
    {
        return [
            'label' => ['required', 'string', 'max:40'],
            'street' => ['required', 'string', 'max:120'],
            'number' => ['nullable', 'string', 'max:20'],
            'reference' => ['nullable', 'string', 'max:120'],
            'delivery_zone_id' => ['required', 'integer',
                Rule::exists('delivery_zones', 'id')->where('tenant_id', $tenantId)->where('is_active', true)],
        ];
    }

    public function rules(): array
    {
        return self::fields($this->user()->tenant_id);
    }

    public function attributes(): array
    {
        return [
            'label' => __('nombre'),
            'street' => __('calle'),
            'number' => __('número'),
            'reference' => __('referencia'),
            'delivery_zone_id' => __('zona'),
        ];
    }
}
