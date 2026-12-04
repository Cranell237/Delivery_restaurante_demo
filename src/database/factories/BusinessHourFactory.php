<?php

namespace Database\Factories;

use App\Models\BusinessHour;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessHour>
 */
class BusinessHourFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'day_of_week' => fake()->numberBetween(0, 6),
            'opens_at' => '09:00',
            'closes_at' => '22:00',
        ];
    }

    /**
     * Abierto todo el día (para poder probar a cualquier hora).
     */
    public function allDay(): static
    {
        return $this->state(fn () => ['opens_at' => '00:00', 'closes_at' => '23:59']);
    }
}
