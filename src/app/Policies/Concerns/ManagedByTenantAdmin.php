<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Regla común del panel (RF-AUT-06): solo el administrador del mismo
 * restaurante gestiona el recurso.
 */
trait ManagedByTenantAdmin
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->isAdmin() && $user->tenant_id === $model->tenant_id;
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }
}
