<?php

namespace Tests\Feature\Checkout;

use App\Actions\CalculateOrderTotals;
use App\Actions\PlaceOrder;
use App\Actions\TransitionOrder;
use App\Cart\Cart;
use App\Enums\OrderStatus;
use App\Livewire\Storefront\ProductModal;
use App\Models\Address;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Inventario (caso práctico U3 T4, "validación de inventario físico"):
 * el pedido valida y descuenta existencias dentro de la transacción.
 */
class StockTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $customer;

    private User $staff;

    private User $admin;

    private Address $address;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(12, 0));

        $this->tenant = Tenant::factory()->openAllDay()->create(['slug' => 'pizzeria']);
        $this->inTenant($this->tenant);

        $this->customer = User::factory()->for($this->tenant)->customer()->create();
        $this->staff = User::factory()->for($this->tenant)->staff()->create();
        $this->admin = User::factory()->for($this->tenant)->admin()->create();
        $zone = DeliveryZone::factory()->for($this->tenant)->create(['fee' => '1.00', 'min_order' => '0.00']);
        $this->address = Address::factory()->for($this->tenant)->create([
            'user_id' => $this->customer->id, 'delivery_zone_id' => $zone->id,
        ]);
        $this->category = Category::factory()->for($this->tenant)->create();
    }

    private function product(?int $stock, string $name = 'Tiramisú'): Product
    {
        return Product::factory()->for($this->tenant)->for($this->category)
            ->create(['name' => $name, 'price' => '4.00', 'stock' => $stock]);
    }

    private function place(array $lines): Order
    {
        return app(PlaceOrder::class)->handle($this->customer, $lines, [
            'type' => 'delivery',
            'payment_method' => 'cash',
            'address_id' => $this->address->id,
            'phone' => '0990000000',
        ]);
    }

    private function line(Product $product, int $quantity, string $key = 'a'): array
    {
        return [$key => ['product_id' => $product->id, 'option_ids' => [], 'quantity' => $quantity, 'notes' => null]];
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

    public function test_placing_an_order_decrements_the_stock(): void
    {
        $tiramisu = $this->product(5);

        $this->place($this->line($tiramisu, 2));

        $this->assertSame(3, $tiramisu->refresh()->stock);
    }

    public function test_product_without_stock_control_sells_without_limit(): void
    {
        $pizza = $this->product(null, 'Pizza');

        $this->place($this->line($pizza, 40));

        $this->assertNull($pizza->refresh()->stock);
    }

    public function test_order_is_rejected_when_stock_is_not_enough_and_nothing_is_created(): void
    {
        $tiramisu = $this->product(2);

        $this->assertOrderFails('Solo quedan 2 unidades de Tiramisú', fn () => $this->place($this->line($tiramisu, 3)));

        $this->assertSame(2, $tiramisu->refresh()->stock);
        $this->assertSame(0, Order::count());
    }

    public function test_quantities_of_the_same_product_in_several_lines_are_added_up(): void
    {
        $tiramisu = $this->product(3);

        $this->assertOrderFails('Solo quedan 3 unidades', fn () => $this->place(
            $this->line($tiramisu, 2, 'a') + $this->line($tiramisu, 2, 'b')
        ));

        $this->place($this->line($tiramisu, 1, 'a') + $this->line($tiramisu, 2, 'b'));
        $this->assertSame(0, $tiramisu->refresh()->stock);
    }

    public function test_a_failing_line_rolls_back_the_stock_of_the_other_lines(): void
    {
        $tiramisu = $this->product(5);
        $brownie = $this->product(1, 'Brownie');

        $this->assertOrderFails('Brownie', fn () => $this->place(
            $this->line($tiramisu, 2, 'a') + $this->line($brownie, 2, 'b')
        ));

        $this->assertSame(5, $tiramisu->refresh()->stock);
        $this->assertSame(1, $brownie->refresh()->stock);
    }

    public function test_sold_out_product_is_not_orderable(): void
    {
        $tiramisu = $this->product(0);

        $this->assertTrue($tiramisu->isSoldOut());
        $this->assertFalse(Product::orderable()->whereKey($tiramisu->id)->exists());
        $this->assertOrderFails('Tiramisú se agotó', fn () => $this->place($this->line($tiramisu, 1)));
    }

    public function test_rejecting_or_cancelling_returns_the_units_to_stock(): void
    {
        $tiramisu = $this->product(5);

        $rejected = $this->place($this->line($tiramisu, 2));
        app(TransitionOrder::class)->handle($rejected, OrderStatus::Rejected, $this->staff, 'Sin cocinero');
        $this->assertSame(5, $tiramisu->refresh()->stock);

        $cancelled = $this->place($this->line($tiramisu, 1));
        app(TransitionOrder::class)->handle($cancelled, OrderStatus::Accepted, $this->staff, null, 20);
        app(TransitionOrder::class)->handle($cancelled, OrderStatus::Cancelled, $this->admin, 'Se cortó la luz');
        $this->assertSame(5, $tiramisu->refresh()->stock);
    }

    public function test_failed_delivery_does_not_return_the_units(): void
    {
        $tiramisu = $this->product(5);
        $courier = User::factory()->for($this->tenant)->courier()->create();
        $order = $this->place($this->line($tiramisu, 2));

        $transition = app(TransitionOrder::class);
        $transition->handle($order, OrderStatus::Accepted, $this->staff, null, 20);
        $transition->handle($order, OrderStatus::Preparing, $this->staff);
        $transition->handle($order, OrderStatus::Ready, $this->staff);
        $order->refresh()->forceFill(['courier_id' => $courier->id])->save();
        $transition->handle($order, OrderStatus::OnTheWay, $courier);
        $transition->handle($order, OrderStatus::Failed, $courier, 'No respondió');

        $this->assertSame(3, $tiramisu->refresh()->stock);
    }

    public function test_cart_totals_flag_the_stock_problem(): void
    {
        $tiramisu = $this->product(1);

        $totals = app(CalculateOrderTotals::class)->handle($this->line($tiramisu, 2));

        $this->assertTrue($totals->hasProblems());
        $this->assertStringContainsString('Solo queda 1 unidad de Tiramisú', $totals->problems()[0]);
    }

    public function test_admin_sets_and_clears_the_stock_from_the_product_form(): void
    {
        $product = $this->product(null);
        $data = ['category_id' => $this->category->id, 'name' => $product->name, 'price' => '4.00', 'is_available' => '1'];

        $this->actingAs($this->admin)->put("/admin/products/{$product->id}", $data + ['stock' => '7'])
            ->assertSessionHasNoErrors();
        $this->assertSame(7, $product->refresh()->stock);

        $this->actingAs($this->admin)->put("/admin/products/{$product->id}", $data + ['stock' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($product->refresh()->stock);

        $this->actingAs($this->admin)->put("/admin/products/{$product->id}", $data + ['stock' => '-1'])
            ->assertSessionHasErrors('stock');
    }

    public function test_storefront_shows_sold_out_and_last_units(): void
    {
        $this->product(0, 'Tiramisú');
        $this->product(2, 'Brownie');

        $this->get($this->tenant->url())
            ->assertOk()
            ->assertSeeInOrder(['Tiramisú', 'Agotado'])
            ->assertSeeInOrder(['Brownie', '¡Últimas 2!']);
    }

    public function test_product_modal_respects_the_stock_including_what_is_already_in_the_cart(): void
    {
        $brownie = $this->product(2, 'Brownie');

        Livewire::test(ProductModal::class)
            ->dispatch('open-product', productId: $brownie->id)
            ->call('increment')
            ->call('increment')                    // no pasa de 2
            ->assertSet('quantity', 2)
            ->call('add')
            ->assertHasNoErrors()
            ->dispatch('open-product', productId: $brownie->id)
            ->call('add')                          // 2 en el carrito + 1
            ->assertHasErrors('choices')
            ->assertSee('Solo quedan 2 unidades de Brownie');

        $this->assertSame(2, collect(app(Cart::class)->lines())->sum('quantity'));
    }

    public function test_admin_menu_and_product_form_show_the_stock(): void
    {
        $tiramisu = $this->product(0, 'Tiramisú');
        $this->product(9, 'Brownie');

        $this->actingAs($this->admin)->get('/admin/menu')
            ->assertOk()
            ->assertSeeInOrder(['Tiramisú', 'Sin stock'])
            ->assertSeeInOrder(['Brownie', 'Stock: 9']);

        $this->actingAs($this->admin)->get("/admin/products/{$tiramisu->id}/edit")
            ->assertOk()
            ->assertSee('name="stock"', false)
            ->assertSee('Sin control de stock');
    }
}
