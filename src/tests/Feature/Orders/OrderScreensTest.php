<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Livewire\Courier\MyDeliveries;
use App\Livewire\Staff\OrderBoard;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tablero (RF-PED-01…08), historial (RF-PED-09) y "Mis entregas" (RF-REP-02…06).
 */
class OrderScreensTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $staff;

    private User $courier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->openAllDay()->create();
        $this->staff = User::factory()->for($this->tenant)->staff()->create();
        $this->courier = User::factory()->for($this->tenant)->courier()->create();
    }

    private function order(OrderStatus $status = OrderStatus::Pending, array $attributes = []): Order
    {
        $order = Order::factory()->for($this->tenant)->withStatus($status)->create($attributes);
        Payment::factory()->for($this->tenant)->for($order)->create(['amount' => $order->total]);

        return $order;
    }

    public function test_board_is_only_for_admin_and_staff(): void
    {
        $this->actingAs($this->staff)->get('/admin/orders')->assertOk()->assertSee(__('Pendiente'));
        $this->actingAs($this->courier)->get('/admin/orders')->assertForbidden();

        $customer = User::factory()->for($this->tenant)->customer()->create();
        $this->actingAs($customer)->get('/admin/orders/history')->assertForbidden();
    }

    public function test_board_lists_active_orders_but_not_finished_ones(): void
    {
        $active = $this->order();
        $finished = $this->order(OrderStatus::Delivered);
        $this->inTenant($this->tenant);

        Livewire::actingAs($this->staff)->test(OrderBoard::class)
            ->assertSee($active->code)
            ->assertDontSee($finished->code)
            ->assertSee(__('Aceptar'));
    }

    public function test_hu10_board_does_not_open_orders_of_another_restaurant(): void
    {
        $foreign = Order::factory()->for(Tenant::factory())->create(['code' => 'OTR-000123']);
        $this->inTenant($this->tenant);

        Livewire::actingAs($this->staff)->test(OrderBoard::class, ['selected' => $foreign->id])
            ->assertDontSee('OTR-000123')
            ->call('advance', $foreign->id, 'preparing')
            ->assertStatus(404);
    }

    public function test_hu05_accept_from_the_board_with_minutes(): void
    {
        $order = $this->order();
        $this->inTenant($this->tenant);

        Livewire::actingAs($this->staff)->test(OrderBoard::class)
            ->call('ask', $order->id, 'accept')
            ->set('prepMinutes', 25)
            ->call('confirmDialog')
            ->assertSet('dialog', null);

        $this->assertSame(OrderStatus::Accepted, $order->fresh()->status);
        $this->assertSame(25, $order->fresh()->prep_minutes);
    }

    public function test_hu05_reject_from_the_board_requires_reason(): void
    {
        $order = $this->order();
        $this->inTenant($this->tenant);

        $board = Livewire::actingAs($this->staff)->test(OrderBoard::class)
            ->call('ask', $order->id, 'reject')
            ->call('confirmDialog')
            ->assertHasErrors('reason');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        $board->set('reason', 'Cocina saturada')->call('confirmDialog')->assertHasNoErrors();
        $this->assertSame(OrderStatus::Rejected, $order->fresh()->status);
    }

    public function test_board_advances_assigns_courier_and_shows_errors(): void
    {
        $order = $this->order(OrderStatus::Ready);
        $this->inTenant($this->tenant);

        $board = Livewire::actingAs($this->staff)->test(OrderBoard::class)
            ->call('advance', $order->id, 'on_the_way')
            ->assertSet('error', __('Asigna un repartidor antes de despachar el pedido.'));

        $board->call('open', $order->id)
            ->set('courierId', $this->courier->id)
            ->call('assignCourier')
            ->assertSet('error', null)
            ->call('advance', $order->id, 'on_the_way');

        $order->refresh();
        $this->assertSame($this->courier->id, $order->courier_id);
        $this->assertSame(OrderStatus::OnTheWay, $order->status);
    }

    public function test_staff_does_not_see_cancel_on_accepted_orders(): void
    {
        $order = $this->order(OrderStatus::Accepted);
        $this->inTenant($this->tenant);

        Livewire::actingAs($this->staff)->test(OrderBoard::class)
            ->call('open', $order->id)
            ->assertSee(__('Iniciar preparación'))
            ->assertDontSee(__('Cancelar pedido'));
    }

    public function test_history_filters_by_status_and_code(): void
    {
        $delivered = $this->order(OrderStatus::Delivered, ['code' => 'TST-000777']);
        $pending = $this->order(OrderStatus::Pending, ['code' => 'TST-000888']);

        $this->actingAs($this->staff)->get('/admin/orders/history?status=delivered')
            ->assertOk()->assertSee($delivered->code)->assertDontSee($pending->code);

        $this->actingAs($this->staff)->get('/admin/orders/history?code=888')
            ->assertSee($pending->code)->assertDontSee($delivered->code);

        $this->actingAs($this->staff)->get('/admin/orders/history?status=nope')
            ->assertSessionHasErrors('status');
    }

    public function test_courier_only_sees_own_orders(): void
    {
        $mine = $this->order(OrderStatus::Ready, ['courier_id' => $this->courier->id]);
        $other = User::factory()->for($this->tenant)->courier()->create();
        $theirs = $this->order(OrderStatus::Ready, ['courier_id' => $other->id]);

        $this->actingAs($this->courier)->get('/deliveries')
            ->assertOk()->assertSee($mine->code)->assertDontSee($theirs->code)
            ->assertSee(__('Salir a entregar'));
        $this->actingAs($this->staff)->get('/deliveries')->assertForbidden();
    }

    public function test_courier_can_not_touch_another_couriers_order(): void
    {
        $other = User::factory()->for($this->tenant)->courier()->create();
        $theirs = $this->order(OrderStatus::Ready, ['courier_id' => $other->id]);
        $this->inTenant($this->tenant);

        Livewire::actingAs($this->courier)->test(MyDeliveries::class)
            ->call('dispatchOrder', $theirs->id)
            ->assertStatus(404);

        $this->assertSame(OrderStatus::Ready, $theirs->fresh()->status);
    }

    public function test_hu06_courier_delivers_and_reports_failure_with_reason(): void
    {
        $first = $this->order(OrderStatus::Ready, ['courier_id' => $this->courier->id]);
        $second = $this->order(OrderStatus::OnTheWay, ['courier_id' => $this->courier->id]);
        $this->inTenant($this->tenant);

        $component = Livewire::actingAs($this->courier)->test(MyDeliveries::class)
            ->call('dispatchOrder', $first->id)
            ->call('deliver', $first->id);
        $this->assertSame(OrderStatus::Delivered, $first->fresh()->status);

        $component->call('askFail', $second->id)
            ->call('confirmFail')->assertHasErrors('reason')
            ->set('reason', 'Nadie en el domicilio')->call('confirmFail')
            ->assertSet('failing', null)
            ->set('tab', 'done')
            ->assertSee($first->code)->assertSee($second->code);

        $this->assertSame(OrderStatus::Failed, $second->fresh()->status);
        $this->assertSame('Nadie en el domicilio', $second->fresh()->cancel_reason);
    }
}
