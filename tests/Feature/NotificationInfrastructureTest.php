<?php

use App\Domains\Communication\Actions\SendCustomerBusinessNotification;
use App\Domains\Communication\Listeners\NotifyCustomerOfOrderStatus;
use App\Domains\Communication\Notifications\CustomerBusinessEmail;
use App\Domains\Communication\Notifications\CustomerBusinessNotification;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Events\OrderStatusChanged;
use App\Domains\Order\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

function notificationCustomerToken(User $customer): string
{
    return $customer->createToken('notification-test', ['customer:access'])->plainTextToken;
}

function storedNotification(User $user, string $title = 'Order update'): string
{
    $notification = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => CustomerBusinessNotification::class,
        'data' => [
            'type' => 'order_status',
            'title' => $title,
            'message' => 'Your order status changed.',
        ],
    ]);

    return $notification->id;
}

it('lists only a customer’s own notifications and marks an owned notification as read', function (): void {
    $customer = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();
    $notificationId = storedNotification($customer, 'Your order is on the way');
    $otherNotificationId = storedNotification($otherCustomer);

    $this->withToken(notificationCustomerToken($customer))
        ->getJson('/api/v1/customer/notifications')
        ->assertOk()
        ->assertJsonPath('notifications.data.0.id', $notificationId)
        ->assertJsonPath('notifications.data.0.data.title', 'Your order is on the way')
        ->assertJsonMissing(['id' => $otherNotificationId]);

    $this->withToken(notificationCustomerToken($customer))
        ->postJson("/api/v1/customer/notifications/{$notificationId}/read")
        ->assertOk()
        ->assertJsonPath('notification.id', $notificationId);

    expect($customer->notifications()->whereKey($notificationId)->firstOrFail()->read_at)->not->toBeNull();

    $this->withToken(notificationCustomerToken($customer))
        ->postJson("/api/v1/customer/notifications/{$otherNotificationId}/read")
        ->assertNotFound();
});

it('lists and marks only the signed-in staff member’s notifications as read', function (): void {
    $staff = User::factory()->staff()->create();
    $otherStaff = User::factory()->staff()->create();
    $notificationId = storedNotification($staff, 'Staff alert');
    $otherNotificationId = storedNotification($otherStaff);

    $this->actingAs($staff, 'staff')
        ->get('/admin/notifications')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Notifications')
            ->where('notifications.data.0.id', $notificationId)
            ->where('notifications.data.0.title', 'Staff alert')
            ->has('notifications.data', 1));

    $this->actingAs($staff, 'staff')
        ->post("/admin/notifications/{$notificationId}/read")
        ->assertRedirect(route('admin.notifications.index'));

    expect($staff->notifications()->whereKey($notificationId)->firstOrFail()->read_at)->not->toBeNull();

    $this->actingAs($staff, 'staff')
        ->post("/admin/notifications/{$otherNotificationId}/read")
        ->assertNotFound();
});

it('persists an in-app notification and queues email delivery for customers with an email address', function (): void {
    Queue::fake();
    $customer = User::factory()->customer()->create(['email' => 'customer@example.test']);

    app(SendCustomerBusinessNotification::class)->handle($customer, [
        'type' => 'payment_verified',
        'title' => 'Payment verified',
        'message' => 'Your payment was verified.',
    ]);

    expect($customer->notifications()->count())->toBe(1);
    Queue::assertPushed(SendQueuedNotifications::class);
});

it('stores in-app notifications but skips email when a customer has no email address', function (): void {
    Queue::fake();
    $customer = User::factory()->customer()->create(['email' => null]);

    app(SendCustomerBusinessNotification::class)->handle($customer, [
        'type' => 'order_status',
        'title' => 'Order update',
        'message' => 'Your order status changed.',
    ]);

    expect($customer->notifications()->count())->toBe(1);
    Queue::assertNothingPushed();
});

it('keeps email delivery separate from persisted in-app notifications', function (): void {
    $email = new CustomerBusinessEmail([
        'type' => 'order_status',
        'title' => 'Order update',
        'message' => 'Your order status changed.',
    ]);

    expect($email)->toBeInstanceOf(ShouldQueue::class);
    expect($email->via(User::factory()->customer()->make(['email' => 'customer@example.test'])))->toBe(['mail']);
    expect((new CustomerBusinessNotification([
        'type' => 'order_status',
        'title' => 'Order update',
        'message' => 'Your order status changed.',
    ]))->via(User::factory()->customer()->make()))->toBe(['database']);
});

it('maps committed order status events to customer-owned content', function (): void {
    Queue::fake();
    $customer = User::factory()->customer()->create(['email' => 'customer@example.test']);
    $order = Order::factory()->for($customer, 'customer')->create(['order_number' => 'FF-NOTIFY-1']);

    app(NotifyCustomerOfOrderStatus::class)->handle(new OrderStatusChanged(
        $order->id,
        OrderStatus::Picking,
        OrderStatus::Packing,
    ));

    expect($customer->notifications()->firstOrFail()->data)->toMatchArray([
        'type' => 'order_status',
        'title' => 'Order FF-NOTIFY-1 update',
        'message' => 'Your order is now Packing.',
    ]);
    Queue::assertPushed(SendQueuedNotifications::class);
});

it('records notification channel failures in the application log', function (): void {
    $customer = User::factory()->customer()->create();
    $notification = new CustomerBusinessEmail([
        'type' => 'payment_verified',
        'title' => 'Payment verified',
        'message' => 'Your payment was verified.',
    ]);
    $exception = new RuntimeException('Mail transport unavailable.');

    Log::shouldReceive('error')
        ->once()
        ->with('Notification delivery failed.', Mockery::on(
            fn (array $context): bool => $context['channel'] === 'mail'
                && $context['notifiable_id'] === $customer->id
                && $context['exception'] === $exception,
        ));

    event(new NotificationFailed($customer, $notification, 'mail', ['exception' => $exception]));
});
