<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\Tenant;
use Database\Factories\Concerns\InheritsTenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItemOption>
 */
class OrderItemOptionFactory extends Factory
{
    use InheritsTenant;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'order_item_id' => fn (array $a) => OrderItem::factory()->state(['tenant_id' => $a['tenant_id']]),
            'modifier_option_id' => null,
            'name' => ucfirst(fake()->word()),
            'price' => '1.00',
        ];
    }

    public function configure(): static
    {
        return $this->inheritTenantFrom(OrderItem::class, 'order_item_id');
    }
}
