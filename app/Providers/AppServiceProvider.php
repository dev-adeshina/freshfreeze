<?php

namespace App\Providers;

use App\Domains\Communication\Listeners\LogNotificationFailure;
use App\Domains\Communication\Listeners\NotifyCustomerOfOrderStatus;
use App\Domains\Communication\Listeners\NotifyCustomerOfPaymentVerified;
use App\Domains\Communication\Listeners\NotifyCustomerOfRiderAssignment;
use App\Domains\Delivery\Events\RiderAssigned;
use App\Domains\Delivery\Models\DeliveryAssignment;
use App\Domains\Identity\Support\PhoneNumber;
use App\Domains\Order\Events\OrderStatusChanged;
use App\Domains\Payment\Events\PaymentVerified;
use App\Domains\Realtime\Events\OrderRealtimeUpdated;
use App\Domains\Realtime\Events\StaffNotificationRealtimeUpdated;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
        $this->registerNotificationListeners();
        $this->registerRealtimeListeners();
    }

    protected function registerNotificationListeners(): void
    {
        Event::listen(OrderStatusChanged::class, NotifyCustomerOfOrderStatus::class);
        Event::listen(PaymentVerified::class, NotifyCustomerOfPaymentVerified::class);
        Event::listen(RiderAssigned::class, NotifyCustomerOfRiderAssignment::class);
        Event::listen(NotificationFailed::class, LogNotificationFailure::class);
    }

    protected function registerRealtimeListeners(): void
    {
        Event::listen(OrderStatusChanged::class, function (OrderStatusChanged $event): void {
            $this->broadcastSafely(fn () => OrderRealtimeUpdated::dispatch($event->orderId));
        });

        Event::listen(RiderAssigned::class, function (RiderAssigned $event): void {
            $orderId = DeliveryAssignment::query()
                ->whereKey($event->deliveryAssignmentId)
                ->value('order_id');

            if (is_numeric($orderId)) {
                $this->broadcastSafely(fn () => OrderRealtimeUpdated::dispatch((int) $orderId));
            }
        });

        Event::listen(NotificationSent::class, function (NotificationSent $event): void {
            if ($event->channel !== 'database') {
                return;
            }

            $notifiable = $event->notifiable;

            if (! $notifiable instanceof User || ! $notifiable->isStaff() || ! $notifiable->is_active) {
                return;
            }

            $this->broadcastSafely(fn () => StaffNotificationRealtimeUpdated::dispatch((int) $notifiable->id));
        });
    }

    private function broadcastSafely(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            Log::warning('Realtime broadcast dispatch failed.', [
                'exception' => $exception,
            ]);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('staff-login', function (Request $request) {
            $email = Str::transliterate(Str::lower((string) $request->input('email')));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('customer-otp', function (Request $request) {
            $phone = PhoneNumber::normalize((string) $request->input('phone', ''));

            return [
                Limit::perMinute(3)->by('otp-request:'.$phone.'|'.$request->ip()),
                Limit::perHour(10)->by('otp-request-hour:'.$phone.'|'.$request->ip()),
            ];
        });

        RateLimiter::for('customer-otp-verify', function (Request $request) {
            $phone = PhoneNumber::normalize((string) $request->input('phone', ''));

            return Limit::perMinute(5)->by('otp-verify:'.$phone.'|'.$request->ip());
        });
    }
}
