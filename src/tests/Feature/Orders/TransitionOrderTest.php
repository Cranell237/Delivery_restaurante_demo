<?php

namespace Tests\Feature\Orders;

use App\Actions\AssignCourier;
use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Máquina de estados del pedido (RN-10…RN-16, RN-30, RN-33, RN-40, RN-41)
 * y permisos por rol (HU-05, HU-06, RF-REP-01, RF-REP-06).
 */
class TransitionOrderTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $staff;

    private User $admin;

    private User $courier;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->openAllDay()->create();
        $this->inTenant($this->tenant);
        $this->staff = User::factory()->for($this->tenant)->staff()->create();
        $this->admin = User::factory()->for($this->tenant)->admin()->create();
        $this->courier = User::factory()->for($this->tenant)->courier()->create();
        $this->customer = User::factory()->for($this->tenant)->customer()->create();
    }

    private function order(OrderStatus $status = OrderStatus::Pending, array $attributes = []): Order
    {
        $zone = DeliveryZone::factory()->for($this->tenant)->create(['eta_minutes' => 15]);

        $order = Order::factory()->for($this->tenant)->withStatus($status)->create($attributes + [
            'customer_id' => $this->customer->id,
            'delivery_zone_id' => $zone->id,
            'total' => '17.50',
        ]);
        Payment::factory()->for($this->tenant)->for($order)->create(['amount' => '17.50']);

        return $order->fresh();
    }

    private function transition(Order $order, OrderStatus $to, ?User $by, ?string $reason = null, ?int $prep = null): Order
    {
        return app(TransitionOrder::class)->handle($order, $to, $by, $reason, $prep);
    }

    public function test_hu05_accept_with_25_minutes_sets_estimate_and_history(): void
    {
        $this->freezeTime();
        $order = $this->order();

        $order = $this->transition($order, OrderStatus::Accepted, $this->staff, prep: 25);

        $this->assertSame(OrderStatus::Accepted, $order->status);
        $this->assertSame(25, $order->prep_minutes);
        $this->assertSame(now()->addMinutes(25 + 15)->toDateTimeString(), $order->estimated_at->toDateTimeString());   // RN-40
        $this->assertSame(now()->toDateTimeString(), $order->accepted_at->toDateTimeString());
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id, 'user_id' => $this->staff->id,
            'from_status' => 'pending', 'to_status' => 'accepted',
        ]);
    }

    public function test_prep_minutes_must_be_within_range(): void
    {
        $this->expectException(InvalidOrderTransition::class);

        $this->transition($this->order(), OrderStatus::Accepted, $this->staff, prep: 200);
    }

    public function test_hu05_reject_without_reason_fails_and_with_reason_works(): void
    {
        $order = $this->order();

        try {
            $this->transition($order, OrderStatus::Rejected, $this->staff, '  ');
            $this->fail('Debía exigir motivo');
        } catch (InvalidOrderTransition) {
            $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        }

        $order = $this->transition($order, OrderStatus::Rejected, $this->staff, 'Cocina saturada');
        $this->assertSame('Cocina saturada', $order->cancel_reason);
        $this->assertNotNull($order->cancelled_at);
    }

    public function test_hu05_delivered_order_can_not_go_back(): void
    {
        $order = $this->order(OrderStatus::Delivered);

        $this->expectException(InvalidOrderTransition::class);
        $this->transition($order, OrderStatus::Preparing, $this->admin);
    }

    public function test_hu05_second_operator_fails_after_the_first_accepts(): void
    {
        $order = $this->order();
        $staleCopy = Order::find($order->id);   // el segundo operador cargó el pedido antes

        $this->transition($order, OrderStatus::Accepted, $this->staff);

        // TransitionOrder vuelve a leer la fila bloqueada: ya no está pendiente.
        try {
            $this->transition($staleCopy, OrderStatus::Accepted, $this->admin);
            $this->fail('Se aceptó dos veces');
        } catch (InvalidOrderTransition) {
            $this->assertSame(1, $order->statusHistory()->where('to_status', 'accepted')->count());
        }
    }

    public function test_full_delivery_flow_marks_cash_as_paid(): void
    {
        $order = $this->order();
        $this->transition($order, OrderStatus::Accepted, $this->staff);
        $this->transition($order, OrderStatus::Preparing, $this->staff);
        $this->transition($order, OrderStatus::Ready, $this->staff);

        // Sin repartidor no puede salir.
        try {
            $this->transition($order, OrderStatus::OnTheWay, $this->staff);
            $this->fail('Salió sin repartidor');
        } catch (InvalidOrderTransition) {
        }

        app(AssignCourier::class)->handle($order, $this->courier, $this->staff);
        $this->transition($order, OrderStatus::OnTheWay, $this->courier);
        $order = $this->transition($order, OrderStatus::Delivered, $this->courier);

        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->dispatched_at);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame(PaymentStatus::Paid, $order->payment->status);   // RN-30
        $this->assertSame(6, $order->statusHistory()->count() + 1);         // 5 transiciones + la creación (factory sin historial)
    }

    public function test_pickup_goes_from_ready_to_delivered_and_never_on_the_way(): void
    {
        $order = $this->order(OrderStatus::Ready, ['type' => 'pickup', 'delivery_zone_id' => null]);

        $this->assertFalse($order->status->canTransitionTo(OrderStatus::OnTheWay, $order->type));
        $order = $this->transition($order, OrderStatus::Delivered, $this->staff);
        $this->assertSame(OrderStatus::Delivered, $order->status);
    }

    public function test_courier_can_not_act_on_orders_of_another_courier(): void
    {
        $other = User::factory()->for($this->tenant)->courier()->create();
        $order = $this->order(OrderStatus::OnTheWay, ['courier_id' => $other->id]);

        $this->expectException(AuthorizationException::class);
        $this->transition($order, OrderStatus::Delivered, $this->courier);
    }

    public function test_hu06_failed_delivery_needs_reason(): void
    {
        $order = $this->order(OrderStatus::OnTheWay, ['courier_id' => $this->courier->id]);

        $order = $this->transition($order, OrderStatus::Failed, $this->courier, 'Nadie en el domicilio');

        $this->assertSame(OrderStatus::Failed, $order->status);
        $this->assertSame('Nadie en el domicilio', $order->cancel_reason);
    }

    public function test_staff_can_not_cancel_accepted_orders_but_admin_can(): void
    {
        $order = $this->order(OrderStatus::Accepted);

        try {
            $this->transition($order, OrderStatus::Cancelled, $this->staff, 'x');
            $this->fail('El staff canceló');
        } catch (AuthorizationException) {
        }

        $order = $this->transition($order, OrderStatus::Cancelled, $this->admin, 'Sin ingredientes');
        $this->assertSame(OrderStatus::Cancelled, $order->status);
    }

    public function test_customer_cancels_own_pending_order_without_reason(): void
    {
        $order = $this->transition($this->order(), OrderStatus::Cancelled, $this->customer);

        $this->assertSame(OrderStatus::Cancelled, $order->status);
    }

    public function test_customer_can_not_accept_orders(): void
    {
        $this->expectException(AuthorizationException::class);

        $this->transition($this->order(), OrderStatus::Accepted, $this->customer);
    }

    public function test_rejected_card_order_is_refunded(): void
    {
        $order = $this->order();
        $order->payment->update(['method' => 'card', 'status' => PaymentStatus::Paid, 'card_last4' => '4242']);

        $order = $this->transition($order, OrderStatus::Rejected, $this->staff, 'Fuera de zona');

        $this->assertSame(PaymentStatus::Refunded, $order->payment->fresh()->status);   // RN-33
    }

    public function test_system_can_reject_without_user(): void
    {
        $order = $this->transition($this->order(), OrderStatus::Rejected, null, 'No aceptado a tiempo');

        $this->assertSame(OrderStatus::Rejected, $order->status);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'user_id' => null, 'to_status' => 'rejected']);
    }

    public function test_assign_courier_rules(): void
    {
        $order = $this->order(OrderStatus::Ready);
        $inactive = User::factory()->for($this->tenant)->courier()->inactive()->create();
        $foreign = User::factory()->for(Tenant::factory())->courier()->create();

        foreach ([$inactive, $foreign, $this->staff] as $wrong) {
            try {
                app(AssignCourier::class)->handle($order, $wrong, $this->staff);
                $this->fail('Asignó a un usuario no válido');
            } catch (InvalidOrderTransition) {
            }
        }

        // Pedido de retiro: no lleva repartidor.
        $pickup = $this->order(OrderStatus::Ready, ['type' => 'pickup', 'delivery_zone_id' => null]);
        $this->expectException(InvalidOrderTransition::class);
        app(AssignCourier::class)->handle($pickup, $this->courier, $this->staff);
    }

    public function test_courier_can_not_assign(): void
    {
        $this->expectException(AuthorizationException::class);

        app(AssignCourier::class)->handle($this->order(OrderStatus::Ready), $this->courier, $this->courier);
    }
}
