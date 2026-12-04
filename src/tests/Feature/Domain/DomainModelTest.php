<?php

namespace Tests\Feature\Domain;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Models\Category;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Modelos, relaciones, factories y aislamiento de los modelos de negocio.
 */
class DomainModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cada factory crea registros coherentes: el hijo queda en el mismo
     * restaurante que su padre.
     */
    public function test_factories_keep_children_in_the_parent_tenant(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();
        $this->assertSame($category->tenant_id, $product->tenant_id);

        $option = ModifierOption::factory()->create();
        $this->assertSame($option->group->tenant_id, $option->tenant_id);
        $this->assertSame($option->group->product->tenant_id, $option->tenant_id);

        $address = Address::factory()->create();
        $this->assertSame($address->user->tenant_id, $address->tenant_id);
        $this->assertSame($address->deliveryZone->tenant_id, $address->tenant_id);

        $itemOption = OrderItemOption::factory()->create();
        $item = $itemOption->orderItem;
        $this->assertSame($item->tenant_id, $itemOption->tenant_id);
        $this->assertSame($item->order->tenant_id, $item->tenant_id);
        $this->assertSame($item->product->tenant_id, $item->tenant_id);
        $this->assertSame($item->order->customer->tenant_id, $item->tenant_id);

        $payment = Payment::factory()->card()->create();
        $this->assertSame($payment->order->tenant_id, $payment->tenant_id);
        $this->assertSame('4242', $payment->card_last4);

        $history = OrderStatusHistory::factory()->create();
        $this->assertSame($history->order->tenant_id, $history->tenant_id);
    }

    /**
     * RNF-SEG-01: los modelos de negocio también se filtran por tenant.
     */
    public function test_business_models_are_scoped_to_the_current_tenant(): void
    {
        $pizzeria = Tenant::factory()->create();
        $sushi = Tenant::factory()->create();
        Product::factory()->for($pizzeria)->count(3)->create();
        $sushiProduct = Product::factory()->for($sushi)->create();
        Order::factory()->for($sushi)->create();

        app(TenantManager::class)->setTenant($pizzeria);

        $this->assertSame(3, Product::count());
        $this->assertSame(0, Order::count());
        $this->assertNull(Product::find($sushiProduct->id));
    }

    public function test_children_created_through_relations_inherit_the_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        app(TenantManager::class)->setTenant($tenant);

        $category = $tenant->categories()->create(['name' => 'Pizzas']);
        $product = $category->products()->create(['name' => 'Margarita', 'price' => '8.00']);
        $group = $product->modifierGroups()->create(['name' => 'Tamaño', 'min_select' => 1, 'max_select' => 1]);
        $option = $group->options()->create(['name' => 'Familiar', 'price' => '6.00']);

        $this->assertSame($tenant->id, $product->tenant_id);
        $this->assertSame($tenant->id, $option->tenant_id);
        $this->assertTrue($group->isRequired());
    }

    /**
     * RN-02: solo se puede pedir lo disponible y de categorías activas.
     */
    public function test_orderable_scope(): void
    {
        $tenant = Tenant::factory()->create();
        $active = Category::factory()->for($tenant)->create();
        $inactive = Category::factory()->for($tenant)->inactive()->create();

        $ok = Product::factory()->for($active)->create();
        Product::factory()->for($active)->unavailable()->create();
        Product::factory()->for($inactive)->create();

        app(TenantManager::class)->setTenant($tenant);

        $this->assertEquals([$ok->id], Product::orderable()->pluck('id')->all());
    }

    public function test_order_casts_relations_and_status_factory(): void
    {
        $order = Order::factory()->withStatus(OrderStatus::OnTheWay)->create();
        OrderItem::factory()->for($order)->count(2)->create();
        Payment::factory()->for($order)->create(['cash_tendered' => $order->total + 5]);

        $order->refresh();

        $this->assertSame(OrderStatus::OnTheWay, $order->status);
        $this->assertSame(OrderType::Delivery, $order->type);
        $this->assertNotNull($order->accepted_at);
        $this->assertNotNull($order->dispatched_at);
        $this->assertNull($order->delivered_at);
        $this->assertCount(2, $order->items);
        $this->assertSame(PaymentMethod::Cash, $order->payment->method);
        $this->assertSame('5.00', $order->payment->change());   // RN-28
        $this->assertTrue($order->customer->orders->contains($order));
    }

    public function test_pickup_orders_have_no_delivery_fee(): void
    {
        $order = Order::factory()->pickup()->create();

        $this->assertFalse($order->isDelivery());
        $this->assertSame('0.00', $order->delivery_fee);
        $this->assertSame($order->subtotal, $order->total);
        $this->assertNull($order->delivery_zone_id);
    }

    /**
     * RN-16: el estado no se asigna en masa; solo lo cambiará TransitionOrder.
     */
    public function test_status_is_not_mass_assignable(): void
    {
        $order = Order::factory()->create();

        $order->fill(['status' => OrderStatus::Delivered->value]);

        $this->assertSame(OrderStatus::Pending, $order->status);
    }

    public function test_order_prefix_comes_from_the_slug(): void
    {
        $this->assertSame('PIZ', Tenant::factory()->make(['slug' => 'pizzeria-don-mario'])->orderPrefix());
        $this->assertSame('SUS', Tenant::factory()->make(['slug' => 'sushi'])->orderPrefix());
    }
}
