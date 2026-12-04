<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Events\Registered;

/**
 * Registro de un cliente en el subdominio del restaurante (RF-AUT-02).
 * El tenant_id lo asigna BelongsToTenant a partir del contexto.
 */
class RegisterCustomer
{
    /**
     * @param  array{name: string, email: string, phone: string, password: string}  $data
     */
    public function handle(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => UserRole::Customer,
        ]);

        event(new Registered($user));

        return $user;
    }
}
