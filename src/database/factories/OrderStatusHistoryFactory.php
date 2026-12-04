<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Tenant;
use Database\Factories\Concerns\InheritsTenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderStatusHistory>
 */
class OrderStatusHistoryFactory extends Factory
{
    use InheritsTenant;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'order_id' => fn (array $a) => Order::factory()->state(['tenant_id' => $a['tenant_id']]),
            'user_id' => null,
            'from_status' => null,
            'to_status' => OrderStatus::Pending,
            'note' => null,
        ];
    }

    public function configure(): static
    {
        return $this->inheritTenantFrom(Order::class, 'order_id');
    }
}
