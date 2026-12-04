<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\DeliveryZone;
use App\Models\Tenant;
use App\Models\User;
use Database\Factories\Concerns\InheritsTenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    use InheritsTenant;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'user_id' => fn (array $a) => User::factory()->customer()->state(['tenant_id' => $a['tenant_id']]),
            // La zona se crea en el mismo restaurante que el cliente.
            'delivery_zone_id' => fn (array $a) => DeliveryZone::factory()->state([
                'tenant_id' => $this->tenantOf(User::class, $a['user_id']),
            ]),
            'label' => fake()->randomElement(['Casa', 'Trabajo']),
            'street' => fake()->streetName(),
            'number' => fake()->buildingNumber(),
            'reference' => fake()->optional()->sentence(3),
        ];
    }

    public function configure(): static
    {
        return $this->inheritTenantFrom(User::class, 'user_id');
    }
}
