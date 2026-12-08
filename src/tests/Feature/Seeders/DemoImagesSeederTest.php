<?php

namespace Tests\Feature\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Database\Seeders\DemoImagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Imágenes demo del repo (database/seeders/images) → disco public.
 */
class DemoImagesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_attaches_logo_cover_and_product_photos_without_overwriting(): void
    {
        Storage::fake('public');
        $tenant = Tenant::factory()->create(['slug' => 'pizzeria']);
        $this->inTenant($tenant);
        $category = Category::factory()->for($tenant)->create();
        $margarita = Product::factory()->for($tenant)->for($category)->create(['name' => 'Pizza Margarita']);
        $custom = Product::factory()->for($tenant)->for($category)->create(['name' => 'Tiramisú', 'image_path' => 'tenants/x/propia.jpg']);
        $unknown = Product::factory()->for($tenant)->for($category)->create(['name' => 'Plato sin foto']);

        $this->seed(DemoImagesSeeder::class);
        $this->seed(DemoImagesSeeder::class); // idempotente

        $tenant->refresh();
        $this->assertSame("tenants/{$tenant->id}/logo.svg", $tenant->logo_path);
        $this->assertSame("tenants/{$tenant->id}/cover.jpg", $tenant->cover_path);
        Storage::disk('public')->assertExists([$tenant->logo_path, $tenant->cover_path]);

        $this->assertSame("tenants/{$tenant->id}/products/pizza-margarita.jpg", $margarita->refresh()->image_path);
        Storage::disk('public')->assertExists($margarita->image_path);

        $this->assertSame('tenants/x/propia.jpg', $custom->refresh()->image_path, 'No pisa la imagen del admin');
        $this->assertNull($unknown->refresh()->image_path);
    }
}
