<?php

namespace Tests\Feature\Api;

use App\Models\Address;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * API REST sin estado con Sanctum (caso práctico U3 T4): token, tenant tomado
 * del token, POST /api/pedidos → 201, consulta y cambio de estado.
 */
class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $customer;

    private User $staff;

    private Address $address;

    private Product $pizza;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(12, 0));

        $this->tenant = Tenant::factory()->openAllDay()->create(['slug' => 'pizzeria']);
        $this->inTenant($this->tenant);

        $this->customer = User::factory()->for($this->tenant)->customer()->create(['email' => 'cliente@pizzeria.test']);
        $this->staff = User::factory()->for($this->tenant)->staff()->create();
        $zone = DeliveryZone::factory()->for($this->tenant)->create(['fee' => '1.50', 'min_order' => '0.00']);
        $this->address = Address::factory()->for($this->tenant)->create([
            'user_id' => $this->customer->id, 'delivery_zone_id' => $zone->id,
        ]);
        $this->pizza = Product::factory()
            ->for(Category::factory()->for($this->tenant))
            ->create(['name' => 'Pizza Margarita', 'price' => '8.00', 'stock' => 10]);

        // La API no depende del subdominio: las peticiones van al dominio central.
        $this->onCentral();
        app(TenantManager::class)->forget();
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    private function api(string $method, string $uri, array $data = [], ?User $as = null, array $headers = []): TestResponse
    {
        // Cada petición resuelve el usuario desde cero, como en producción (sin estado).
        $this->app['auth']->forgetGuards();

        return $this->json($method, $uri, $data, $headers + [
            'Authorization' => 'Bearer '.$this->tokenFor($as ?? $this->customer),
        ]);
    }

    private function orderPayload(array $overrides = []): array
    {
        return $overrides + [
            'type' => 'delivery',
            'payment_method' => 'cash',
            'address_id' => $this->address->id,
            'phone' => '0990000000',
            'items' => [['product_id' => $this->pizza->id, 'quantity' => 2]],
        ];
    }

    public function test_api_root_lists_the_endpoints_without_a_token(): void
    {
        $this->get('/api')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('endpoints.0.path', '/api/login')
            ->assertJsonFragment(['method' => 'POST', 'path' => '/api/pedidos']);
    }

    public function test_login_returns_a_bearer_token_for_the_given_restaurant(): void
    {
        $other = Tenant::factory()->create(['slug' => 'sushi']);
        User::factory()->for($other)->customer()->create(['email' => 'cliente@pizzeria.test']);

        $this->postJson('/api/login', [
            'restaurant' => 'pizzeria', 'email' => 'cliente@pizzeria.test', 'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'role', 'restaurant']])
            ->assertJsonPath('user.id', $this->customer->id)
            ->assertJsonPath('user.restaurant.slug', 'pizzeria');
    }

    public function test_login_fails_with_wrong_password_unknown_restaurant_or_inactive_user(): void
    {
        $this->postJson('/api/login', ['restaurant' => 'pizzeria', 'email' => 'cliente@pizzeria.test', 'password' => 'mala'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/login', ['restaurant' => 'no-existe', 'email' => 'cliente@pizzeria.test', 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->customer->update(['is_active' => false]);
        $this->postJson('/api/login', ['restaurant' => 'pizzeria', 'email' => 'cliente@pizzeria.test', 'password' => 'password'])
            ->assertUnprocessable();
    }

    public function test_requests_without_a_valid_token_get_401(): void
    {
        $this->getJson('/api/pedidos')->assertUnauthorized();
        $this->getJson('/api/pedidos', ['Authorization' => 'Bearer 1|falso'])->assertUnauthorized();
    }

    public function test_logout_revokes_the_token(): void
    {
        $token = $this->tokenFor($this->customer);

        $this->postJson('/api/logout', [], ['Authorization' => "Bearer {$token}"])->assertOk();
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/me', ['Authorization' => "Bearer {$token}"])->assertUnauthorized();
    }

    public function test_tenant_comes_from_the_token_and_a_deactivated_user_is_cut_off(): void
    {
        $this->api('GET', '/api/me')->assertOk()->assertJsonPath('data.restaurant.slug', 'pizzeria');

        $token = $this->tokenFor($this->customer);
        $this->customer->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/me', ['Authorization' => "Bearer {$token}"])->assertForbidden();
    }

    public function test_products_lists_only_the_orderable_catalog_of_the_restaurant(): void
    {
        $this->inTenant($this->tenant);
        Product::factory()->for($this->pizza->category)->create(['name' => 'Agotada', 'stock' => 0]);
        $other = Tenant::factory()->create();
        Product::factory()->for(Category::factory()->for($other))->create(['name' => 'De otro local']);
        app(TenantManager::class)->forget();

        $this->api('GET', '/api/productos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Pizza Margarita')
            ->assertJsonPath('data.0.price', '8.00')
            ->assertJsonPath('data.0.stock', 10);
    }

    public function test_customer_places_an_order_and_gets_201_with_server_side_totals(): void
    {
        $response = $this->api('POST', '/api/pedidos', $this->orderPayload([
            'items' => [['product_id' => $this->pizza->id, 'quantity' => 2, 'price' => '0.01']],
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.code', 'PIZ-000001')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.subtotal', '16.00')
            ->assertJsonPath('data.total', '17.50')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.payment.method', 'cash');

        $order = Order::firstOrFail();
        $response->assertHeader('Location', route('api.orders.show', $order));
        $this->assertSame(8, $this->pizza->refresh()->stock);
    }

    public function test_same_idempotency_key_does_not_duplicate_the_order(): void
    {
        $headers = ['Idempotency-Key' => 'pedido-abc-123'];

        $first = $this->api('POST', '/api/pedidos', $this->orderPayload(), headers: $headers)->assertCreated();
        $second = $this->api('POST', '/api/pedidos', $this->orderPayload(), headers: $headers)->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Order::count());
    }

    public function test_order_validation_and_business_errors_are_422(): void
    {
        $this->api('POST', '/api/pedidos', $this->orderPayload(['items' => []]))
            ->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->api('POST', '/api/pedidos', $this->orderPayload([
            'items' => [['product_id' => $this->pizza->id, 'quantity' => 11]],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('order');

        $this->assertSame(0, Order::count());
    }

    public function test_only_customers_can_place_orders(): void
    {
        $this->api('POST', '/api/pedidos', $this->orderPayload(), $this->staff)->assertForbidden();
    }

    public function test_customer_sees_only_own_orders_and_staff_sees_all(): void
    {
        $mine = $this->api('POST', '/api/pedidos', $this->orderPayload())->json('data.id');

        $this->inTenant($this->tenant);
        $othersOrder = Order::factory()->for($this->tenant)->create();
        $foreignOrder = Order::factory()->create();
        app(TenantManager::class)->forget();

        $this->api('GET', '/api/pedidos')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine);
        $this->api('GET', '/api/pedidos', as: $this->staff)->assertOk()->assertJsonCount(2, 'data');

        $this->api('GET', "/api/pedidos/{$mine}")->assertOk()->assertJsonPath('data.id', $mine);
        $this->api('GET', "/api/pedidos/{$othersOrder->id}")->assertForbidden();
        $this->api('GET', "/api/pedidos/{$foreignOrder->id}", as: $this->staff)->assertNotFound();
    }

    public function test_status_changes_follow_the_state_machine_and_roles(): void
    {
        $id = $this->api('POST', '/api/pedidos', $this->orderPayload())->json('data.id');

        $this->api('PUT', "/api/pedidos/{$id}/estado", ['status' => 'accepted', 'prep_minutes' => 20])
            ->assertForbidden();

        $this->api('PUT', "/api/pedidos/{$id}/estado", ['status' => 'delivered'], $this->staff)
            ->assertUnprocessable()
            ->assertJsonPath('message', fn ($message) => str_contains($message, 'no puede pasar'));

        $this->api('PUT', "/api/pedidos/{$id}/estado", ['status' => 'accepted', 'prep_minutes' => 20], $this->staff)
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.prep_minutes', 20);
    }

    public function test_staff_dispatches_assigning_a_courier_who_then_delivers(): void
    {
        $courier = User::factory()->for($this->tenant)->courier()->create();
        $id = $this->api('POST', '/api/pedidos', $this->orderPayload())->json('data.id');

        foreach ([['status' => 'accepted', 'prep_minutes' => 15], ['status' => 'preparing'], ['status' => 'ready']] as $step) {
            $this->api('PUT', "/api/pedidos/{$id}/estado", $step, $this->staff)->assertOk();
        }

        $this->api('PUT', "/api/pedidos/{$id}/estado", ['status' => 'on_the_way', 'courier_id' => 999999], $this->staff)
            ->assertUnprocessable()->assertJsonValidationErrors('courier_id');

        $this->api('PUT', "/api/pedidos/{$id}/estado", ['status' => 'on_the_way', 'courier_id' => $courier->id], $this->staff)
            ->assertOk()
            ->assertJsonPath('data.courier_id', $courier->id);

        $this->api('GET', '/api/pedidos', as: $courier)->assertJsonCount(1, 'data');
        $this->api('PUT', "/api/pedidos/{$id}/estado", ['status' => 'delivered'], $courier)
            ->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.payment.status', 'paid');
    }

    public function test_customer_cancels_own_pending_order_and_stock_comes_back(): void
    {
        $id = $this->api('POST', '/api/pedidos', $this->orderPayload())->json('data.id');

        $this->api('PUT', "/api/pedidos/{$id}/estado", ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(10, $this->pizza->refresh()->stock);
    }
}
