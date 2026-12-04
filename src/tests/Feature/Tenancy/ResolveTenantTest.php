<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * RF-TEN-04: resolución del restaurante por subdominio.
 */
class ResolveTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_domain_has_no_tenant(): void
    {
        Tenant::factory()->create(['slug' => 'pizzeria']);

        $this->get('/')->assertOk()->assertSee(__('Registra tu restaurante'));

        $this->assertNull(app(TenantManager::class)->tenant());
    }

    public function test_subdomain_resolves_its_tenant(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Pizzería Don Mario']);

        $this->onTenant($tenant)->get('/')
            ->assertOk()
            ->assertSee('Pizzería Don Mario');

        $this->assertTrue(app(TenantManager::class)->tenant()->is($tenant));
    }

    /**
     * HU-10: un subdominio inexistente devuelve 404.
     */
    public function test_unknown_subdomain_returns_404(): void
    {
        $this->get('http://noexiste.localhost/')->assertNotFound();
    }

    public function test_nested_subdomain_returns_404(): void
    {
        Tenant::factory()->create(['slug' => 'pizzeria']);

        $this->get('http://a.pizzeria.localhost/')->assertNotFound();
    }

    /**
     * Punto débil del proyecto base: 127.0.0.1 no debe leerse como el slug "127".
     */
    public function test_ip_hosts_are_treated_as_central_domain(): void
    {
        $this->get('http://127.0.0.1/')->assertOk()->assertSee(__('Registra tu restaurante'));
    }

    public function test_inactive_tenant_shows_unavailable_page(): void
    {
        $tenant = Tenant::factory()->inactive()->create(['name' => 'Sushi Nikko']);

        $this->onTenant($tenant)->get('/')
            ->assertStatus(503)
            ->assertSee(__('Restaurante no disponible'))
            ->assertSee('Sushi Nikko');
    }

    public function test_tenant_only_routes_are_404_on_central_domain(): void
    {
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_central_only_routes_are_404_on_a_subdomain(): void
    {
        $tenant = Tenant::factory()->create();

        $this->onTenant($tenant)->post('/find-restaurant', ['slug' => 'x'])->assertNotFound();
    }
}
