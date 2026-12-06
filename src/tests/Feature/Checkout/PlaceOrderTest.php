<?php

namespace Tests\Feature\Checkout;

use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderPlaced;
use App\Models\Address;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * HU-04 · Hacer un pedido (RF-CHK-06, RF-CHK-07, RN-01…RN-09, RN-20…RN-33, RN-50…RN-52).
 */
class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $customer;

    private DeliveryZone $centro;

    private Address $address;

    private Product $pizza;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(12, 0));

        $this->tenant = Tenant::factory()->openAllDay()->create(['slug' => 'pizzeria']);
        $this->inTenant($this->tenant);

        $this->customer = User::factory()->for($this->tenant)->customer()->create();
        $this->centro = DeliveryZone::factory()->for($this->tenant)->create([
            'name' => 'Centro', 'fee' => '1.50', 'min_order' => '5.00', 'eta_minutes' => 15,
        ]);
        $this->address = Address::factory()->for($this->tenant)->create([
            'user_id' => $this->customer->id, 'delivery_zone_id' => $this->centro->id,
        ]);
        $this->pizza = Product::factory()
            ->for(Category::factory()->for($this->tenant))
            ->create(['name' => 'Pizza Margarita', 'price' => '8.00']);
    }

    private function place(array $lines, array $data = [], ?string $key = null, ?User $as = null): Order
    {
        return app(PlaceOrder::class)->handle($as ?? $this->customer, $lines, $data + [
            'type' => 'delivery',
            'payment_method' => 'cash',
            'address_id' => $this->address->id,
            'phone' => '0990000000',
        ], $key);
    }

    private function line(Product $product, int $quantity = 1, array $optionIds = []): array
    {
        return ['product_id' => $product->id, 'option_ids' => $optionIds, 'quantity' => $quantity, 'notes' => null];
    }

    private function assertOrderFails(string $message, callable $callback): void
    {
        try {
            $callback();
            $this->fail('Se esperaba un error: '.$message);
        } catch (ValidationException $e) {
            $this->assertStringContainsString($message, $e->errors()['order'][0]);
        }
    }

    public function test_hu04_two_pizzas_delivered_to_centro_paid_in_cash(): void
    {
        $order = $this->place(['a' => $this->line($this->pizza, 2)], ['cash_tendered' => '20']);

        $this->assertSame('PIZ-000001', $order->code);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame('16.00', $order->subtotal);
        $this->assertSame('1.50', $order->delivery_fee);
        $this->assertSame('17.50', $order->total);
        $this->assertSame(PaymentStatus::Pending, $order->payment->status);
        $this->assertSame('2.50', $order->payment->change());
        $this->assertSame($this->address->fullAddress(), $order->delivery_address);

        // Historial: (nada) → pendiente.
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id, 'from_status' => null, 'to_status' => 'pending',
        ]);
    }

    public function test_rf_not_03_placing_an_order_dispatches_order_placed_and_a_failed_one_does_not(): void
    {
        Event::fake([OrderPlaced::class]);

        $order = $this->place(['a' => $this->line($this->pizza, 2)]);
        Event::assertDispatched(OrderPlaced::class, fn ($e) => $e->order->is($order));

        $this->assertOrderFails('Pago rechazado', fn () => $this->place(
            ['a' => $this->line($this->pizza, 2)],
            ['payment_method' => 'card', 'card_number' => '4000 0000 0000 0002'],
        ));
        Event::assertDispatchedTimes(OrderPlaced::class, 1);
    }

    public function test_paused_restaurant_does_not_receive_orders(): void
    {
        $this->tenant->update(['is_paused' => true]);

        $this->assertOrderFails('El restaurante no está recibiendo pedidos',
            fn () => $this->place(['a' => $this->line($this->pizza, 2)]));

        $this->assertSame(0, Order::count());
    }

    public function test_closed_restaurant_does_not_receive_orders(): void
    {
        $this->travelTo(now()->setTime(23, 59, 30));   // cierra a las 23:59

        $this->assertOrderFails('El restaurante no está recibiendo pedidos',
            fn () => $this->place(['a' => $this->line($this->pizza, 2)]));
    }

    public function test_prices_always_come_from_the_database(): void
    {
        // Un request manipulado podría mandar "price"; el carrito ni lo guarda y el cálculo lo ignora.
        $line = $this->line($this->pizza, 2) + ['price' => '0.01', 'unit_price' => '0.01'];

        $order = $this->place(['a' => $line]);

        $this->assertSame('16.00', $order->subtotal);
        $this->assertSame('8.00', $order->items->first()->unit_price);
    }

    public function test_declined_card_creates_nothing(): void
    {
        $this->assertOrderFails('Pago rechazado', fn () => $this->place(
            ['a' => $this->line($this->pizza, 2)],
            ['payment_method' => 'card', 'card_number' => '4000 0000 0000 0002'],
        ));

        $this->assertSame(0, Order::count());
        $this->assertSame(0, $this->tenant->fresh()->order_sequence);   // no consumió número
    }

    public function test_approved_card_is_paid_and_only_last4_is_stored(): void
    {
        $order = $this->place(['a' => $this->line($this->pizza, 2)], ['payment_method' => 'card', 'card_number' => '4242 4242 4242 4242']);

        $this->assertSame(PaymentStatus::Paid, $order->payment->status);
        $this->assertSame('4242', $order->payment->card_last4);
        $this->assertNotNull($order->payment->paid_at);
        $this->assertStringStartsWith('SIM-', $order->payment->reference);
        $this->assertDatabaseMissing('payments', ['reference' => '4242424242424242']);
    }

    public function test_invalid_card_number_is_rejected(): void
    {
        $this->assertOrderFails('no es válido', fn () => $this->place(
            ['a' => $this->line($this->pizza)],
            ['payment_method' => 'card', 'card_number' => '1234'],
        ));
    }

    public function test_cash_tendered_must_cover_the_total(): void
    {
        $this->assertOrderFails('mayor o igual al total', fn () => $this->place(
            ['a' => $this->line($this->pizza, 2)], ['cash_tendered' => '10'],
        ));
    }

    public function test_zone_minimum_order_uses_the_subtotal(): void
    {
        $norte = DeliveryZone::factory()->for($this->tenant)->create(['name' => 'Norte', 'fee' => '2.50', 'min_order' => '10.00']);
        $address = Address::factory()->for($this->tenant)->create(['user_id' => $this->customer->id, 'delivery_zone_id' => $norte->id]);

        // $8 + $2.50 de envío pasa de $10, pero el mínimo se mide sobre el subtotal (RN-07).
        $this->assertOrderFails('Pedido mínimo para Norte: $ 10.00', fn () => $this->place(
            ['a' => $this->line($this->pizza)], ['address_id' => $address->id],
        ));
    }

    public function test_address_of_another_customer_is_rejected(): void
    {
        $other = Address::factory()->for($this->tenant)->create(['delivery_zone_id' => $this->centro->id]);

        $this->assertOrderFails('Elige una dirección', fn () => $this->place(
            ['a' => $this->line($this->pizza, 2)], ['address_id' => $other->id],
        ));
    }

    public function test_inactive_zone_is_rejected(): void
    {
        $this->centro->update(['is_active' => false]);

        $this->assertOrderFails('no hacemos entregas', fn () => $this->place(['a' => $this->line($this->pizza, 2)]));
    }

    public function test_pickup_has_no_delivery_fee_and_needs_no_address(): void
    {
        $order = $this->place(['a' => $this->line($this->pizza)], ['type' => 'pickup', 'address_id' => null]);

        $this->assertSame('0.00', $order->delivery_fee);
        $this->assertSame('8.00', $order->total);
        $this->assertNull($order->delivery_address);
    }

    public function test_disabled_order_type_and_payment_method_are_rejected(): void
    {
        $this->tenant->update(['accepts_pickup' => false, 'accepts_card' => false]);

        $this->assertOrderFails('no acepta pedidos', fn () => $this->place(['a' => $this->line($this->pizza)], ['type' => 'pickup']));
        $this->assertOrderFails('no acepta pagos', fn () => $this->place(
            ['a' => $this->line($this->pizza, 2)], ['payment_method' => 'card', 'card_number' => '4242424242424242'],
        ));
    }

    public function test_sold_out_product_is_rejected_by_name(): void
    {
        $this->pizza->update(['is_available' => false]);

        $this->assertOrderFails('Pizza Margarita ya no está disponible', fn () => $this->place(['a' => $this->line($this->pizza, 2)]));
    }

    public function test_product_of_another_restaurant_is_rejected(): void
    {
        $foreign = Product::factory()->for(Category::factory()->for(Tenant::factory()))->create();

        $this->assertOrderFails('ya no está disponible', fn () => $this->place(['a' => $this->line($foreign, 2)]));
    }

    public function test_empty_cart_is_rejected(): void
    {
        $this->assertOrderFails('vacío', fn () => $this->place([]));
    }

    public function test_quantity_must_be_between_1_and_50(): void
    {
        $this->assertOrderFails('Cantidad no permitida', fn () => $this->place(['a' => $this->line($this->pizza, 51)]));
    }

    public function test_modifiers_are_priced_validated_and_snapshotted(): void
    {
        $size = ModifierGroup::factory()->for($this->pizza)->required()->create();
        $mediana = ModifierOption::factory()->for($size, 'group')->create(['name' => 'Mediana', 'price' => '3.00']);
        $extras = ModifierGroup::factory()->for($this->pizza)->create(['name' => 'Extras', 'min_select' => 0, 'max_select' => 1]);
        $queso = ModifierOption::factory()->for($extras, 'group')->create(['name' => 'Queso', 'price' => '1.50']);
        $aceitunas = ModifierOption::factory()->for($extras, 'group')->create(['price' => '1.00']);

        // Falta el tamaño obligatorio (RN-04).
        $this->assertOrderFails('Tamaño', fn () => $this->place(['a' => $this->line($this->pizza, 2)]));
        // Pasa del máximo de Extras.
        $this->assertOrderFails('hasta 1', fn () => $this->place(['a' => $this->line($this->pizza, 2, [$mediana->id, $queso->id, $aceitunas->id])]));

        $order = $this->place(['a' => $this->line($this->pizza, 2, [$mediana->id, $queso->id])]);

        // (8 + 3 + 1.50) × 2 = 25.00
        $item = $order->items->first();
        $this->assertSame('12.50', $item->unit_price);
        $this->assertSame('25.00', $item->line_total);
        $this->assertEqualsCanonicalizing(['Mediana', 'Queso'], $item->options->pluck('name')->all());

        // RN-26: si después cambia el menú, el pedido guardado no cambia.
        $mediana->update(['name' => 'Mediana XL', 'price' => '9.00']);
        $this->assertSame('Mediana', $item->options()->where('modifier_option_id', $mediana->id)->value('name'));
    }

    public function test_option_of_another_product_is_rejected(): void
    {
        $other = Product::factory()->for($this->pizza->category)->create();
        $foreignOption = ModifierOption::factory()->for(ModifierGroup::factory()->for($other), 'group')->create();

        $this->assertOrderFails('opciones', fn () => $this->place(['a' => $this->line($this->pizza, 2, [$foreignOption->id])]));
    }

    public function test_codes_are_sequential_per_restaurant(): void
    {
        $this->place(['a' => $this->line($this->pizza, 2)]);
        $second = $this->place(['a' => $this->line($this->pizza, 2)]);

        $this->assertSame('PIZ-000002', $second->code);

        // Otro restaurante empieza su propia secuencia.
        $sushi = Tenant::factory()->openAllDay()->create(['slug' => 'sushi']);
        $this->inTenant($sushi);
        $customer = User::factory()->for($sushi)->customer()->create();
        $roll = Product::factory()->for(Category::factory()->for($sushi))->create(['price' => '6.00']);

        $order = app(PlaceOrder::class)->handle($customer, ['a' => $this->line($roll)], [
            'type' => 'pickup', 'payment_method' => 'cash', 'phone' => '099',
        ]);

        $this->assertSame('SUS-000001', $order->code);
    }

    public function test_same_idempotency_key_creates_a_single_order(): void
    {
        $first = $this->place(['a' => $this->line($this->pizza, 2)], [], 'clave-123');
        $second = $this->place(['a' => $this->line($this->pizza, 2)], [], 'clave-123');

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Order::count());
    }
}
