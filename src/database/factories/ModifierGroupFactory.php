<?php

namespace Database\Factories;

use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\Tenant;
use Database\Factories\Concerns\InheritsTenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModifierGroup>
 */
class ModifierGroupFactory extends Factory
{
    use InheritsTenant;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'product_id' => fn (array $a) => Product::factory()->state(['tenant_id' => $a['tenant_id']]),
            'name' => 'Extras',
            'min_select' => 0,
            'max_select' => 3,
            'position' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->inheritTenantFrom(Product::class, 'product_id');
    }

    /**
     * Obligatorio de una sola opción, como "Tamaño".
     */
    public function required(): static
    {
        return $this->state(fn () => ['name' => 'Tamaño', 'min_select' => 1, 'max_select' => 1]);
    }
}
