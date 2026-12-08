<?php

namespace Tests\Feature\Admin;

use App\Models\Address;
use App\Models\DeliveryZone;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Configuración del restaurante (RF-CFG-01…07) — Stitch 15.
 */
class RestaurantSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['currency' => 'USD']);
        $this->admin = User::factory()->for($this->tenant)->admin()->create();
    }

    public function test_admin_sees_every_settings_tab(): void
    {
        foreach (['details', 'hours', 'zones', 'orders'] as $tab) {
            $this->actingAs($this->admin)->get('/admin/settings?tab='.$tab)->assertOk();
        }
    }

    public function test_staff_and_customers_can_not_open_settings(): void
    {
        $this->actingAs(User::factory()->for($this->tenant)->staff()->create())
            ->get('/admin/settings')->assertForbidden();

        $this->actingAs(User::factory()->for($this->tenant)->customer()->create())
            ->get('/admin/settings')->assertForbidden();
    }

    public function test_admin_updates_restaurant_data_and_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->put('/admin/settings', [
            'section' => 'details',
            'name' => 'Pizzería Renovada',
            'phone' => '099 000 0000',
            'currency' => 'EUR',
            'logo' => $this->fakePng(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->tenant->refresh();
        $this->assertSame('Pizzería Renovada', $this->tenant->name);
        $this->assertSame('EUR', $this->tenant->currency);
        Storage::disk('public')->assertExists($this->tenant->logo_path);
        $this->assertSame('€ 3.50', $this->tenant->money(3.5));
    }

    public function test_logo_must_be_an_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->put('/admin/settings', [
            'section' => 'details',
            'name' => 'X',
            'currency' => 'USD',
            'logo' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('logo');
    }

    public function test_admin_uploads_cover_and_it_replaces_the_previous_one(): void
    {
        Storage::fake('public');
        $send = fn ($file) => $this->actingAs($this->admin)->put('/admin/settings', [
            'section' => 'details',
            'name' => $this->tenant->name,
            'currency' => 'USD',
            'cover' => $file,
        ]);

        $send($this->fakePng())->assertSessionHasNoErrors();
        $first = $this->tenant->refresh()->cover_path;
        Storage::disk('public')->assertExists($first);

        $send($this->fakePng())->assertSessionHasNoErrors();
        $second = $this->tenant->refresh()->cover_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);

        $this->get($this->tenant->url())->assertSee($this->tenant->coverUrl(), false);

        $send(UploadedFile::fake()->create('portada.pdf', 10, 'application/pdf'))
            ->assertSessionHasErrors('cover');
    }

    public function test_at_least_one_order_type_and_payment_method(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', [
            'section' => 'orders',
            'accepts_delivery' => '0',
            'accepts_pickup' => '0',
            'accepts_cash' => '1',
            'accepts_card' => '0',
            'prep_time_minutes' => 20,
            'pickup_min_order' => 0,
        ])->assertSessionHasErrors();

        $this->actingAs($this->admin)->put('/admin/settings', [
            'section' => 'orders',
            'accepts_delivery' => '1',
            'accepts_pickup' => '0',
            'accepts_cash' => '1',
            'accepts_card' => '0',
            'prep_time_minutes' => 30,
            'pickup_min_order' => 0,
        ])->assertSessionHasNoErrors();

        $this->assertSame(30, $this->tenant->refresh()->prep_time_minutes);
        $this->assertFalse($this->tenant->accepts_card);
    }

    public function test_business_hours_are_replaced_with_up_to_two_shifts(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings/hours', [
            'days' => [
                1 => ['open' => '1', 'shifts' => [
                    ['opens_at' => '12:00', 'closes_at' => '15:00'],
                    ['opens_at' => '19:00', 'closes_at' => '23:00'],
                ]],
                2 => ['open' => '0'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $this->tenant->businessHours()->count());
        $this->assertDatabaseHas('business_hours', ['tenant_id' => $this->tenant->id, 'day_of_week' => 1, 'opens_at' => '19:00:00']);
    }

    public function test_closing_time_must_be_after_opening(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings/hours', [
            'days' => [1 => ['open' => '1', 'shifts' => [['opens_at' => '18:00', 'closes_at' => '10:00']]]],
        ])->assertSessionHasErrors('days.1');
    }

    public function test_staff_can_pause_but_customer_can_not(): void
    {
        $staff = User::factory()->for($this->tenant)->staff()->create();

        $this->actingAs($staff)->patch('/admin/settings/pause')->assertRedirect();
        $this->assertTrue($this->tenant->refresh()->is_paused);
        $this->assertFalse($this->tenant->canReceiveOrders());

        $this->actingAs(User::factory()->for($this->tenant)->customer()->create())
            ->patch('/admin/settings/pause')->assertForbidden();
    }

    public function test_admin_manages_delivery_zones(): void
    {
        $this->actingAs($this->admin)->post('/admin/zones', [
            'name' => 'Centro', 'fee' => '1.50', 'min_order' => '5', 'eta_minutes' => 15, 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $zone = DeliveryZone::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->firstOrFail();

        // Nombre duplicado en el mismo restaurante.
        $this->actingAs($this->admin)->post('/admin/zones', [
            'name' => 'Centro', 'fee' => '1', 'min_order' => '0', 'eta_minutes' => 10,
        ])->assertSessionHasErrors('name');

        $this->actingAs($this->admin)->put("/admin/zones/{$zone->id}", [
            'name' => 'Centro', 'fee' => '2.00', 'min_order' => '5', 'eta_minutes' => 15,
        ])->assertSessionHasNoErrors();

        $zone->refresh();
        $this->assertSame('2.00', $zone->fee);
        $this->assertFalse($zone->is_active);

        $this->actingAs($this->admin)->delete("/admin/zones/{$zone->id}")->assertRedirect();
        $this->assertModelMissing($zone);
    }

    public function test_zone_used_by_addresses_can_not_be_deleted(): void
    {
        $zone = DeliveryZone::factory()->for($this->tenant)->create();
        Address::factory()->for($this->tenant)->create([
            'delivery_zone_id' => $zone->id,
            'user_id' => User::factory()->for($this->tenant)->customer()->create()->id,
        ]);

        $this->actingAs($this->admin)->delete("/admin/zones/{$zone->id}")->assertSessionHas('error');
        $this->assertModelExists($zone);
    }

    public function test_zone_of_another_restaurant_is_not_found(): void
    {
        $foreign = DeliveryZone::factory()->for(Tenant::factory())->create();

        $this->actingAs($this->admin)->delete("/admin/zones/{$foreign->id}")->assertNotFound();
        $this->assertModelExists($foreign);
    }
}
