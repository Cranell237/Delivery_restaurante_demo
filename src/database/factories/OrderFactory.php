<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Database\Factories\Concerns\InheritsTenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pedido "ya calculado" para tests y datos de prueba. Los pedidos reales
 * se crean con la acción PlaceOrder (Fase 7), que aplica las reglas RN-01…RN-09.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    use InheritsTenant;

    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 8, 60);
        $fee = 2.50;

        return [
            'tenant_id' => Tenant::factory(),
            'code' => 'TST-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), config('delivery.orders.code_padding'), '0', STR_PAD_LEFT),
            'customer_id' => fn (array $a) => User::factory()->customer()->state(['tenant_id' => $a['tenant_id']]),
            'courier_id' => null,
            'type' => OrderType::Delivery,
            'status' => OrderStatus::Pending,
            'delivery_zone_id' => fn (array $a) => DeliveryZone::factory()->state([
                'tenant_id' => $this->tenantOf(User::class, $a['customer_id']),
                'fee' => $fee,
            ]),
            'delivery_address' => fake()->streetAddress(),
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->numerify('09########'),
            'notes' => null,
            'subtotal' => $subtotal,
            'delivery_fee' => $fee,
            'discount' => 0,
            'total' => round($subtotal + $fee, 2),
            'prep_minutes' => config('delivery.orders.default_prep_minutes'),
        ];
    }

    public function configure(): static
    {
        return $this->inheritTenantFrom(User::class, 'customer_id');
    }

    public function pickup(): static
    {
        return $this->state(fn (array $a) => [
            'type' => OrderType::Pickup,
            'delivery_zone_id' => null,
            'delivery_address' => null,
            'delivery_fee' => 0,
            'total' => $a['subtotal'],
        ]);
    }

    /**
     * Pedido en un estado dado, con sus marcas de tiempo coherentes (RN-13).
     */
    public function withStatus(OrderStatus $status): static
    {
        return $this->state(function () use ($status) {
            $attributes = ['status' => $status];

            $reached = match ($status) {
                OrderStatus::Accepted, OrderStatus::Preparing => [OrderStatus::Accepted],
                OrderStatus::Ready => [OrderStatus::Accepted, OrderStatus::Ready],
                OrderStatus::OnTheWay => [OrderStatus::Accepted, OrderStatus::Ready, OrderStatus::OnTheWay],
                OrderStatus::Delivered => [OrderStatus::Accepted, OrderStatus::Ready, OrderStatus::Delivered],
                OrderStatus::Rejected, OrderStatus::Cancelled, OrderStatus::Failed => [$status],
                OrderStatus::Pending => [],
            };

            foreach ($reached as $step) {
                $attributes[$step->timestampColumn()] = now();
            }

            if ($status->requiresReason()) {
                $attributes['cancel_reason'] = fake()->sentence(4);
            }

            return $attributes;
        });
    }
}
