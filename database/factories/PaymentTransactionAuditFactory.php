<?php

namespace Database\Factories;

use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Models\PaymentTransactionAudit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentTransactionAudit>
 */
class PaymentTransactionAuditFactory extends Factory
{
    protected $model = PaymentTransactionAudit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_transaction_id' => PaymentTransaction::factory(),
            'actor_id' => null,
            'event' => 'initiated',
            'from_status' => null,
            'to_status' => PaymentStatus::Pending,
            'metadata' => null,
        ];
    }
}
