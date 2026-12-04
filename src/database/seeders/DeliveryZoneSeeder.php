<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * 3 zonas de reparto por restaurante. Idempotente: busca por nombre.
 */
class DeliveryZoneSeeder extends Seeder
{
    public const ZONES = [
        'Centro' => ['fee' => '1.50', 'min_order' => '5.00', 'eta_minutes' => 15],
        'Norte' => ['fee' => '2.50', 'min_order' => '8.00', 'eta_minutes' => 25],
        'Sur' => ['fee' => '3.00', 'min_order' => '10.00', 'eta_minutes' => 30],
    ];

    public function run(): void
    {
        foreach (Tenant::whereIn('slug', array_keys(TenantSeeder::TENANTS))->get() as $tenant) {
            foreach (self::ZONES as $name => $data) {
                $tenant->deliveryZones()->updateOrCreate(['name' => $name], $data + ['is_active' => true]);
            }
        }
    }
}
