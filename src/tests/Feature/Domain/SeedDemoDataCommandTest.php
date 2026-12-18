<?php

namespace Tests\Feature\Domain;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * delivery:demo: lo ejecuta el servicio "migrate" en cada arranque, así que
 * nunca debe tocar una base que ya tiene datos.
 */
class SeedDemoDataCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_an_empty_database_when_enabled(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        config(['delivery.demo_data' => true]);

        $this->artisan('delivery:demo')->assertSuccessful();

        $this->assertTrue(Tenant::where('slug', 'pizzeria')->exists());
    }

    public function test_it_keeps_existing_data(): void
    {
        config(['delivery.demo_data' => true]);
        Tenant::factory()->create(['slug' => 'mi-local']);

        $this->artisan('delivery:demo')->assertSuccessful();

        $this->assertSame(['mi-local'], Tenant::pluck('slug')->all());
    }

    public function test_it_does_nothing_when_disabled(): void
    {
        config(['delivery.demo_data' => false]);

        $this->artisan('delivery:demo')->assertSuccessful();

        $this->assertSame(0, Tenant::count());
    }
}
