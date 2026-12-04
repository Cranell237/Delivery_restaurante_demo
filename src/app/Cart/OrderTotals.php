<?php

namespace App\Cart;

/**
 * Resultado de CalculateOrderTotals. Los montos son strings con 2 decimales
 * (bcmath) para no perder centavos con floats.
 */
final readonly class OrderTotals
{
    /**
     * @param  list<PricedLine>  $lines
     */
    public function __construct(
        public array $lines,
        public string $subtotal,
        public string $deliveryFee,
        public string $discount,
        public string $total,
    ) {}

    /**
     * @return list<string>
     */
    public function problems(): array
    {
        return array_values(array_filter(array_map(fn (PricedLine $l) => $l->problem, $this->lines)));
    }

    public function hasProblems(): bool
    {
        return $this->problems() !== [];
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function itemCount(): int
    {
        return array_sum(array_map(fn (PricedLine $l) => $l->quantity, $this->lines));
    }
}
