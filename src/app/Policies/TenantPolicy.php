<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

/**
 * Configuración del restaurante (RF-AUT-06): solo su administrador.
 */
class TenantPolicy
{
    public function view(User $user, Tenant $tenant): bool
    {
        return $user->tenant_id === $tenant->id && $user->role->isPersonnel();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->tenant_id === $tenant->id && $user->isAdmin();
    }
}
