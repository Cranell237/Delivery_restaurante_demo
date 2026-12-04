<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

/**
 * Registro de un restaurante desde el dominio central (RF-TEN-02, HU-01):
 * crea el tenant con un slug único y su usuario administrador en una
 * sola transacción.
 */
class RegisterRestaurant
{
    /**
     * @param  array{restaurant_name: string, name: string, email: string, password: string}  $data
     */
    public function handle(array $data): Tenant
    {
        [$tenant, $admin] = DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'name' => $data['restaurant_name'],
                'slug' => Tenant::uniqueSlug($data['restaurant_name']),
                'currency' => config('delivery.default_currency'),
            ]);

            // En el dominio central no hay tenant en contexto: tenant_id va explícito.
            $admin = User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::Admin,
            ]);

            return [$tenant, $admin];
        });

        event(new Registered($admin));

        return $tenant;
    }
}
