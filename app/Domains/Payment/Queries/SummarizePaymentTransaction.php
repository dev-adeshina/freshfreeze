<?php

namespace App\Domains\Payment\Queries;

use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Pricing\Support\KoboMoney;

class SummarizePaymentTransaction
{
    /**
     * @return array<string, mixed>
     */
    public function handle(PaymentTransaction $transaction): array
    {
        $transaction->loadMissing(['order:id,order_number,status,total_kobo', 'verifier:id,name', 'audits.actor:id,name']);

        return [
            'id' => $transaction->id,
            'order_id' => $transaction->order_id,
            'order_number' => $transaction->order?->order_number,
            'order_status' => $transaction->order?->status->value,
            'provider' => $transaction->provider->value,
            'provider_label' => $transaction->provider->label(),
            'provider_reference' => $transaction->provider_reference,
            'idempotency_key' => $transaction->idempotency_key,
            'amount_kobo' => (int) $transaction->amount_kobo,
            'amount_formatted' => KoboMoney::format((int) $transaction->amount_kobo),
            'currency' => $transaction->currency,
            'status' => $transaction->status->value,
            'status_label' => $transaction->status->label(),
            'customer_reference' => $transaction->customer_reference,
            'instructions' => $transaction->instructions,
            'failure_reason' => $transaction->failure_reason,
            'verified_by' => $transaction->verifier?->name,
            'verified_at' => $transaction->verified_at?->toIso8601String(),
            'created_at' => $transaction->created_at?->toIso8601String(),
            'audits' => $transaction->audits->sortBy('id')->values()->map(fn ($audit): array => [
                'id' => $audit->id,
                'event' => $audit->event,
                'from_status' => $audit->from_status?->value,
                'to_status' => $audit->to_status?->value,
                'actor_name' => $audit->actor?->name,
                'metadata' => $audit->metadata,
                'created_at' => $audit->created_at?->toIso8601String(),
            ])->all(),
        ];
    }
}
