<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * RF-AUT-06: Policies y restricción de rutas por rol.
 */
class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_and_couriers_can_not_open_the_orders_board(): void
    {
        $tenant = Tenant::factory()->create();

        $this->actingAs(User::factory()->for($tenant)->customer()->create())
            ->get('/admin/orders')->assertForbidden();

        $this->actingAs(User::factory()->for($tenant)->courier()->create())
            ->get('/admin/orders')->assertForbidden();
    }

    public function test_only_couriers_can_open_my_deliveries(): void
    {
        $tenant = Tenant::factory()->create();

        $this->actingAs(User::factory()->for($tenant)->staff()->create())
            ->get('/deliveries')->assertForbidden();

        $this->actingAs(User::factory()->for($tenant)->courier()->create())
            ->get('/deliveries')->assertOk();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $tenant = Tenant::factory()->create();

        $this->onTenant($tenant)->get('/admin/orders')->assertRedirect(route('login'));
    }

    public function test_dashboard_redirects_to_role_home(): void
    {
        $tenant = Tenant::factory()->create();

        $this->actingAs(User::factory()->for($tenant)->courier()->create())
            ->get('/dashboard')->assertRedirect(route('deliveries.index'));
    }

    public function test_tenant_policy(): void
    {
        $tenant = Tenant::factory()->create();
        $other = Tenant::factory()->create();
        $admin = User::factory()->for($tenant)->admin()->create();
        $staff = User::factory()->for($tenant)->staff()->create();
        $customer = User::factory()->for($tenant)->customer()->create();

        $this->assertTrue($admin->can('update', $tenant));
        $this->assertFalse($admin->can('update', $other));
        $this->assertFalse($staff->can('update', $tenant));
        $this->assertTrue($staff->can('view', $tenant));
        $this->assertFalse($customer->can('view', $tenant));
    }

    public function test_user_policy(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->for($tenant)->admin()->create();
        $staff = User::factory()->for($tenant)->staff()->create();
        $foreignStaff = User::factory()->staff()->create();

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertTrue($admin->can('create', User::class));
        $this->assertTrue($admin->can('update', $staff));
        $this->assertTrue($admin->can('deactivate', $staff));
        $this->assertFalse($admin->can('update', $foreignStaff));
        $this->assertFalse($staff->can('viewAny', User::class));
        $this->assertFalse($staff->can('update', $admin));
    }

    /**
     * RN-61: el último administrador activo no se puede desactivar.
     */
    public function test_last_active_admin_can_not_be_deactivated(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->for($tenant)->admin()->create();

        $this->assertFalse($admin->can('deactivate', $admin));

        $second = User::factory()->for($tenant)->admin()->create();

        $this->assertTrue($admin->can('deactivate', $second));
        $this->assertTrue($second->can('deactivate', $admin));
    }
}
