<?php

namespace Tests\Feature\Customer;

use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Storefront\OrderTracking;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Área del cliente: seguimiento, "Mis pedidos" y cancelación (RF-CLI-01…03, HU-07).
 */
class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $customer;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->openAllDay()->create();
        $this->customer = User::factory()->for($this->tenant)->customer()->create();
        $this->staff = User::factory()->for($this->tenant)->staff()->create();
    }

    private function order(array $attributes = []): Order
    {
        $order = Order::factory()->for($this->tenant)->create($attributes + ['customer_id' => $this->customer->id]);
        Payment::factory()->for($this->tenant)->for($order)->create(['amount' => $order->total]);
        OrderStatusHistory::create(['tenant_id' => $this->tenant->id, 'order_id' => $order->id, 'to_status' => OrderStatus::Pending]);

        return $order;
    }

    public function test_hu07_timeline_shows_reached_states_estimate_and_polls(): void
    {
        $order = $this->order();
        $this->inTenant($this->tenant);
        app(TransitionOrder::class)->handle($order, OrderStatus::Accepted, $this->staff, prepMinutes: 25);
        app(TransitionOrder::class)->handle($order, OrderStatus::Preparing, $this->staff);

        $this->actingAs($this->customer)->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee('wire:poll.'.config('delivery.polling.tracking_seconds').'s', false)
            ->assertSee(__('Llega aprox. a las :time', ['time' => $order->fresh()->estimated_at->format('H:i')]))
            ->assertSee(__('Solo puedes cancelar mientras está pendiente'));
    }

    public function test_hu07_customer_cancels_pending_order(): void
    {
        $order = $this->order();
        $this->inTenant($this->tenant);

        Livewire::actingAs($this->customer)->test(OrderTracking::class, ['order' => $order])
            ->assertSee(__('Cancelar pedido'))
            ->set('confirmingCancel', true)
            ->call('cancel')
            ->assertSet('error', null)
            ->assertSee(__('El pedido fue cancelado.'));

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_hu07_accepted_order_can_not_be_cancelled_by_the_customer(): void
    {
        $order = $this->order();
        $this->inTenant($this->tenant);
        $component = Livewire::actingAs($this->customer)->test(OrderTracking::class, ['order' => $order]);

        // El restaurante lo acepta mientras el cliente tiene la página abierta.
        app(TransitionOrder::class)->handle($order, OrderStatus::Accepted, $this->staff);

        $component->call('cancel')
            ->assertSet('error', __('Tu pedido ya no se puede cancelar: el restaurante ya lo aceptó.'));
        $this->assertSame(OrderStatus::Accepted, $order->fresh()->status);
    }

    public function test_cancelling_a_card_order_refunds_it(): void
    {
        $order = $this->order();
        $order->payment->update(['method' => 'card', 'status' => PaymentStatus::Paid, 'card_last4' => '4242']);
        $this->inTenant($this->tenant);

        Livewire::actingAs($this->customer)->test(OrderTracking::class, ['order' => $order])->call('cancel');

        $this->assertSame(PaymentStatus::Refunded, $order->payment->fresh()->status);   // RN-33
    }

    public function test_hu07_other_customer_can_not_see_the_order(): void
    {
        $order = $this->order();
        $other = User::factory()->for($this->tenant)->customer()->create();

        $this->actingAs($other)->get("/orders/{$order->id}")->assertForbidden();
    }

    public function test_rejected_order_shows_the_reason(): void
    {
        $order = $this->order();
        $this->inTenant($this->tenant);
        app(TransitionOrder::class)->handle($order, OrderStatus::Rejected, $this->staff, 'Fuera de zona');

        $this->actingAs($this->customer)->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Fuera de zona')
            ->assertDontSee('wire:poll', false)
            ->assertDontSee(__('Cancelar pedido'));
    }

    public function test_my_orders_lists_only_own_orders_with_active_first(): void
    {
        $old = $this->order(['code' => 'TST-000001', 'created_at' => now()->subDay()]);
        $this->inTenant($this->tenant);
        app(TransitionOrder::class)->handle($old, OrderStatus::Cancelled, $this->customer);
        $active = $this->order(['code' => 'TST-000002', 'created_at' => now()->subDays(2)]);
        $foreign = Order::factory()->for($this->tenant)->create(['code' => 'TST-000003']);

        $this->actingAs($this->customer)->get('/orders')
            ->assertOk()
            ->assertSeeInOrder([$active->code, $old->code])
            ->assertSee(__('Seguir pedido'))
            ->assertDontSee($foreign->code);

        $this->actingAs($this->staff)->get('/orders')->assertForbidden();
    }
}
