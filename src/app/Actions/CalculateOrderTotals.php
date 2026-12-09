<?php

namespace App\Actions;

use App\Cart\OrderTotals;
use App\Cart\PricedLine;
use App\Models\DeliveryZone;
use App\Models\ModifierGroup;
use App\Models\Product;

/**
 * Calcula los montos de un carrito SIEMPRE con los precios de la BD (RN-20…RN-25)
 * y marca las líneas que ya no se pueden pedir (RN-02, RN-03, RN-04).
 *
 * La usan el carrito (para mostrar), el modal (para validar una línea) y
 * PlaceOrder (para crear el pedido): una sola fuente de verdad para los montos.
 */
class CalculateOrderTotals
{
    /**
     * @param  array<string, array{product_id: int, option_ids: list<int>, quantity: int, notes: ?string}>  $cartLines
     */
    public function handle(array $cartLines, ?DeliveryZone $zone = null): OrderTotals
    {
        $products = Product::query()
            ->whereIn('id', array_column($cartLines, 'product_id'))
            ->with(['category', 'modifierGroups.options'])
            ->get()
            ->keyBy('id');

        // Inventario: lo pedido de cada producto, sumando todas sus líneas
        // (la misma pizza puede venir dos veces con distintos extras).
        $requested = [];
        foreach ($cartLines as $line) {
            $requested[$line['product_id']] = ($requested[$line['product_id']] ?? 0) + (int) $line['quantity'];
        }

        $lines = [];
        foreach ($cartLines as $key => $line) {
            $product = $products->get($line['product_id']);
            $lines[] = $this->priceLine((string) $key, $line, $product, $requested[$line['product_id']] ?? 0);
        }

        // RN-23: subtotal = Σ total de línea (solo líneas válidas).
        $subtotal = array_reduce(
            array_filter($lines, fn (PricedLine $l) => $l->problem === null),
            fn (string $sum, PricedLine $l) => bcadd($sum, $l->lineTotal, 2),
            '0.00'
        );

        // RN-24 / RN-25: envío según la zona; sin cupones el descuento es 0.
        $deliveryFee = $zone ? bcadd((string) $zone->fee, '0', 2) : '0.00';

        return new OrderTotals($lines, $subtotal, $deliveryFee, '0.00', bcadd($subtotal, $deliveryFee, 2));
    }

    /**
     * @param  array{product_id: int, option_ids: list<int>, quantity: int, notes: ?string}  $line
     */
    private function priceLine(string $key, array $line, ?Product $product, int $requested): PricedLine
    {
        $quantity = (int) $line['quantity'];

        // RN-02: el producto existe en este restaurante, está disponible y su categoría activa.
        if (! $product || ! $product->is_available || ! $product->category?->is_active) {
            return new PricedLine($key, $product, $product?->name ?? __('Producto eliminado'), [], '0.00', $quantity, '0.00', $line['notes'],
                __(':name ya no está disponible', ['name' => $product?->name ?? __('Un producto')]));
        }

        $problem = $this->stockProblem($product, $requested) ?? $this->modifierProblem($product, $line['option_ids']);

        // RN-03: cantidad entre 1 y 50.
        if ($quantity < config('delivery.orders.min_quantity') || $quantity > config('delivery.orders.max_quantity')) {
            $problem ??= __('Cantidad no permitida para :name', ['name' => $product->name]);
        }

        $options = $product->modifierGroups
            ->flatMap->options
            ->whereIn('id', $line['option_ids'])
            ->values();

        // RN-21 / RN-22
        $unitPrice = $options->reduce(fn (string $sum, $o) => bcadd($sum, (string) $o->price, 2), bcadd((string) $product->price, '0', 2));
        $lineTotal = bcmul($unitPrice, (string) $quantity, 2);

        return new PricedLine($key, $product, $product->name, $options->all(), $unitPrice, $quantity, $lineTotal, $line['notes'], $problem);
    }

    /**
     * Inventario: ¿alcanzan las existencias para lo pedido? (null = sin control de stock).
     */
    public function stockProblem(Product $product, int $requested): ?string
    {
        if (! $product->tracksStock() || $requested <= $product->stock) {
            return null;
        }

        return $product->stock <= 0
            ? __(':name se agotó', ['name' => $product->name])
            : trans_choice('Solo queda :n unidad de :name|Solo quedan :n unidades de :name', $product->stock, ['n' => $product->stock, 'name' => $product->name]);
    }

    /**
     * RN-04: las opciones pertenecen al producto, están disponibles y cada
     * grupo respeta su mínimo y su máximo.
     *
     * @param  list<int>  $optionIds
     */
    public function modifierProblem(Product $product, array $optionIds): ?string
    {
        $valid = $product->modifierGroups->flatMap->options->where('is_available', true)->pluck('id')->all();

        if (array_diff($optionIds, $valid) !== []) {
            return __('Una de las opciones elegidas para :name ya no está disponible', ['name' => $product->name]);
        }

        /** @var ModifierGroup $group */
        foreach ($product->modifierGroups as $group) {
            $chosen = $group->options->whereIn('id', $optionIds)->count();

            if ($chosen < $group->min_select) {
                return $group->min_select === 1
                    ? __('Elige una opción en ":group"', ['group' => $group->name])
                    : __('Elige al menos :n opciones en ":group"', ['n' => $group->min_select, 'group' => $group->name]);
            }

            if ($chosen > $group->max_select) {
                return __('Puedes elegir hasta :n en ":group"', ['n' => $group->max_select, 'group' => $group->name]);
            }
        }

        return null;
    }
}
