<?php

namespace Tests\Feature\Domain;

use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Los seeders cargan los datos demo y son idempotentes (docs/05 §5).
 */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = [
        'tenants', 'users', 'business_hours', 'delivery_zones', 'addresses',
        'categories', 'products', 'modifier_groups', 'modifier_options',
        'orders', 'order_items', 'payments', 'order_status_histories',
    ];

    private function counts(): array
    {
        return collect(self::TABLES)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    }

    public function test_seeding_twice_does_not_duplicate_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $first = $this->counts();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($first, $this->counts());
        $this->assertSame(2, $first['tenants']);
        $this->assertSame(8, $first['users']);
        $this->assertSame(14, $first['business_hours']);
        $this->assertSame(6, $first['delivery_zones']);
        $this->assertSame(16, $first['orders']);   // OrderSeeder::TARGET por restaurante
    }

    public function test_demo_orders_cover_the_board_columns_with_history(): void
    {
        $this->seed(DatabaseSeeder::class);

        app(TenantManager::class)->setTenant(Tenant::where('slug', 'pizzeria')->sole());

        $statuses = Order::pluck('status')->map->value->unique()->sort()->values()->all();
        $this->assertSame(['accepted', 'delivered', 'on_the_way', 'pending', 'preparing', 'ready', 'rejected'], $statuses);
        $this->assertSame('PIZ-000001', Order::orderBy('id')->first()->code);
        $this->assertNotNull(Order::where('status', 'on_the_way')->sole()->courier_id);
        $this->assertSame(6, Order::where('status', 'delivered')->sole()->statusHistory()->count());
    }

    public function test_demo_menu_has_required_size_group_on_pizzas(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pizzeria = Tenant::where('slug', 'pizzeria')->sole();
        app(TenantManager::class)->setTenant($pizzeria);

        $margarita = Product::where('name', 'Pizza Margarita')->sole();
        $size = $margarita->modifierGroups->firstWhere('name', 'Tamaño');

        $this->assertTrue($size->isRequired());
        $this->assertSame(1, $size->max_select);
        $this->assertSame(['Personal', 'Mediana', 'Familiar'], $size->options->pluck('name')->all());
        $this->assertGreaterThanOrEqual(8, Product::count());
        $this->assertTrue(Product::where('is_available', false)->exists(), 'Hay un producto agotado para la demo');
    }
}
