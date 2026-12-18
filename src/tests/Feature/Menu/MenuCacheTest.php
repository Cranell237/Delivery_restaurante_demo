<?php

namespace Tests\Feature\Menu;

use App\Actions\PlaceOrder;
use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Menu\MenuCache;
use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Caché del menú: evita consultas repetidas, se invalida al cambiar algo y
 * nunca mezcla restaurantes.
 */
class MenuCacheTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Product $pizza;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->openAllDay()->create(['slug' => 'pizzeria']);
        $category = Category::factory()->for($this->tenant)->create(['name' => 'Pizzas']);
        $this->pizza = Product::factory()->for($this->tenant)->for($category)->withStock(5)
            ->create(['name' => 'Margarita', 'price' => '8.00']);
        $this->inTenant($this->tenant);
    }

    private function menu(): MenuCache
    {
        return app(MenuCache::class);
    }

    /** Consultas SQL que hace leer el menú. */
    private function queriesToReadMenu(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->menu()->categories();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    public function test_second_read_does_not_touch_the_database(): void
    {
        $this->assertGreaterThan(0, $this->queriesToReadMenu());
        $this->assertSame(0, $this->queriesToReadMenu());
    }

    public function test_cache_can_be_disabled(): void
    {
        config(['delivery.menu_cache_seconds' => 0]);

        $this->queriesToReadMenu();
        $this->assertGreaterThan(0, $this->queriesToReadMenu());
        $this->assertNull(Cache::get(MenuCache::key($this->tenant->id)));
    }

    public function test_only_plain_arrays_are_stored(): void
    {
        $this->menu()->categories();

        $stored = Cache::get(MenuCache::key($this->tenant->id));
        $this->assertSame($stored, unserialize(serialize($stored), ['allowed_classes' => false]));
    }

    public function test_menu_changes_are_visible_immediately(): void
    {
        $this->menu()->categories();
        $this->pizza->update(['price' => '9.50']);
        $this->assertSame('9.50', $this->menu()->categories()->first()->products->first()->price);

        $group = ModifierGroup::factory()->for($this->tenant)->for($this->pizza)->create();
        $option = ModifierOption::factory()->for($this->tenant)->for($group, 'group')->create(['name' => 'Grande']);
        $product = $this->menu()->categories()->first()->products->first();
        $this->assertSame('Grande', $product->modifierGroups->first()->options->first()->name);

        $option->delete();
        $this->assertCount(0, $this->menu()->categories()->first()->products->first()->modifierGroups->first()->options);

        $this->pizza->delete();
        $this->assertCount(0, $this->menu()->categories()->first()->products);
    }

    public function test_stock_changes_from_orders_refresh_the_menu(): void
    {
        $stock = fn () => $this->menu()->categories()->first()->products->first()->stock;
        $customer = User::factory()->for($this->tenant)->create();
        $this->assertSame(5, $stock());

        $order = app(PlaceOrder::class)->handle(
            $customer,
            ['a' => ['product_id' => $this->pizza->id, 'option_ids' => [], 'quantity' => 2, 'notes' => null]],
            ['type' => 'pickup', 'payment_method' => 'cash', 'phone' => '0991234567'],
        );
        $this->assertSame(3, $stock());

        app(TransitionOrder::class)->handle($order, OrderStatus::Cancelled, $customer);
        $this->assertSame(5, $stock());
    }

    public function test_each_restaurant_has_its_own_copy(): void
    {
        $other = Tenant::factory()->openAllDay()->create(['slug' => 'sushi']);
        $category = Category::factory()->for($other)->create(['name' => 'Rolls']);
        Product::factory()->for($other)->for($category)->create();

        $this->assertSame(['Pizzas'], $this->menu()->categories()->pluck('name')->all());
        $this->inTenant($other);
        $this->assertSame(['Rolls'], $this->menu()->categories()->pluck('name')->all());
    }
}
