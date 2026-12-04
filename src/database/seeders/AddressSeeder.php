<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Database\Seeder;

/**
 * Una dirección ("Casa", zona Centro) para el cliente demo de cada restaurante.
 * Idempotente: busca por cliente y etiqueta.
 */
class AddressSeeder extends Seeder
{
    public function run(): void
    {
        $tenancy = app(TenantManager::class);

        foreach (Tenant::whereIn('slug', array_keys(TenantSeeder::TENANTS))->get() as $tenant) {
            $tenancy->setTenant($tenant);

            $customer = User::where('email', "cliente@{$tenant->slug}.test")->first();
            $zone = $tenant->deliveryZones()->where('name', 'Centro')->first();

            if (! $customer || ! $zone) {
                continue;
            }

            $customer->addresses()->updateOrCreate(
                ['label' => 'Casa'],
                [
                    'delivery_zone_id' => $zone->id,
                    'street' => 'Av. 10 de Agosto',
                    'number' => 'N24-15',
                    'reference' => 'Edificio azul, segundo piso',
                ],
            );
        }

        $tenancy->forget();
    }
}
