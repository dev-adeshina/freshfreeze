<?php

namespace App\Domains\Payment\Actions;

use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Models\PaymentTransactionAudit;
use App\Domains\Payment\Support\ResolvePaymentGateway;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class VerifyPaystackPayment
{
    public function __construct(private readonly ResolvePaymentGateway $resolvePaymentGateway) {}

    /**
     * Server-side Paystack verification (callback/webhook/manual retry). Idempotent.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function handle(PaymentTransaction $transaction, ?User $actor = null, array $metadata = []): PaymentTransaction
    {
        return DB::transaction(function () use ($transaction, $actor, $metadata): PaymentTransaction {
            $transaction = PaymentTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($transaction->provider !== PaymentProvider::Paystack) {
                return $transaction->load('audits.actor', 'verifier');
            }

            $eventId = $metadata['provider_event_id'] ?? null;
            if (is_string($eventId) && $eventId !== '') {
                $alreadyProcessed = PaymentTransactionAudit::query()
                    ->where('payment_transaction_id', $transaction->id)
                    ->where('metadata->provider_event_id', $eventId)
                    ->exists();

                if ($alreadyProcessed) {
                    return $transaction->load('audits.actor', 'verifier');
                }
            }

            if ($transaction->status === PaymentStatus::Success || $transaction->status === PaymentStatus::Failed) {
                return $transaction->load('audits.actor', 'verifier');
            }

            $verification = $this->resolvePaymentGateway->handle(PaymentProvider::Paystack)->verify($transaction);

            if ($verification->status === PaymentStatus::Success && $transaction->canTransitionTo(PaymentStatus::Success)) {
                $transaction->forceFill([
                    'status' => PaymentStatus::Success,
                    'verified_by' => $actor?->id,
                    'verified_at' => $verification->verifiedAt ?? Carbon::now(),
                    'failure_reason' => null,
                ])->save();

                PaymentTransactionAudit::query()->create([
                    'payment_transaction_id' => $transaction->id,
                    'actor_id' => $actor?->id,
                    'event' => 'gateway_verified',
                    'from_status' => PaymentStatus::Pending,
                    'to_status' => PaymentStatus::Success,
                    'metadata' => array_merge($metadata, $verification->metadata, [
                        'provider' => PaymentProvider::Paystack->value,
                        'provider_reference' => $transaction->provider_reference,
                    ]),
                ]);
            } elseif ($verification->status === PaymentStatus::Failed && $transaction->canTransitionTo(PaymentStatus::Failed)) {
                $transaction->forceFill([
                    'status' => PaymentStatus::Failed,
                    'failure_reason' => $verification->failureReason,
                ])->save();

                PaymentTransactionAudit::query()->create([
                    'payment_transaction_id' => $transaction->id,
                    'actor_id' => $actor?->id,
                    'event' => 'gateway_failed',
                    'from_status' => PaymentStatus::Pending,
                    'to_status' => PaymentStatus::Failed,
                    'metadata' => array_merge($metadata, $verification->metadata, [
                        'provider' => PaymentProvider::Paystack->value,
                        'provider_reference' => $transaction->provider_reference,
                    ]),
                ]);
            } else {
                PaymentTransactionAudit::query()->create([
                    'payment_transaction_id' => $transaction->id,
                    'actor_id' => $actor?->id,
                    'event' => 'gateway_checked',
                    'from_status' => $transaction->status,
                    'to_status' => $transaction->status,
                    'metadata' => array_merge($metadata, $verification->metadata, [
                        'provider' => PaymentProvider::Paystack->value,
                        'provider_reference' => $transaction->provider_reference,
                    ]),
                ]);
            }

            return $transaction->refresh()->load('audits.actor', 'verifier');
        });
    }
}
