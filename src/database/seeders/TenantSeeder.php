<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Restaurantes demo con su horario. Idempotente: busca por slug y por día.
 */
class TenantSeeder extends Seeder
{
    public const TENANTS = [
        'pizzeria' => [
            'name' => 'Pizzería Don Mario',
            'phone' => '0991234567',
            'address' => 'Av. Principal 123',
            'description' => 'Pizzas artesanales al horno de leña.',
        ],
        'sushi' => [
            'name' => 'Sushi Nikko',
            'phone' => '0997654321',
            'address' => 'Calle Japón 45',
            'description' => 'Rolls, nigiris y ramen.',
        ],
    ];

    public function run(): void
    {
        foreach (self::TENANTS as $slug => $data) {
            $tenant = Tenant::updateOrCreate(['slug' => $slug], $data + [
                'currency' => config('delivery.default_currency'),
                'is_active' => true,
            ]);

            // Abierto todos los días de 00:00 a 23:59, para poder probar a cualquier hora.
            foreach (range(0, 6) as $day) {
                $tenant->businessHours()->updateOrCreate(
                    ['day_of_week' => $day],
                    ['opens_at' => '00:00', 'closes_at' => '23:59'],
                );
            }
        }
    }
}
