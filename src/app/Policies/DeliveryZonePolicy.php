<?php

namespace App\Policies;

use App\Policies\Concerns\ManagedByTenantAdmin;

/**
 * Zonas de reparto (RF-CFG-04): solo el admin.
 */
class DeliveryZonePolicy
{
    use ManagedByTenantAdmin;
}
