<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Tenant;
use App\Models\User;
use App\Reports\DashboardMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dashboard (RF-DSH-01…04, HU-09).
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
        $this->tenant = Tenant::factory()->create();
        $this->admin = User::factory()->for($this->tenant)->admin()->create();
    }

    private function order(OrderStatus $status, string $total, array $attributes = []): Order
    {
        return Order::factory()->for($this->tenant)->withStatus($status)->create($attributes + ['total' => $total]);
    }

    private function metrics(string $range = 'today'): DashboardMetrics
    {
        $this->inTenant($this->tenant);

        return new DashboardMetrics($range);
    }

    public function test_hu09_five_delivered_for_100_and_one_cancelled(): void
    {
        foreach (['10.00', '15.00', '20.00', '25.00', '30.00'] as $total) {
            $this->order(OrderStatus::Delivered, $total);
        }
        $this->order(OrderStatus::Cancelled, '40.00');

        $summary = $this->metrics()->summary();

        $this->assertSame(6, $summary['orders']);
        $this->assertSame('100.00', $summary['sales']);
        $this->assertSame('20.00', $summary['average']);

        // También en pantalla: "Pedidos: 6 · Ventas: $100.00 · Ticket promedio: $20.00".
        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['data-metric="orders">6', 'data-metric="sales">$ 100.00', 'data-metric="average">$ 20.00'], false);
    }

    public function test_rejected_and_failed_do_not_count_as_sales_and_other_tenants_are_ignored(): void
    {
        $this->order(OrderStatus::Delivered, '10.00');
        $this->order(OrderStatus::Rejected, '50.00');
        $this->order(OrderStatus::Failed, '50.00');
        Order::factory()->for(Tenant::factory())->withStatus(OrderStatus::Delivered)->create(['total' => '999.00']);

        $summary = $this->metrics()->summary();

        $this->assertSame(3, $summary['orders']);
        $this->assertSame('10.00', $summary['sales']);
    }

    public function test_range_filters_by_creation_date(): void
    {
        $this->order(OrderStatus::Delivered, '10.00');
        $this->order(OrderStatus::Delivered, '20.00', ['created_at' => now()->subDays(3)]);
        $this->order(OrderStatus::Delivered, '40.00', ['created_at' => now()->subDays(20)]);

        $this->assertSame('10.00', $this->metrics('today')->summary()['sales']);
        $this->assertSame('30.00', $this->metrics('7d')->summary()['sales']);
        $this->assertSame('70.00', $this->metrics('30d')->summary()['sales']);
    }

    public function test_pending_counter_and_orders_by_status(): void
    {
        $this->order(OrderStatus::Pending, '10.00', ['created_at' => now()->subDays(2)]);
        $this->order(OrderStatus::Pending, '10.00');
        $this->order(OrderStatus::Delivered, '10.00');

        $metrics = $this->metrics();

        $this->assertSame(2, $metrics->summary()['pending']);   // ahora, sin importar el rango
        $this->assertSame(
            [['pending', 1], ['delivered', 1]],
            $metrics->byStatus()->map(fn ($r) => [$r['status']->value, $r['count']])->sortBy(0, SORT_STRING, true)->values()->all(),
        );
    }

    public function test_top_products_by_units_excluding_cancelled_orders(): void
    {
        $sold = $this->order(OrderStatus::Delivered, '50.00');
        $cancelled = $this->order(OrderStatus::Cancelled, '50.00');
        $item = fn (Order $o, string $name, int $qty, string $total) => OrderItem::factory()->for($o)->create([
            'tenant_id' => $this->tenant->id, 'product_name' => $name, 'quantity' => $qty, 'line_total' => $total,
        ]);
        $item($sold, 'Pizza Margarita', 3, '24.00');
        $item($sold, 'Pan de ajo', 1, '3.50');
        $item($cancelled, 'Pan de ajo', 10, '35.00');

        $top = $this->metrics()->topProducts();

        $this->assertSame(['Pizza Margarita', 'Pan de ajo'], $top->pluck('product_name')->all());
        $this->assertSame([3, 1], $top->pluck('units')->all());
        $this->assertSame('24.00', $top->first()->revenue);
    }

    public function test_daily_sales_fill_empty_days(): void
    {
        $this->order(OrderStatus::Delivered, '12.00');
        $this->order(OrderStatus::Delivered, '8.00', ['created_at' => now()->subDays(2)]);

        $days = $this->metrics()->dailySales();

        $this->assertCount(7, $days);
        $this->assertSame(['0.00', '0.00', '0.00', '0.00', '8.00', '0.00', '12.00'], $days->pluck('amount')->all());
        $this->assertCount(30, $this->metrics('30d')->dailySales());
    }

    public function test_average_prep_and_delivery_times(): void
    {
        $this->order(OrderStatus::Delivered, '10.00', [])->forceFill([
            'accepted_at' => now()->subMinutes(50), 'ready_at' => now()->subMinutes(30),
            'dispatched_at' => now()->subMinutes(25), 'delivered_at' => now()->subMinutes(5),
        ])->save();

        $this->assertSame(['prep' => 20, 'delivery' => 20], $this->metrics()->averageTimes());
    }

    public function test_only_admin_can_open_the_dashboard(): void
    {
        $staff = User::factory()->for($this->tenant)->staff()->create();

        $this->actingAs($staff)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/dashboard?range=nope')->assertSessionHasErrors('range');
        $this->actingAs($this->admin)->get('/admin/dashboard?range=30d')->assertOk()->assertSee(__('Ventas últimos :n días', ['n' => 30]));
    }
}
