<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HU-01 · Registrar mi restaurante (RF-TEN-02, RF-TEN-03).
 */
class RestaurantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'restaurant_name' => 'Pizzería Don Mario',
            'name' => 'Mario Rossi',
            'email' => 'mario@donmario.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];
    }

    public function test_landing_shows_the_restaurant_registration_form(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(__('Registra tu restaurante'))
            ->assertSee('name="restaurant_name"', false);
    }

    public function test_central_register_screen_is_the_restaurant_registration(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('name="restaurant_name"', false);
    }

    public function test_a_restaurant_and_its_admin_are_created(): void
    {
        $response = $this->post('/register', $this->payload());

        $tenant = Tenant::where('slug', 'pizzeria-don-mario')->sole();
        $response->assertRedirect($tenant->url('/login?registered=1'));
        $this->assertStringStartsWith('http://pizzeria-don-mario.localhost', $tenant->url());

        $admin = User::withoutGlobalScopes()->where('email', 'mario@donmario.test')->sole();
        $this->assertSame($tenant->id, $admin->tenant_id);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame('Pizzería Don Mario', $tenant->name);
        $this->assertSame(config('delivery.default_currency'), $tenant->currency);

        // No inicia sesión en el dominio central: lo hace en su subdominio.
        $this->assertGuest();
    }

    public function test_the_admin_can_log_in_on_the_new_subdomain(): void
    {
        $this->post('/register', $this->payload());
        $tenant = Tenant::where('slug', 'pizzeria-don-mario')->sole();

        $this->onTenant($tenant)->post('/login', [
            'email' => 'mario@donmario.test',
            'password' => 'password',
        ])->assertRedirect(route('orders.board'));
    }

    public function test_duplicated_names_get_a_numeric_suffix(): void
    {
        $this->post('/register', $this->payload());
        $this->post('/register', $this->payload(['email' => 'otro@donmario.test']));
        $this->post('/register', $this->payload(['email' => 'tercero@donmario.test']));

        $this->assertEqualsCanonicalizing(
            ['pizzeria-don-mario', 'pizzeria-don-mario-1', 'pizzeria-don-mario-2'],
            Tenant::pluck('slug')->all(),
        );
    }

    public function test_reserved_subdomains_are_not_assigned(): void
    {
        $this->post('/register', $this->payload(['restaurant_name' => 'WWW']));

        $this->assertSame('www-restaurante', Tenant::sole()->slug);
    }

    public function test_validation_errors_return_to_the_register_page(): void
    {
        $this->from('/')->post('/register', $this->payload(['restaurant_name' => '']))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('restaurant_name');

        $this->assertSame(0, Tenant::count());
    }

    /**
     * HU-01: en un subdominio, /register es el registro de clientes.
     */
    public function test_tenant_register_screen_is_the_customer_registration(): void
    {
        $tenant = Tenant::factory()->create();

        $this->onTenant($tenant)->get('/register')
            ->assertOk()
            ->assertDontSee('name="restaurant_name"', false)
            ->assertSee('name="phone"', false);
    }
}
