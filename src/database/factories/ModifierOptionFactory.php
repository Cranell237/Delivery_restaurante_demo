<?php

namespace Database\Factories;

use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Tenant;
use Database\Factories\Concerns\InheritsTenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModifierOption>
 */
class ModifierOptionFactory extends Factory
{
    use InheritsTenant;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'modifier_group_id' => fn (array $a) => ModifierGroup::factory()->state(['tenant_id' => $a['tenant_id']]),
            'name' => ucfirst(fake()->word()),
            'price' => fake()->randomElement(['0.00', '0.50', '1.00', '1.50']),
            'is_available' => true,
        ];
    }

    public function configure(): static
    {
        return $this->inheritTenantFrom(ModifierGroup::class, 'modifier_group_id');
    }
}
