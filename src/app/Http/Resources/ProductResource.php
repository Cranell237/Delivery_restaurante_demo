<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Producto del catálogo con sus grupos de modificadores (RF-CAT-02, RF-CAT-03).
 * Los montos van como string con 2 decimales, igual que en la BD (decimal(10,2)).
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'image_url' => $this->imageUrl(),
            'category' => ['id' => $this->category->id, 'name' => $this->category->name],
            'stock' => $this->stock,
            'sold_out' => $this->isSoldOut(),
            'modifier_groups' => $this->modifierGroups->map(fn ($group) => [
                'id' => $group->id,
                'name' => $group->name,
                'min_select' => $group->min_select,
                'max_select' => $group->max_select,
                'options' => $group->options->where('is_available', true)->values()->map(fn ($option) => [
                    'id' => $option->id,
                    'name' => $option->name,
                    'price' => $option->price,
                ]),
            ]),
        ];
    }
}
