<?php

namespace App\Cart;

use App\Models\ModifierOption;
use App\Models\Product;

/**
 * Una línea del carrito con sus montos calculados en el servidor.
 * $problem != null → la línea no se puede pedir (RN-02…RN-04) y no suma al subtotal.
 */
final readonly class PricedLine
{
    /**
     * @param  list<ModifierOption>  $options
     */
    public function __construct(
        public string $key,
        public ?Product $product,
        public string $name,
        public array $options,
        public string $unitPrice,
        public int $quantity,
        public string $lineTotal,
        public ?string $notes,
        public ?string $problem = null,
    ) {}

    /**
     * "Mediana, Extra queso" para mostrar bajo el nombre.
     */
    public function optionsLabel(): string
    {
        return collect($this->options)->pluck('name')->implode(', ');
    }
}
