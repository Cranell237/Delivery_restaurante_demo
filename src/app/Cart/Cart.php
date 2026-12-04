<?php

namespace App\Cart;

use App\Tenancy\TenantManager;
use Illuminate\Contracts\Session\Session;

/**
 * Carrito en sesión (SUP-06, RF-CAT-02…04).
 *
 * Solo guarda QUÉ eligió el cliente (ids, cantidad, nota), nunca precios:
 * los precios se leen siempre de la BD en CalculateOrderTotals (RN-20).
 * La clave de sesión incluye el tenant, así cada restaurante tiene su carrito.
 *
 * Línea: ['product_id' => 1, 'option_ids' => [3, 5], 'quantity' => 2, 'notes' => 'sin cebolla']
 */
class Cart
{
    public function __construct(
        private Session $session,
        private TenantManager $tenancy,
    ) {}

    /**
     * @return array<string, array{product_id: int, option_ids: list<int>, quantity: int, notes: ?string}>
     */
    public function lines(): array
    {
        return $this->session->get($this->key(), []);
    }

    public function isEmpty(): bool
    {
        return $this->lines() === [];
    }

    /**
     * Cantidad total de unidades (para el contador del botón "Ver carrito").
     */
    public function count(): int
    {
        return array_sum(array_column($this->lines(), 'quantity'));
    }

    /**
     * Agrega una línea. Si ya hay una idéntica (mismo producto, opciones y nota),
     * suma la cantidad en vez de duplicarla.
     *
     * @param  list<int>  $optionIds
     */
    public function add(int $productId, array $optionIds, int $quantity, ?string $notes = null): void
    {
        $optionIds = array_values(array_unique(array_map('intval', $optionIds)));
        sort($optionIds);
        $notes = trim((string) $notes) ?: null;

        $lineKey = substr(md5($productId.'|'.implode(',', $optionIds).'|'.$notes), 0, 12);
        $lines = $this->lines();

        $current = $lines[$lineKey]['quantity'] ?? 0;
        $lines[$lineKey] = [
            'product_id' => $productId,
            'option_ids' => $optionIds,
            'quantity' => $this->clamp($current + $quantity),
            'notes' => $notes,
        ];

        $this->save($lines);
    }

    public function setQuantity(string $lineKey, int $quantity): void
    {
        $lines = $this->lines();

        if (! isset($lines[$lineKey])) {
            return;
        }

        if ($quantity < 1) {
            unset($lines[$lineKey]);
        } else {
            $lines[$lineKey]['quantity'] = $this->clamp($quantity);
        }

        $this->save($lines);
    }

    public function remove(string $lineKey): void
    {
        $lines = $this->lines();
        unset($lines[$lineKey]);
        $this->save($lines);
    }

    public function clear(): void
    {
        $this->session->forget($this->key());
    }

    /**
     * RN-03: entre 1 y 50 unidades por línea.
     */
    private function clamp(int $quantity): int
    {
        return max(config('delivery.orders.min_quantity'), min(config('delivery.orders.max_quantity'), $quantity));
    }

    private function save(array $lines): void
    {
        $this->session->put($this->key(), $lines);
    }

    private function key(): string
    {
        return 'cart.'.$this->tenancy->id();
    }
}
