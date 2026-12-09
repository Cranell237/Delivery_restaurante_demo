<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Producto del menú (RF-MEN-02, RN-72).
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', Product::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_available' => $this->boolean('is_available'),
            // Vacío = sin control de stock.
            'stock' => $this->filled('stock') ? $this->input('stock') : null,
        ]);
    }

    public function rules(): array
    {
        $uploads = config('delivery.uploads');

        return [
            // La categoría tiene que ser de este restaurante.
            'category_id' => ['required', 'integer',
                Rule::exists('categories', 'id')->where('tenant_id', $this->user()->tenant_id)],
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'image' => ['nullable', 'image', 'mimes:'.implode(',', $uploads['mimes']), 'max:'.$uploads['max_kb']],
            'remove_image' => ['nullable', 'boolean'],
            'is_available' => ['boolean'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:'.config('delivery.stock.max')],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => __('categoría'),
            'price' => __('precio'),
            'stock' => __('stock'),
            'image' => __('imagen'),
        ];
    }
}
