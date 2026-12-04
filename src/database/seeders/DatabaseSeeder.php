<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Datos demo idempotentes: se puede correr db:seed varias veces sin duplicar.
 * No usa WithoutModelEvents: BelongsToTenant asigna tenant_id en "creating".
 *
 * OrderSeeder se agrega en la Fase 7/8: los pedidos demo deben crearse con
 * las acciones PlaceOrder y TransitionOrder para respetar las reglas.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TenantSeeder::class,
            UserSeeder::class,
            DeliveryZoneSeeder::class,
            MenuSeeder::class,
            AddressSeeder::class,
        ]);
    }
}
