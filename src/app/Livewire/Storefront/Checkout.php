<?php

namespace App\Livewire\Storefront;

use App\Actions\CalculateOrderTotals;
use App\Actions\PlaceOrder;
use App\Cart\Cart;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Http\Requests\AddressRequest;
use App\Models\DeliveryZone;
use App\Tenancy\TenantManager;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Checkout — Stitch 06 (RF-CHK-01…09).
 *
 * El componente solo junta lo que elige el cliente y muestra el resumen;
 * la decisión final (validar, cobrar, crear) es de PlaceOrder.
 */
class Checkout extends Component
{
    public string $type = '';

    public ?int $addressId = null;

    public string $paymentMethod = '';

    public string $cashTendered = '';

    public string $cardNumber = '';

    public string $phone = '';

    public string $notes = '';

    /** Formulario "+ Agregar nueva dirección" en línea (RF-CHK-03). */
    public bool $addingAddress = false;

    public array $newAddress = ['label' => '', 'street' => '', 'number' => '', 'reference' => '', 'delivery_zone_id' => ''];

    /** RF-CHK-09: misma clave en cada reintento de este checkout → un solo pedido. */
    public string $idempotencyKey = '';

    public function mount(): void
    {
        $tenant = $this->tenant();
        $user = auth()->user();

        $this->type = $tenant->accepts_delivery ? OrderType::Delivery->value : OrderType::Pickup->value;
        $this->paymentMethod = $tenant->accepts_cash ? PaymentMethod::Cash->value : PaymentMethod::Card->value;
        $this->addressId = $user->addresses()->latest()->value('id');
        $this->addingAddress = $this->addressId === null;
        $this->phone = (string) $user->phone;
        $this->idempotencyKey = (string) Str::uuid();
    }

    public function saveAddress(): void
    {
        $data = $this->validate(collect(AddressRequest::fields($this->tenant()->id))
            ->mapWithKeys(fn ($rules, $field) => ["newAddress.$field" => $rules])
            ->all(), [], [
                'newAddress.label' => __('nombre'),
                'newAddress.street' => __('calle'),
                'newAddress.delivery_zone_id' => __('zona'),
            ])['newAddress'];

        $address = auth()->user()->addresses()->create($data);

        $this->addressId = $address->id;
        $this->addingAddress = false;
        $this->reset('newAddress');
    }

    public function place()
    {
        $this->validate([
            'type' => ['required', Rule::enum(OrderType::class)],
            'paymentMethod' => ['required', Rule::enum(PaymentMethod::class)],
            'phone' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:255'],
            'cashTendered' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'cardNumber' => [Rule::requiredIf($this->paymentMethod === PaymentMethod::Card->value), 'nullable', 'string', 'max:23'],
        ], [], [
            'phone' => __('teléfono'),
            'cashTendered' => __('monto con el que pagas'),
            'cardNumber' => __('número de tarjeta'),
        ]);

        // Freno a envíos repetidos (RNF-SEG): 5 intentos por minuto por cliente.
        $limiterKey = 'checkout:'.auth()->id();
        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            $this->addError('order', __('Demasiados intentos. Espera :s segundos.', ['s' => RateLimiter::availableIn($limiterKey)]));

            return null;
        }
        RateLimiter::hit($limiterKey, 60);

        $cart = app(Cart::class);

        $order = app(PlaceOrder::class)->handle(auth()->user(), $cart->lines(), [
            'type' => $this->type,
            'payment_method' => $this->paymentMethod,
            'address_id' => $this->type === OrderType::Delivery->value ? $this->addressId : null,
            'phone' => $this->phone,
            'notes' => $this->notes,
            'cash_tendered' => $this->cashTendered,
            'card_number' => $this->cardNumber,
        ], $this->idempotencyKey);

        // ValidationException de PlaceOrder → Livewire la muestra con @error('order').
        $cart->clear();
        $this->cardNumber = '';

        return $this->redirectRoute('orders.show', $order);
    }

    private function tenant()
    {
        return app(TenantManager::class)->tenant();
    }

    public function render(): View
    {
        $tenant = $this->tenant();
        $addresses = auth()->user()->addresses()->with('deliveryZone')->latest()->get();
        $address = $this->type === OrderType::Delivery->value ? $addresses->firstWhere('id', $this->addressId) : null;

        $totals = app(CalculateOrderTotals::class)->handle(app(Cart::class)->lines(), $address?->deliveryZone);

        $change = null;
        if ($this->paymentMethod === PaymentMethod::Cash->value && is_numeric($this->cashTendered)
            && bccomp((string) $this->cashTendered, $totals->total, 2) >= 0) {
            $change = bcsub((string) $this->cashTendered, $totals->total, 2);    // RN-28
        }

        $minimum = $address ? $address->deliveryZone->min_order : $tenant->pickup_min_order;

        return view('livewire.storefront.checkout', [
            'tenant' => $tenant,
            'addresses' => $addresses,
            'address' => $address,
            'zones' => DeliveryZone::active()->orderBy('name')->get(),
            'totals' => $totals,
            'change' => $change,
            'minimum' => $minimum,
            'belowMinimum' => bccomp($totals->subtotal, (string) $minimum, 2) < 0,
            'canOrder' => $tenant->canReceiveOrders(),
            'eta' => $tenant->prep_time_minutes + ($address?->deliveryZone->eta_minutes ?? 0),
        ]);
    }
}
