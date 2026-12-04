<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Usuarios del personal (RF-AUT-05, RF-AUT-06, RN-61, RN-62) — Stitch 16.
 */
class StaffUsersTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->admin = User::factory()->for($this->tenant)->admin()->create(['name' => 'Ana Admin']);
    }

    public function test_index_lists_personnel_but_not_customers(): void
    {
        User::factory()->for($this->tenant)->courier()->create(['name' => 'Rodrigo Reparto']);
        User::factory()->for($this->tenant)->customer()->create(['name' => 'Carla Cliente']);
        User::factory()->for(Tenant::factory())->staff()->create(['name' => 'Otro Restaurante']);

        $this->actingAs($this->admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('Ana Admin')
            ->assertSee('Rodrigo Reparto')
            ->assertDontSee('Carla Cliente')
            ->assertDontSee('Otro Restaurante');
    }

    public function test_only_admins_manage_users(): void
    {
        $this->actingAs(User::factory()->for($this->tenant)->staff()->create())
            ->get('/admin/users')->assertForbidden();
    }

    public function test_admin_creates_a_courier(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Juan Pérez',
            'email' => 'juan@example.test',
            'role' => 'courier',
            'password' => 'secreto-123',
            'password_confirmation' => 'secreto-123',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::withoutGlobalScopes()->where('email', 'juan@example.test')->firstOrFail();
        $this->assertSame($this->tenant->id, $user->tenant_id);
        $this->assertSame(UserRole::Courier, $user->role);
        $this->assertTrue(Hash::check('secreto-123', $user->password));
    }

    public function test_role_customer_can_not_be_assigned_from_the_panel(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'X', 'email' => 'x@example.test', 'role' => 'customer',
            'password' => 'secreto-123', 'password_confirmation' => 'secreto-123',
        ])->assertSessionHasErrors('role');
    }

    public function test_last_active_admin_can_not_be_demoted_or_deactivated(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", [
            'name' => 'Ana Admin', 'email' => $this->admin->email, 'role' => 'staff',
        ])->assertSessionHasErrors('role');

        $this->actingAs($this->admin)->patch("/admin/users/{$this->admin->id}/status")->assertForbidden();
        $this->assertTrue($this->admin->refresh()->is_active);
    }

    public function test_deactivating_and_reactivating_a_user(): void
    {
        $staff = User::factory()->for($this->tenant)->staff()->create();

        $this->actingAs($this->admin)->patch("/admin/users/{$staff->id}/status")->assertRedirect();
        $this->assertFalse($staff->refresh()->is_active);

        $this->actingAs($this->admin)->patch("/admin/users/{$staff->id}/status");
        $this->assertTrue($staff->refresh()->is_active);
    }

    public function test_password_is_optional_when_editing(): void
    {
        $staff = User::factory()->for($this->tenant)->staff()->create();
        $hash = $staff->password;

        $this->actingAs($this->admin)->put("/admin/users/{$staff->id}", [
            'name' => 'Nuevo Nombre', 'email' => $staff->email, 'role' => 'admin',
        ])->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertSame('Nuevo Nombre', $staff->name);
        $this->assertSame(UserRole::Admin, $staff->role);
        $this->assertSame($hash, $staff->password);
    }

    public function test_user_of_another_restaurant_is_not_found(): void
    {
        $foreign = User::factory()->for(Tenant::factory())->staff()->create();

        $this->actingAs($this->admin)->get("/admin/users/{$foreign->id}/edit")->assertNotFound();
    }
}
