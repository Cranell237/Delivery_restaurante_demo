<?php

namespace Tests\Feature\Checkout;

use App\Actions\PlaceOrder;
use App\Cart\Cart;
use App\Livewire\Storefront\CartPanel;
use App\Livewire\Storefront\Checkout;
use App\Livewire\Storefront\ProductModal;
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
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Menú público, carrito, checkout, confirmación y direcciones
 * (RF-CAT-01…06, RF-CHK-01…09, RF-CLI-04).
 */
class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Category $pizzas;

    private Product $pizza;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(12, 0));
        $this->tenant = Tenant::factory()->openAllDay()->create(['slug' => 'pizzeria', 'name' => 'Pizzería Test']);
        $this->pizzas = Category::factory()->for($this->tenant)->create(['name' => 'Pizzas']);
        $this->pizza = Product::factory()->for($this->pizzas)->create(['name' => 'Pizza Margarita', 'price' => '8.00']);
    }

    public function test_menu_shows_active_categories_and_marks_sold_out(): void
    {
        Product::factory()->for($this->pizzas)->unavailable()->create(['name' => 'Pizza Agotada']);
        $hidden = Category::factory()->for($this->tenant)->inactive()->create(['name' => 'Categoría Oculta']);
        Product::factory()->for($hidden)->create(['name' => 'Producto Oculto']);

        $this->onTenant($this->tenant)->get('/')
            ->assertOk()
            ->assertSee('Pizzería Test')
            ->assertSee('Abierto')
            ->assertSee('Pizza Margarita')
            ->assertSee('Pizza Agotada')
            ->assertSee('Agotado')
            ->assertDontSee('Categoría Oculta')
            ->assertDontSee('Producto Oculto');
    }

    public function test_paused_restaurant_shows_the_menu_but_blocks_checkout(): void
    {
        $this->tenant->update(['is_paused' => true]);

        $this->onTenant($this->tenant)->get('/')
            ->assertOk()
            ->assertSee('Pizza Margarita')
            ->assertSee('Pausado')
            ->assertSee('pausó los pedidos');
    }

    public function test_central_domain_still_shows_the_landing(): void
    {
        $this->onCentral()->get('/')->assertOk()->assertDontSee('Pizzería Test')->assertDontSee('Tu pedido');
    }

    public function test_product_modal_validates_required_group_and_adds_to_cart(): void
    {
        $this->inTenant($this->tenant);
        $size = ModifierGroup::factory()->for($this->pizza)->required()->create();
        $mediana = ModifierOption::factory()->for($size, 'group')->create(['price' => '3.00']);

        Livewire::test(ProductModal::class)
            ->dispatch('open-product', productId: $this->pizza->id)
            ->assertSee('Pizza Margarita')
            ->call('add')
            ->assertHasErrors('choices')
            ->set("choices.{$size->id}", (string) $mediana->id)
            ->call('increment')
            ->assertSee('22.00')                 // (8 + 3) × 2
            ->call('add')
            ->assertHasNoErrors()
            ->assertDispatched('cart-updated')
            ->assertSet('productId', null);

        $line = array_values(app(Cart::class)->lines())[0];
        $this->assertSame([$mediana->id], $line['option_ids']);
        $this->assertSame(2, $line['quantity']);
    }

    public function test_sold_out_product_does_not_open(): void
    {
        $this->inTenant($this->tenant);
        $this->pizza->update(['is_available' => false]);

        Livewire::test(ProductModal::class)
            ->dispatch('open-product', productId: $this->pizza->id)
            ->assertSet('productId', null);
    }

    public function test_cart_merges_identical_lines_and_updates_quantities(): void
    {
        $this->inTenant($this->tenant);
        $cart = app(Cart::class);
        $cart->add($this->pizza->id, [], 1, 'sin cebolla');
        $cart->add($this->pizza->id, [], 2, 'sin cebolla');
        $cart->add($this->pizza->id, [], 1);            // otra nota → otra línea

        $this->assertCount(2, $cart->lines());
        $this->assertSame(4, $cart->count());

        $key = array_key_first($cart->lines());

        Livewire::test(CartPanel::class)
            ->assertSee('32.00')
            ->call('increment', $key)
            ->assertSee('40.00')
            ->call('remove', $key)
            ->assertSee('8.00');

        $this->assertSame(1, $cart->count());
    }

    public function test_cart_is_separate_per_restaurant(): void
    {
        $this->inTenant($this->tenant);
        app(Cart::class)->add($this->pizza->id, [], 1);

        $this->inTenant(Tenant::factory()->create());
        $this->assertTrue(app(Cart::class)->isEmpty());
    }

    public function test_guests_are_sent_to_login_and_personnel_can_not_checkout(): void
    {
        $this->onTenant($this->tenant)->get('/checkout')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->for($this->tenant)->staff()->create())
            ->get('/checkout')->assertForbidden();
    }

    public function test_full_checkout_with_livewire(): void
    {
        $this->inTenant($this->tenant);
        $customer = User::factory()->for($this->tenant)->customer()->create(['phone' => '0991112222']);
        $zone = DeliveryZone::factory()->for($this->tenant)->create(['fee' => '1.50', 'min_order' => '5']);
        $address = Address::factory()->for($this->tenant)->create(['user_id' => $customer->id, 'delivery_zone_id' => $zone->id]);
        app(Cart::class)->add($this->pizza->id, [], 2);

        $this->actingAs($customer);

        Livewire::test(Checkout::class)
            ->assertSet('addressId', $address->id)
            ->assertSee('17.50')
            ->set('cashTendered', '20')
            ->assertSee('Vuelto: $ 2.50')
            ->call('place')
            ->assertHasNoErrors()
            ->assertRedirect(route('orders.show', Order::first()));

        $this->assertSame('PIZ-000001', Order::first()->code);
        $this->assertTrue(app(Cart::class)->isEmpty());
    }

    public function test_checkout_shows_place_order_errors(): void
    {
        $this->inTenant($this->tenant);
        $customer = User::factory()->for($this->tenant)->customer()->create();
        app(Cart::class)->add($this->pizza->id, [], 2);
        $this->actingAs($customer);

        Livewire::test(Checkout::class)
            ->set('type', 'pickup')
            ->set('paymentMethod', 'card')
            ->set('cardNumber', '4000 0000 0000 0002')
            ->call('place')
            ->assertHasErrors('order')
            ->assertSee('Pago rechazado');

        $this->assertSame(0, Order::count());
        $this->assertFalse(app(Cart::class)->isEmpty());   // el carrito sigue ahí
    }

    public function test_checkout_creates_a_new_address_inline(): void
    {
        $this->inTenant($this->tenant);
        $customer = User::factory()->for($this->tenant)->customer()->create();
        $zone = DeliveryZone::factory()->for($this->tenant)->create();
        $inactive = DeliveryZone::factory()->for($this->tenant)->create(['is_active' => false]);
        $this->actingAs($customer);

        Livewire::test(Checkout::class)
            ->assertSet('addingAddress', true)
            ->set('newAddress.street', 'Av. Amazonas')
            ->set('newAddress.label', 'Casa')
            ->set('newAddress.delivery_zone_id', $inactive->id)
            ->call('saveAddress')
            ->assertHasErrors('newAddress.delivery_zone_id')
            ->set('newAddress.delivery_zone_id', $zone->id)
            ->call('saveAddress')
            ->assertHasNoErrors()
            ->assertSet('addingAddress', false);

        $this->assertSame(1, $customer->addresses()->count());
    }

    public function test_only_the_owner_sees_the_order_confirmation(): void
    {
        $this->inTenant($this->tenant);
        $customer = User::factory()->for($this->tenant)->customer()->create();
        $order = app(PlaceOrder::class)->handle($customer, [
            'a' => ['product_id' => $this->pizza->id, 'option_ids' => [], 'quantity' => 1, 'notes' => null],
        ], ['type' => 'pickup', 'payment_method' => 'cash', 'phone' => '099']);

        $this->actingAs($customer)->get("/orders/{$order->id}")
            ->assertOk()->assertSee('PIZ-000001')->assertSee('Pizza Margarita');

        $this->actingAs(User::factory()->for($this->tenant)->customer()->create())
            ->get("/orders/{$order->id}")->assertForbidden();

        $this->actingAs(User::factory()->for($this->tenant)->staff()->create())
            ->get("/orders/{$order->id}")->assertOk();

        $this->actingAs(User::factory()->for(Tenant::factory())->customer()->create())
            ->get("/orders/{$order->id}")->assertNotFound();
    }

    public function test_customer_manages_own_addresses(): void
    {
        $customer = User::factory()->for($this->tenant)->customer()->create();
        $zone = DeliveryZone::factory()->for($this->tenant)->create(['name' => 'Centro']);

        $this->actingAs($customer)->post('/addresses', [
            'label' => 'Oficina', 'street' => 'Calle 1', 'delivery_zone_id' => $zone->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($customer)->get('/addresses')->assertOk()->assertSee('Oficina');

        $others = Address::factory()->for($this->tenant)->create(['delivery_zone_id' => $zone->id]);
        $this->actingAs($customer)->put("/addresses/{$others->id}", [
            'label' => 'X', 'street' => 'Y', 'delivery_zone_id' => $zone->id,
        ])->assertForbidden();
        $this->actingAs($customer)->delete("/addresses/{$others->id}")->assertForbidden();

        // Zona de otro restaurante.
        $foreignZone = DeliveryZone::factory()->for(Tenant::factory())->create();
        $this->actingAs($customer)->post('/addresses', [
            'label' => 'Z', 'street' => 'Z', 'delivery_zone_id' => $foreignZone->id,
        ])->assertSessionHasErrors('delivery_zone_id');
    }
}
