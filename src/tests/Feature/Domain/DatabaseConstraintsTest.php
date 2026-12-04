<?php

namespace Tests\Feature\Domain;

use App\Models\BusinessHour;
use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Las reglas también se cumplen en la BD (CHECK, UNIQUE, FK), no solo en la interfaz.
 */
class DatabaseConstraintsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * RN-72: precio del producto > 0.
     */
    public function test_product_price_must_be_positive(): void
    {
        $this->expectException(QueryException::class);

        Product::factory()->create(['price' => 0]);
    }

    /**
     * RN-72: precio de una opción ≥ 0.
     */
    public function test_option_price_can_not_be_negative(): void
    {
        ModifierOption::factory()->create(['price' => 0]);

        $this->expectException(QueryException::class);
        ModifierOption::factory()->create(['price' => -1]);
    }

    /**
     * RN-73: 0 ≤ min ≤ max y max ≥ 1.
     */
    public function test_modifier_group_min_can_not_exceed_max(): void
    {
        $this->expectException(QueryException::class);

        ModifierGroup::factory()->create(['min_select' => 3, 'max_select' => 1]);
    }

    public function test_business_hours_must_close_after_opening(): void
    {
        $this->expectException(QueryException::class);

        BusinessHour::factory()->create(['opens_at' => '22:00', 'closes_at' => '09:00']);
    }

    public function test_order_item_quantity_must_be_positive(): void
    {
        $this->expectException(QueryException::class);

        OrderItem::factory()->create(['quantity' => 0]);
    }

    /**
     * RN-52: el código es único por restaurante, no global.
     */
    public function test_order_code_is_unique_per_tenant(): void
    {
        $pizzeria = Tenant::factory()->create();
        $sushi = Tenant::factory()->create();

        Order::factory()->for($pizzeria)->create(['code' => 'ABC-000001']);
        Order::factory()->for($sushi)->create(['code' => 'ABC-000001']);

        $this->expectException(QueryException::class);
        Order::factory()->for($pizzeria)->create(['code' => 'ABC-000001']);
    }

    public function test_category_name_is_unique_per_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        Category::factory()->for($tenant)->create(['name' => 'Pizzas']);
        Category::factory()->create(['name' => 'Pizzas']);

        $this->expectException(QueryException::class);
        Category::factory()->for($tenant)->create(['name' => 'Pizzas']);
    }

    /**
     * RN-71: una categoría con productos no se puede borrar.
     */
    public function test_category_with_products_can_not_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->expectException(QueryException::class);
        $product->category->delete();
    }

    /**
     * RN-70: un producto con pedidos no se borra físicamente; se usa SoftDeletes.
     */
    public function test_products_are_soft_deleted_and_orders_keep_them(): void
    {
        $item = OrderItem::factory()->create();
        $product = $item->product;

        $product->delete();

        $this->assertSoftDeleted($product);
        $this->assertNotNull($item->fresh()->product, 'La línea sigue viendo el producto borrado');
        $this->assertSame($product->name, $item->fresh()->product_name);

        $this->expectException(QueryException::class);
        $product->forceDelete();
    }
}
