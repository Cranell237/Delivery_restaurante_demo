<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Datos demo idempotentes: se puede correr db:seed varias veces sin duplicar.
 * No usa WithoutModelEvents: BelongsToTenant asigna tenant_id en "creating".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TenantSeeder::class,
            UserSeeder::class,
        ]);
    }
}
