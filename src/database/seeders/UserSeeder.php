<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Database\Seeder;

/**
 * Usuarios demo por restaurante: admin|staff|courier|cliente@{slug}.test,
 * todos con password "password". Idempotente: busca por email dentro del
 * tenant (el global scope de BelongsToTenant filtra y asigna tenant_id).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $tenancy = app(TenantManager::class);

        $users = [
            'admin' => ['Administrador', UserRole::Admin],
            'staff' => ['Operador', UserRole::Staff],
            'courier' => ['Repartidor', UserRole::Courier],
            'cliente' => ['Cliente Demo', UserRole::Customer],
        ];

        foreach (Tenant::whereIn('slug', array_keys(TenantSeeder::TENANTS))->get() as $tenant) {
            $tenancy->setTenant($tenant);

            foreach ($users as $prefix => [$name, $role]) {
                User::updateOrCreate(
                    ['email' => "{$prefix}@{$tenant->slug}.test"],
                    [
                        'name' => "{$name} {$tenant->name}",
                        'password' => 'password',
                        'role' => $role,
                        'phone' => '0990000000',
                        'is_active' => true,
                        'email_verified_at' => now(),
                    ],
                );
            }
        }

        $tenancy->forget();
    }
}
