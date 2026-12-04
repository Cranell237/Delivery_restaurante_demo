<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\User;

/**
 * Direcciones del cliente (RF-CLI-04): cada cliente gestiona solo las suyas.
 */
class AddressPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::Customer;
    }

    public function update(User $user, Address $address): bool
    {
        return $address->user_id === $user->id;
    }

    public function delete(User $user, Address $address): bool
    {
        return $address->user_id === $user->id;
    }
}
