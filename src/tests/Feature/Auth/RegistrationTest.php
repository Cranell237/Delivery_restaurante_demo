<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Registro de clientes en el subdominio del restaurante (RF-AUT-02, RF-AUT-03).
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Cliente Prueba',
            'email' => 'cliente@correo.test',
            'phone' => '0991234567',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $tenant = Tenant::factory()->create();

        $this->onTenant($tenant)->get('/register')
            ->assertOk()
            ->assertSee(__('Teléfono'));
    }

    public function test_new_customers_can_register(): void
    {
        $tenant = Tenant::factory()->create();

        $response = $this->onTenant($tenant)->post('/register', $this->payload());

        $this->assertAuthenticated();
        $response->assertRedirect(route('home'));

        $user = User::withoutGlobalScopes()->where('email', 'cliente@correo.test')->sole();
        $this->assertSame($tenant->id, $user->tenant_id);
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertSame('0991234567', $user->phone);
    }

    public function test_phone_is_required(): void
    {
        $tenant = Tenant::factory()->create();

        $this->onTenant($tenant)->post('/register', $this->payload(['phone' => '']))
            ->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_email_must_be_unique_within_the_same_restaurant(): void
    {
        $tenant = Tenant::factory()->create();
        User::factory()->for($tenant)->create(['email' => 'cliente@correo.test']);

        $this->onTenant($tenant)->post('/register', $this->payload())
            ->assertSessionHasErrors('email');
    }

    /**
     * RF-AUT-03: el mismo email puede registrarse en otro restaurante.
     */
    public function test_same_email_can_register_in_another_restaurant(): void
    {
        $pizzeria = Tenant::factory()->create();
        $sushi = Tenant::factory()->create();
        User::factory()->for($pizzeria)->create(['email' => 'cliente@correo.test']);

        $this->onTenant($sushi)->post('/register', $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertSame(2, User::withoutGlobalScopes()->where('email', 'cliente@correo.test')->count());
    }
}
