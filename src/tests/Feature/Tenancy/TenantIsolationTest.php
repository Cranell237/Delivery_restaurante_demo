<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HU-10 · Aislamiento entre restaurantes (RNF-SEG-01, RF-TEN-05, RF-TEN-06).
 * (El caso "/orders/{id} de otro tenant → 404" se agrega cuando existan los pedidos.)
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $pizzeria;

    private Tenant $sushi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pizzeria = Tenant::factory()->create(['slug' => 'pizzeria']);
        $this->sushi = Tenant::factory()->create(['slug' => 'sushi']);
    }

    public function test_global_scope_only_returns_models_of_the_current_tenant(): void
    {
        User::factory()->for($this->pizzeria)->count(2)->create();
        User::factory()->for($this->sushi)->count(3)->create();

        $tenancy = app(TenantManager::class);

        $tenancy->setTenant($this->pizzeria);
        $this->assertSame(2, User::count());
        $this->assertTrue(User::all()->every(fn (User $u) => $u->tenant_id === $this->pizzeria->id));

        $tenancy->setTenant($this->sushi);
        $this->assertSame(3, User::count());

        $tenancy->forget();
        $this->assertSame(5, User::count());
    }

    public function test_find_by_id_of_another_tenant_returns_null(): void
    {
        $sushiUser = User::factory()->for($this->sushi)->create();

        app(TenantManager::class)->setTenant($this->pizzeria);

        $this->assertNull(User::find($sushiUser->id));
    }

    public function test_tenant_id_is_assigned_automatically_on_create(): void
    {
        app(TenantManager::class)->setTenant($this->sushi);

        $user = User::create([
            'name' => 'Sin tenant explícito',
            'email' => 'auto@sushi.test',
            'password' => 'password',
        ]);

        $this->assertSame($this->sushi->id, $user->tenant_id);
    }

    public function test_credentials_of_another_restaurant_do_not_work(): void
    {
        $sushiUser = User::factory()->for($this->sushi)->create();

        $this->onTenant($this->pizzeria)->post('/login', [
            'email' => $sushiUser->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_same_email_logs_into_the_account_of_each_restaurant(): void
    {
        $pizzeriaUser = User::factory()->for($this->pizzeria)->create(['email' => 'ana@correo.test']);
        $sushiUser = User::factory()->for($this->sushi)->create(['email' => 'ana@correo.test']);

        $this->onTenant($this->sushi)->post('/login', [
            'email' => 'ana@correo.test',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($sushiUser);
        $this->assertNotSame($pizzeriaUser->id, auth()->id());
    }

    /**
     * RF-TEN-06: el personal que entra al subdominio de otro restaurante
     * vuelve al suyo, conservando la ruta.
     */
    public function test_staff_visiting_another_tenant_is_redirected_to_its_own(): void
    {
        $admin = User::factory()->for($this->pizzeria)->admin()->create();

        $this->actingAs($admin)
            ->onTenant($this->sushi)
            ->get('/admin/orders')
            ->assertRedirect('http://pizzeria.localhost/admin/orders');
    }

    /**
     * RF-TEN-06: al cliente se le cierra la sesión.
     */
    public function test_customer_visiting_another_tenant_is_logged_out(): void
    {
        $customer = User::factory()->for($this->pizzeria)->customer()->create();

        $this->actingAs($customer)
            ->onTenant($this->sushi)
            ->get('/profile')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
