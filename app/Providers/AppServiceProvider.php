<?php

namespace App\Providers;

use App\Domains\Communication\Listeners\LogNotificationFailure;
use App\Domains\Communication\Listeners\NotifyCustomerOfOrderStatus;
use App\Domains\Communication\Listeners\NotifyCustomerOfPaymentVerified;
use App\Domains\Communication\Listeners\NotifyCustomerOfRiderAssignment;
use App\Domains\Delivery\Events\RiderAssigned;
use App\Domains\Identity\Support\PhoneNumber;
use App\Domains\Order\Events\OrderStatusChanged;
use App\Domains\Payment\Events\PaymentVerified;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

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
    }

    protected function registerNotificationListeners(): void
    {
        Event::listen(OrderStatusChanged::class, NotifyCustomerOfOrderStatus::class);
        Event::listen(PaymentVerified::class, NotifyCustomerOfPaymentVerified::class);
        Event::listen(RiderAssigned::class, NotifyCustomerOfRiderAssignment::class);
        Event::listen(NotificationFailed::class, LogNotificationFailure::class);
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
