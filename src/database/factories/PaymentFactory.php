<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Tenant;
use Database\Factories\Concerns\InheritsTenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    use InheritsTenant;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'order_id' => fn (array $a) => Order::factory()->state(['tenant_id' => $a['tenant_id']]),
            'method' => PaymentMethod::Cash,
            'status' => PaymentStatus::Pending,
            'amount' => fn (array $a) => Order::withoutGlobalScopes()->find($a['order_id'])->total,
            'cash_tendered' => null,
            'card_last4' => null,
            'reference' => null,
            'paid_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->inheritTenantFrom(Order::class, 'order_id');
    }

    /**
     * Tarjeta simulada aprobada (RN-31, RN-32).
     */
    public function card(): static
    {
        return $this->state(fn () => [
            'method' => PaymentMethod::Card,
            'status' => PaymentStatus::Paid,
            'card_last4' => '4242',
            'reference' => 'SIM-'.Str::upper(Str::random(10)),
            'paid_at' => now(),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => PaymentStatus::Paid, 'paid_at' => now()]);
    }
}
