<?php

namespace Tests\Feature\Domain;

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
