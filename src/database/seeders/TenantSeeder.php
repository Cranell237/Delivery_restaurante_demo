<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Restaurantes demo. Idempotente: busca por slug.
 * (Los horarios de 00:00 a 23:59 se agregan en la Fase 5, con su tabla.)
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
            Tenant::updateOrCreate(['slug' => $slug], $data + [
                'currency' => config('delivery.default_currency'),
                'is_active' => true,
            ]);
        }
    }
}
