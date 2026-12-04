<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use App\Policies\Concerns\ManagedByTenantAdmin;

/**
 * Productos y sus modificadores (RF-MEN-02, RF-MEN-05): solo el admin.
 * Marcar como agotado / disponible (RF-MEN-03): admin y staff.
 */
class ProductPolicy
{
    use ManagedByTenantAdmin;

    public function toggleAvailability(User $user, Product $product): bool
    {
        return $user->tenant_id === $product->tenant_id
            && $user->hasRole(UserRole::Admin, UserRole::Staff);
    }
}
