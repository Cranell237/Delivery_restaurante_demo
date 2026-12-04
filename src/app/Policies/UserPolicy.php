<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Gestión de usuarios del personal (RF-AUT-05, RF-AUT-06): solo el
 * administrador, solo dentro de su restaurante, y nunca dejando al
 * restaurante sin un administrador activo (RN-61).
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->is($model) || $this->sameTenantAdmin($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $this->sameTenantAdmin($user, $model);
    }

    /**
     * Desactivar o quitar el rol de admin: no al último admin activo (RN-61).
     */
    public function deactivate(User $user, User $model): bool
    {
        return $this->sameTenantAdmin($user, $model)
            && ! $this->isLastActiveAdmin($model);
    }

    public function delete(User $user, User $model): bool
    {
        return $this->deactivate($user, $model);
    }

    private function sameTenantAdmin(User $user, User $model): bool
    {
        return $user->isAdmin() && $user->tenant_id === $model->tenant_id;
    }

    private function isLastActiveAdmin(User $model): bool
    {
        if (! $model->isAdmin() || ! $model->is_active) {
            return false;
        }

        return User::withoutGlobalScope('tenant')
            ->where('tenant_id', $model->tenant_id)
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->count() <= 1;
    }
}
