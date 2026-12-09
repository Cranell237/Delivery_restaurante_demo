<?php

namespace App\Livewire\Storefront;

use App\Actions\CalculateOrderTotals;
use App\Cart\Cart;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Modal de producto con extras — Stitch 04 (RF-CAT-02, RN-04).
 * Se abre con el evento "open-product" que lanza el botón "+" del menú.
 */
class ProductModal extends Component
{
    public ?int $productId = null;

    /**
     * Opciones elegidas por grupo: [groupId => optionId] en grupos de una sola
     * opción (radio) o [groupId => [optionId, …]] en los de varias (checkbox).
     *
     * @var array<int, int|string|list<int|string>>
     */
    public array $choices = [];

    public int $quantity = 1;

    public string $notes = '';

    #[On('open-product')]
    public function open(int $productId): void
    {
        $this->resetErrorBag();
        $this->reset(['choices', 'quantity', 'notes']);
        $this->productId = $productId;
        unset($this->product);

        // Si el producto ya no se puede pedir, ni se abre.
        if (! $this->product) {
            $this->productId = null;

            return;
        }

        // Cada grupo arranca vacío: null (radio) o [] (checkbox). Sin esto,
        // wire:model trataría el checkbox como un booleano y no como una lista.
        foreach ($this->product->modifierGroups as $group) {
            $this->choices[$group->id] = $group->max_select === 1 ? null : [];
        }
    }

    public function close(): void
    {
        $this->productId = null;
    }

    #[Computed]
    public function product(): ?Product
    {
        return $this->productId
            ? Product::orderable()->with('modifierGroups.options')->find($this->productId)
            : null;
    }

    public function increment(): void
    {
        $max = config('delivery.orders.max_quantity');
        if ($this->product?->tracksStock()) {
            $max = min($max, max(1, $this->product->stock));
        }

        $this->quantity = min($max, $this->quantity + 1);
    }

    public function decrement(): void
    {
        $this->quantity = max(config('delivery.orders.min_quantity'), $this->quantity - 1);
    }

    /**
     * Valida los extras con la MISMA regla que usará PlaceOrder (RN-04)
     * y guarda la línea en el carrito de la sesión.
     */
    public function add(): void
    {
        $cart = app(Cart::class);
        $calculator = app(CalculateOrderTotals::class);
        $product = $this->product;

        if (! $product) {
            $this->addError('choices', __('Este producto ya no está disponible.'));

            return;
        }

        $this->validate([
            'quantity' => ['required', 'integer', 'min:'.config('delivery.orders.min_quantity'), 'max:'.config('delivery.orders.max_quantity')],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $optionIds = $this->selectedOptionIds();

        // Inventario: lo que ya está en el carrito + lo que se agrega ahora.
        $inCart = collect($cart->lines())->where('product_id', $product->id)->sum('quantity');

        if ($problem = $calculator->stockProblem($product, $inCart + $this->quantity) ?? $calculator->modifierProblem($product, $optionIds)) {
            $this->addError('choices', $problem);

            return;
        }

        $cart->add($product->id, $optionIds, $this->quantity, $this->notes);

        $this->dispatch('cart-updated');
        $this->productId = null;
    }

    /**
     * @return list<int>
     */
    private function selectedOptionIds(): array
    {
        return collect($this->choices)
            ->flatten()
            ->filter(fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function render(): View
    {
        // #[Computed] se memoriza durante la petición: si add()/close() acaban
        // de poner productId en null, no hay que reutilizar el producto anterior.
        $product = $this->productId ? $this->product : null;
        $unitPrice = null;

        if ($product) {
            $ids = $this->selectedOptionIds();
            $unitPrice = $product->modifierGroups->flatMap->options
                ->whereIn('id', $ids)
                ->reduce(fn (string $sum, $o) => bcadd($sum, (string) $o->price, 2), (string) $product->price);
        }

        return view('livewire.storefront.product-modal', [
            'product' => $product,
            'total' => $unitPrice ? bcmul($unitPrice, (string) $this->quantity, 2) : null,
        ]);
    }
}
