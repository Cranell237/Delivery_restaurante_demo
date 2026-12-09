<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Database\Factories\Concerns\InheritsTenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    use InheritsTenant;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'category_id' => fn (array $a) => Category::factory()->state(['tenant_id' => $a['tenant_id']]),
            'name' => ucfirst(fake()->words(2, true)),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 2, 25),
            'image_path' => null,
            'is_available' => true,
            'stock' => null,
            'position' => fake()->numberBetween(0, 20),
        ];
    }

    public function configure(): static
    {
        return $this->inheritTenantFrom(Category::class, 'category_id');
    }

    /**
     * Agotado (RF-MEN-03).
     */
    public function unavailable(): static
    {
        return $this->state(fn () => ['is_available' => false]);
    }

    /**
     * Con control de existencias.
     */
    public function withStock(int $units): static
    {
        return $this->state(fn () => ['stock' => $units]);
    }
}
