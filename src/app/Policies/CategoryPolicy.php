<?php

namespace App\Policies;

use App\Policies\Concerns\ManagedByTenantAdmin;

/**
 * Categorías del menú (RF-MEN-01): solo el admin.
 */
class CategoryPolicy
{
    use ManagedByTenantAdmin;
}
