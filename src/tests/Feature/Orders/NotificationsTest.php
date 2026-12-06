<?php

namespace Tests\Feature\Orders;

use App\Actions\TransitionOrder;
use App\Enums\OrderStatus;
use App\Events\OrderPlaced;
use App\Events\OrderStatusChanged;
use App\Listeners\SendOrderPlacedNotifications;
use App\Listeners\SendOrderStatusMail;
use App\Livewire\Staff\NotificationBell;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderConfirmation;
use App\Notifications\OrderStatusUpdated;
use App\Tenancy\TenantManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Eventos, correos, avisos al personal y rechazo automático
 * (RN-14, RN-42, RF-NOT-01…04, RF-AUTO-01, HU-08).
 */
class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $customer;

    private User $staff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->openAllDay()->create();
        $this->customer = User::factory()->for($this->tenant)->customer()->create();
        $this->staff = User::factory()->for($this->tenant)->staff()->create();
        $this->admin = User::factory()->for($this->tenant)->admin()->create();
    }

    private function order(array $attributes = []): Order
    {
        $order = Order::factory()->for($this->tenant)->create($attributes + ['customer_id' => $this->customer->id]);
        Payment::factory()->for($this->tenant)->for($order)->create(['amount' => $order->total]);

        return $order;
    }

    public function test_rn14_every_transition_dispatches_order_status_changed(): void
    {
        Event::fake([OrderStatusChanged::class]);
        $order = $this->order();
        $this->inTenant($this->tenant);

        app(TransitionOrder::class)->handle($order, OrderStatus::Accepted, $this->staff);

        Event::assertDispatched(OrderStatusChanged::class, fn ($e) => $e->order->is($order)
            && $e->from === OrderStatus::Pending && $e->to === OrderStatus::Accepted && $e->byUserId === $this->staff->id);
    }

    public function test_listeners_are_queued(): void
    {
        Event::fake();

        Event::assertListening(OrderPlaced::class, SendOrderPlacedNotifications::class);
        Event::assertListening(OrderStatusChanged::class, SendOrderStatusMail::class);
        $this->assertContains(ShouldQueue::class, class_implements(SendOrderPlacedNotifications::class));
        $this->assertContains(ShouldQueue::class, class_implements(SendOrderStatusMail::class));
    }

    public function test_order_placed_mails_customer_and_notifies_active_staff(): void
    {
        Notification::fake();
        $inactive = User::factory()->for($this->tenant)->staff()->inactive()->create();
        $otherTenantStaff = User::factory()->for(Tenant::factory())->staff()->create();
        $order = $this->order();

        (new SendOrderPlacedNotifications)->handle(new OrderPlaced($order));

        Notification::assertSentTo($this->customer, OrderConfirmation::class);
        Notification::assertSentTo([$this->staff, $this->admin], NewOrderReceived::class);
        Notification::assertNotSentTo([$inactive, $otherTenantStaff, $this->customer], NewOrderReceived::class);
    }

    public function test_confirmation_mail_has_detail_and_tracking_link(): void
    {
        $order = $this->order();
        $mail = (new OrderConfirmation($order->load('items.options', 'payment')))->toMail($this->customer);

        $this->assertStringContainsString($order->code, $mail->subject);
        $this->assertStringContainsString("/orders/{$order->id}", $mail->actionUrl);
        $this->assertStringContainsString($this->tenant->host(), $mail->actionUrl);
    }

    public function test_status_mail_goes_only_for_milestones(): void
    {
        Notification::fake();
        $order = $this->order();
        $this->inTenant($this->tenant);

        app(TransitionOrder::class)->handle($order, OrderStatus::Accepted, $this->staff);
        app(TransitionOrder::class)->handle($order, OrderStatus::Preparing, $this->staff);

        Notification::assertSentToTimes($this->customer, OrderStatusUpdated::class, 1);
        Notification::assertSentTo($this->customer, OrderStatusUpdated::class, fn ($n) => $n->status === OrderStatus::Accepted);
    }

    public function test_customer_is_not_mailed_about_their_own_cancellation(): void
    {
        Notification::fake();
        $order = $this->order();
        $this->inTenant($this->tenant);

        app(TransitionOrder::class)->handle($order, OrderStatus::Cancelled, $this->customer);

        Notification::assertNothingSentTo($this->customer);
    }

    public function test_hu08_scheduler_rejects_orders_pending_too_long(): void
    {
        Notification::fake();
        config(['delivery.orders.auto_reject_minutes' => 10]);
        $late = $this->order(['created_at' => now()->subMinutes(11)]);
        $recent = $this->order(['created_at' => now()->subMinutes(5)]);
        $accepted = $this->order(['created_at' => now()->subMinutes(30)]);
        $this->inTenant($this->tenant);
        app(TransitionOrder::class)->handle($accepted, OrderStatus::Accepted, $this->staff);
        app(TenantManager::class)->forget();

        $this->artisan('orders:auto-reject')->assertSuccessful();

        $late->refresh();
        $this->assertSame(OrderStatus::Rejected, $late->status);
        $this->assertSame(__('No aceptado a tiempo'), $late->cancel_reason);
        $this->assertTrue(OrderStatusHistory::where('order_id', $late->id)->where('to_status', 'rejected')->whereNull('user_id')->exists());
        $this->assertSame(OrderStatus::Pending, $recent->fresh()->status);
        $this->assertSame(OrderStatus::Accepted, $accepted->fresh()->status);
        Notification::assertSentTo($this->customer, OrderStatusUpdated::class, fn ($n) => $n->order->is($late) && $n->status === OrderStatus::Rejected);
    }

    public function test_auto_reject_is_scheduled_every_minute(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('orders:auto-reject')->assertSuccessful();
    }

    public function test_bell_shows_unread_and_opens_the_order(): void
    {
        $order = $this->order(['code' => 'TST-000555']);
        $this->staff->notify(new NewOrderReceived($order));
        $this->inTenant($this->tenant);

        $notificationId = $this->staff->unreadNotifications()->first()->id;

        Livewire::actingAs($this->staff)->test(NotificationBell::class)
            ->assertSee('TST-000555')
            ->call('open', $notificationId)
            ->assertRedirect(route('orders.board', ['order' => $order->id]));

        $this->assertSame(0, $this->staff->unreadNotifications()->count());
    }

    public function test_bell_can_not_open_notifications_of_another_user(): void
    {
        $this->admin->notify(new NewOrderReceived($this->order()));
        $this->inTenant($this->tenant);

        Livewire::actingAs($this->staff)->test(NotificationBell::class)
            ->call('open', $this->admin->notifications()->first()->id)
            ->assertStatus(404);
    }
}
