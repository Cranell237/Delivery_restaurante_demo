<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Gestión del menú (RF-MEN-01…07, RN-70…73) — Stitch 13 y 14.
 */
class MenuManagementTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->admin = User::factory()->for($this->tenant)->admin()->create();
        $this->category = Category::factory()->for($this->tenant)->create(['name' => 'Pizzas']);
    }

    public function test_menu_lists_categories_and_filters_products(): void
    {
        Product::factory()->for($this->category)->create(['name' => 'Margarita']);
        Product::factory()->for($this->category)->unavailable()->create(['name' => 'Cuatro quesos']);

        $this->actingAs($this->admin)->get('/admin/menu')
            ->assertOk()->assertSee('Pizzas')->assertSee('Margarita')->assertSee('Cuatro quesos');

        $this->actingAs($this->admin)->get("/admin/menu?category={$this->category->id}&availability=sold_out")
            ->assertSee('Cuatro quesos')->assertDontSee('Margarita');

        $this->actingAs($this->admin)->get("/admin/menu?category={$this->category->id}&q=marg")
            ->assertSee('Margarita')->assertDontSee('Cuatro quesos');
    }

    public function test_staff_can_not_manage_the_menu(): void
    {
        $staff = User::factory()->for($this->tenant)->staff()->create();

        $this->actingAs($staff)->get('/admin/menu')->assertForbidden();
        $this->actingAs($staff)->post('/admin/categories', ['name' => 'X'])->assertForbidden();
    }

    public function test_category_crud_with_unique_name_per_restaurant(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', ['name' => 'Bebidas'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/admin/categories', ['name' => 'Bebidas'])->assertSessionHasErrors('name');

        // Otro restaurante sí puede usar el mismo nombre.
        $other = User::factory()->for(Tenant::factory())->admin()->create();
        $this->actingAs($other)->post('/admin/categories', ['name' => 'Bebidas'])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->put("/admin/categories/{$this->category->id}", ['name' => 'Pizzas', 'is_active' => '0'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($this->category->refresh()->is_active);
    }

    public function test_category_with_products_can_not_be_deleted(): void
    {
        Product::factory()->for($this->category)->create();

        $this->actingAs($this->admin)->delete("/admin/categories/{$this->category->id}")->assertSessionHas('error');
        $this->assertModelExists($this->category);

        $empty = Category::factory()->for($this->tenant)->create();
        $this->actingAs($this->admin)->delete("/admin/categories/{$empty->id}")->assertSessionHas('status');
        $this->assertModelMissing($empty);
    }

    public function test_admin_creates_a_product_with_image(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin)->post('/admin/products', [
            'category_id' => $this->category->id,
            'name' => 'Margarita',
            'description' => 'Tomate y mozzarella',
            'price' => '8.50',
            'is_available' => '1',
            'image' => $this->fakePng(),
        ]);

        $product = Product::withoutGlobalScopes()->where('name', 'Margarita')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product));
        $this->assertSame($this->tenant->id, $product->tenant_id);
        $this->assertSame('8.50', $product->price);
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_price_must_be_positive_and_category_of_same_restaurant(): void
    {
        $foreignCategory = Category::factory()->for(Tenant::factory())->create();

        $this->actingAs($this->admin)->post('/admin/products', [
            'category_id' => $foreignCategory->id,
            'name' => 'Trampa',
            'price' => '0',
        ])->assertSessionHasErrors(['category_id', 'price']);
    }

    public function test_deleting_a_product_is_soft(): void
    {
        $product = Product::factory()->for($this->category)->create();

        $this->actingAs($this->admin)->delete("/admin/products/{$product->id}")->assertRedirect();

        $this->assertSoftDeleted($product);
    }

    public function test_staff_can_mark_a_product_as_sold_out(): void
    {
        $product = Product::factory()->for($this->category)->create();
        $staff = User::factory()->for($this->tenant)->staff()->create();

        $this->actingAs($staff)->patch("/admin/products/{$product->id}/availability")->assertRedirect();
        $this->assertFalse($product->refresh()->is_available);

        $this->actingAs($staff)->patch("/admin/products/{$product->id}/availability");
        $this->assertTrue($product->refresh()->is_available);
    }

    public function test_product_of_another_restaurant_is_not_found(): void
    {
        $foreign = Product::factory()->for(Category::factory()->for(Tenant::factory()))->create();

        $this->actingAs($this->admin)->get("/admin/products/{$foreign->id}/edit")->assertNotFound();
    }

    public function test_modifier_groups_and_options(): void
    {
        $product = Product::factory()->for($this->category)->create();

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/groups", [
            'name' => 'Tamaño', 'min_select' => 1, 'max_select' => 1,
        ])->assertSessionHasNoErrors();

        $group = ModifierGroup::withoutGlobalScopes()->where('product_id', $product->id)->firstOrFail();
        $this->assertTrue($group->isRequired());

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/groups/{$group->id}/options", [
            'name' => 'Familiar', 'price' => '6.00',
        ])->assertSessionHasNoErrors();

        $option = ModifierOption::withoutGlobalScopes()->where('modifier_group_id', $group->id)->firstOrFail();
        $this->assertSame('6.00', $option->price);

        $this->actingAs($this->admin)
            ->delete("/admin/products/{$product->id}/groups/{$group->id}/options/{$option->id}")
            ->assertRedirect();
        $this->assertModelMissing($option);
    }

    public function test_min_select_can_not_exceed_max_select(): void
    {
        $product = Product::factory()->for($this->category)->create();

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/groups", [
            'name' => 'Extras', 'min_select' => 3, 'max_select' => 1,
        ])->assertSessionHasErrorsIn('modifiers', 'min_select');
    }

    public function test_group_must_belong_to_the_product_in_the_url(): void
    {
        $product = Product::factory()->for($this->category)->create();
        $otherGroup = ModifierGroup::factory()->for(Product::factory()->for($this->category))->create();

        $this->actingAs($this->admin)
            ->delete("/admin/products/{$product->id}/groups/{$otherGroup->id}")
            ->assertNotFound();
    }
}
