<?php

namespace Tests\Feature\Orders;

use App\Actions\GenerateOrderReceipt;
use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Listeners\GenerateReceiptOnDelivery;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\OrderReceiptReady;
use App\Tenancy\TenantManager;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

/**
 * Comprobante de venta en PDF generado en la cola (caso práctico U3 T4).
 */
class OrderReceiptTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $customer;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->tenant = Tenant::factory()->create(['slug' => 'pizzeria', 'name' => 'Pizzería Don Mario']);
        $this->inTenant($this->tenant);
        $this->customer = User::factory()->for($this->tenant)->customer()->create();
        $this->admin = User::factory()->for($this->tenant)->admin()->create();
    }

    private function order(OrderStatus $status): Order
    {
        $order = Order::factory()->for($this->tenant)->withStatus($status)->create([
            'customer_id' => $this->customer->id,
            'customer_name' => 'Ana Pérez',
        ]);
        OrderItem::factory()->for($order)->create(['product_name' => 'Pizza Margarita', 'unit_price' => '8.00', 'quantity' => 2, 'line_total' => '16.00']);
        Payment::factory()->for($order)->create();

        return $order;
    }

    public function test_delivering_an_order_queues_the_receipt_listener(): void
    {
        Queue::fake();
        $order = $this->order(OrderStatus::OnTheWay);

        app(TransitionOrder::class)->handle($order, OrderStatus::Delivered, $this->admin);

        Queue::assertPushed(CallQueuedListener::class, fn ($job) => $job->class === GenerateReceiptOnDelivery::class);
    }

    public function test_the_worker_generates_the_pdf_and_emails_it_to_the_customer(): void
    {
        Notification::fake();
        $order = $this->order(OrderStatus::OnTheWay);

        // phpunit.xml usa QUEUE_CONNECTION=sync: el listener corre como lo haría el worker.
        app(TransitionOrder::class)->handle($order, OrderStatus::Delivered, $this->admin);

        $order->refresh();
        $this->assertSame("tenants/{$this->tenant->id}/receipts/{$order->code}.pdf", $order->receipt_path);
        Storage::disk('local')->assertExists($order->receipt_path);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($order->receipt_path));

        Notification::assertSentTo($this->customer, OrderReceiptReady::class, function (OrderReceiptReady $notification) use ($order) {
            $mail = $notification->toMail($this->customer);

            return $notification->order->is($order)
                && count($mail->rawAttachments) === 1
                && $mail->rawAttachments[0]['name'] === "comprobante-{$order->code}.pdf";
        });
    }

    public function test_other_status_changes_do_not_generate_a_receipt(): void
    {
        Notification::fake();
        $order = $this->order(OrderStatus::Pending);

        app(TransitionOrder::class)->handle($order, OrderStatus::Accepted, $this->admin, null, 20);

        $this->assertNull($order->refresh()->receipt_path);
        Notification::assertNotSentTo($this->customer, OrderReceiptReady::class);
    }

    public function test_generation_is_idempotent_and_only_for_delivered_orders(): void
    {
        $order = $this->order(OrderStatus::Delivered);
        $receipts = app(GenerateOrderReceipt::class);

        $first = $receipts->handle($order);
        $this->assertSame($first, $receipts->handle($order->refresh()));
        $this->assertCount(1, Storage::disk('local')->allFiles("tenants/{$this->tenant->id}/receipts"));

        // Un reintento de la cola con un evento viejo tampoco duplica nada.
        app(GenerateReceiptOnDelivery::class)->handle(new OrderStatusChanged($order, OrderStatus::OnTheWay, OrderStatus::Delivered, null));
        $this->assertCount(1, Storage::disk('local')->allFiles("tenants/{$this->tenant->id}/receipts"));

        $this->expectException(LogicException::class);
        $receipts->handle($this->order(OrderStatus::Ready));
    }

    public function test_customer_downloads_own_receipt_even_if_the_queue_has_not_run_yet(): void
    {
        $order = $this->order(OrderStatus::Delivered);

        $this->actingAs($this->customer)->get("/orders/{$order->id}/receipt")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload("comprobante-{$order->code}.pdf");

        $this->assertNotNull($order->refresh()->receipt_path);
    }

    public function test_receipt_download_is_protected_by_the_order_policy(): void
    {
        $delivered = $this->order(OrderStatus::Delivered);
        $pending = $this->order(OrderStatus::Pending);
        $stranger = User::factory()->for($this->tenant)->customer()->create();

        $this->actingAs($stranger)->get("/orders/{$delivered->id}/receipt")->assertForbidden();
        $this->actingAs($this->customer)->get("/orders/{$pending->id}/receipt")->assertNotFound();
        $this->actingAs($this->admin)->get("/orders/{$delivered->id}/receipt")->assertOk();
    }

    public function test_tracking_and_history_show_the_download_link(): void
    {
        $order = $this->order(OrderStatus::Delivered);

        $this->actingAs($this->customer)->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee(route('orders.receipt', $order));

        $this->actingAs($this->admin)->get('/admin/orders/history')
            ->assertOk()
            ->assertSee(route('orders.receipt', $order));
    }

    public function test_api_returns_the_receipt_url_and_the_pdf(): void
    {
        $order = $this->order(OrderStatus::Delivered);
        $token = $this->customer->createToken('test')->plainTextToken;
        $this->onCentral();
        app(TenantManager::class)->forget();

        $this->getJson("/api/pedidos/{$order->id}", ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertJsonPath('data.receipt_url', route('api.orders.receipt', $order));

        $this->get("/api/pedidos/{$order->id}/comprobante", ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
