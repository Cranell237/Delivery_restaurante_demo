<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Opción de un grupo (RF-MEN-05, RN-72: precio ≥ 0).
 */
class ModifierOptionRequest extends FormRequest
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
            'price' => ['required', 'numeric', 'min:0', 'max:999'],
        ];
    }
}
