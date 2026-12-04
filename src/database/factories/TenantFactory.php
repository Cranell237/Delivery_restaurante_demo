<?php

namespace Database\Factories;

use App\Models\BusinessHour;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->streetAddress(),
            'currency' => config('delivery.default_currency'),
            'is_active' => true,
            // Los mismos valores por defecto de la migración, explícitos para que
            // el modelo recién creado los tenga en memoria (sin volver a leer la BD).
            'is_paused' => false,
            'accepts_delivery' => true,
            'accepts_pickup' => true,
            'accepts_cash' => true,
            'accepts_card' => true,
            'prep_time_minutes' => 20,
            'pickup_min_order' => '0.00',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    /**
     * Abierto todos los días de 00:00 a 23:59 (para poder hacer pedidos en los tests).
     */
    public function openAllDay(): static
    {
        return $this->afterCreating(function (Tenant $tenant) {
            foreach (range(0, 6) as $day) {
                BusinessHour::withoutGlobalScopes()->create([
                    'tenant_id' => $tenant->id,
                    'day_of_week' => $day,
                    'opens_at' => '00:00',
                    'closes_at' => '23:59',
                ]);
            }
        });
    }
}
