<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Pizzería Don Mario']);

        $this->onTenant($tenant)->get('/login')
            ->assertOk()
            ->assertSee('Pizzería Don Mario');
    }

    public function test_central_login_asks_for_the_restaurant(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(__('Dirección de tu restaurante'));
    }

    public function test_central_login_redirects_to_the_restaurant_subdomain(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'pizzeria']);

        $this->post('/find-restaurant', ['slug' => 'pizzeria'])
            ->assertRedirect($tenant->url('/login'));

        $this->post('/find-restaurant', ['slug' => 'noexiste'])
            ->assertSessionHasErrors('slug');
    }

    public function test_login_is_not_available_on_the_central_domain(): void
    {
        $this->post('/login', ['email' => 'a@b.test', 'password' => 'password'])
            ->assertNotFound();
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->onTenant($user->tenant)->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('home'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->onTenant($user->tenant)->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    /**
     * RN-62: un usuario desactivado no puede iniciar sesión.
     */
    public function test_inactive_users_can_not_authenticate(): void
    {
        $user = User::factory()->staff()->inactive()->create();

        $this->onTenant($user->tenant)->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * RN-62: si lo desactivan con la sesión abierta, se cierra en el siguiente request.
     */
    public function test_inactive_users_are_logged_out_on_next_request(): void
    {
        $user = User::factory()->staff()->inactive()->create();

        $this->actingAs($user)->get('/admin/orders')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    /**
     * RF-AUT-07: redirección según el rol después del login.
     */
    #[DataProvider('roleHomes')]
    public function test_users_are_redirected_to_their_role_home(string $state, string $route): void
    {
        $user = User::factory()->{$state}()->create();

        $this->onTenant($user->tenant)->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route($route));

        $this->get(route($route))->assertOk();
    }

    public static function roleHomes(): array
    {
        return [
            'admin' => ['admin', 'orders.board'],
            'staff' => ['staff', 'orders.board'],
            'courier' => ['courier', 'deliveries.index'],
            'customer' => ['customer', 'home'],
        ];
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
