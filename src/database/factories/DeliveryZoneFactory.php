<?php

namespace Database\Factories;

use App\Models\DeliveryZone;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryZone>
 */
class DeliveryZoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => 'Zona '.fake()->unique()->citySuffix().' '.fake()->unique()->numberBetween(1, 9999),
            'fee' => fake()->randomElement(['1.50', '2.00', '2.50', '3.00']),
            'min_order' => '5.00',
            'eta_minutes' => fake()->randomElement([15, 20, 25, 30]),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
