<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Grupo de modificadores (RF-MEN-05, RN-73: 0 ≤ min ≤ max, max ≥ 1).
 */
class ModifierGroupRequest extends FormRequest
{
    /** Errores separados de los del formulario del producto. */
    protected $errorBag = 'modifiers';

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.products.edit', $this->route('product'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'min_select' => ['required', 'integer', 'min:0', 'max:20', 'lte:max_select'],
            'max_select' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function attributes(): array
    {
        return [
            'min_select' => __('mínimo'),
            'max_select' => __('máximo'),
        ];
    }
}
