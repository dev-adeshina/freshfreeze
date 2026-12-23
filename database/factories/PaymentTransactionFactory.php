<?php

namespace Database\Factories;

use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Pricing\Support\KoboMoney;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentTransaction>
 */
class PaymentTransactionFactory extends Factory
{
    protected $model = PaymentTransaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'customer_id' => User::factory()->customer(),
            'provider' => PaymentProvider::BankTransfer,
            'provider_reference' => 'FF-BT-'.Str::upper(Str::random(12)),
            'idempotency_key' => null,
            'amount_kobo' => 1450000,
            'currency' => KoboMoney::CURRENCY,
            'status' => PaymentStatus::Pending,
            'customer_reference' => null,
            'instructions' => null,
            'failure_reason' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    public function paystack(): static
    {
        return $this->state(fn (): array => [
            'provider' => PaymentProvider::Paystack,
            'provider_reference' => 'FFPS'.Str::upper(Str::random(12)),
        ]);
    }

    public function flutterwave(): static
    {
        return $this->state(fn (): array => [
            'provider' => PaymentProvider::Flutterwave,
            'provider_reference' => 'FFFW'.Str::upper(Str::random(12)),
        ]);
    }

    public function success(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::Success,
            'verified_by' => User::factory()->staff(),
            'verified_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::Failed,
            'failure_reason' => 'Transfer could not be matched.',
        ]);
    }
}
