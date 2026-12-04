<?php

namespace App\Livewire\Storefront;

use App\Actions\CalculateOrderTotals;
use App\Cart\Cart;
use App\Tenancy\TenantManager;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Carrito — Stitch 05 (RF-CAT-03, RF-CAT-04, RF-CAT-05).
 * Los montos se recalculan con los precios de la BD en cada render (RN-20).
 */
class CartPanel extends Component
{
    /**
     * El modal avisa con "cart-updated"; basta con volver a renderizar.
     */
    #[On('cart-updated')]
    public function refreshCart(): void {}

    public function increment(string $key): void
    {
        $cart = app(Cart::class);
        $line = $cart->lines()[$key] ?? null;

        if ($line) {
            $cart->setQuantity($key, $line['quantity'] + 1);
        }
    }

    public function decrement(string $key): void
    {
        $cart = app(Cart::class);
        $line = $cart->lines()[$key] ?? null;

        if ($line) {
            $cart->setQuantity($key, $line['quantity'] - 1);   // llega a 0 → se quita
        }
    }

    public function remove(string $key): void
    {
        app(Cart::class)->remove($key);
    }

    public function render(): View
    {
        $tenant = app(TenantManager::class)->tenant();
        $totals = app(CalculateOrderTotals::class)->handle(app(Cart::class)->lines());

        return view('livewire.storefront.cart-panel', [
            'totals' => $totals,
            'canOrder' => $tenant->canReceiveOrders(),
            'blockedReason' => $tenant->canReceiveOrders() ? null : $tenant->availabilityLabel(),
        ]);
    }
}
