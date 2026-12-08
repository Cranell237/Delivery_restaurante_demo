<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Datos demo idempotentes: se puede correr db:seed varias veces sin duplicar.
 * No usa WithoutModelEvents: BelongsToTenant asigna tenant_id en "creating".
 *
 * OrderSeeder va al final: crea los pedidos demo con PlaceOrder y TransitionOrder.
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
            DemoImagesSeeder::class,
            AddressSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
