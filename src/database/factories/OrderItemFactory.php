<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Tenant;
use Database\Factories\Concerns\InheritsTenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    use InheritsTenant;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'order_id' => fn (array $a) => Order::factory()->state(['tenant_id' => $a['tenant_id']]),
            'product_id' => fn (array $a) => Product::factory()->state([
                'tenant_id' => $this->tenantOf(Order::class, $a['order_id']),
            ]),
            // Snapshot del producto (RN-26).
            'product_name' => fn (array $a) => Product::withoutGlobalScopes()->find($a['product_id'])->name,
            'unit_price' => fn (array $a) => Product::withoutGlobalScopes()->find($a['product_id'])->price,
            'quantity' => fake()->numberBetween(1, 3),
            'line_total' => fn (array $a) => bcmul((string) $a['unit_price'], (string) $a['quantity'], 2),
            'notes' => null,
        ];
    }

    public function configure(): static
    {
        return $this->inheritTenantFrom(Order::class, 'order_id');
    }
}
