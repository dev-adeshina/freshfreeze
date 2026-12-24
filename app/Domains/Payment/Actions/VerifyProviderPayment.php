<?php

namespace App\Domains\Payment\Actions;

use App\Domains\Order\Actions\ConfirmVerifiedOrderPayment;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Events\PaymentVerified;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Models\PaymentTransactionAudit;
use App\Domains\Payment\Support\ResolvePaymentGateway;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class VerifyProviderPayment
{
    public function __construct(
        private readonly ResolvePaymentGateway $resolvePaymentGateway,
        private readonly ConfirmVerifiedOrderPayment $confirmVerifiedOrderPayment,
    ) {}

    /**
     * Provider-verified server-side payment state transition (callback/webhook/manual retry). Idempotent.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function handle(
        PaymentTransaction $transaction,
        PaymentProvider $provider,
        ?User $actor = null,
        array $metadata = [],
    ): PaymentTransaction {
        return DB::transaction(function () use ($transaction, $provider, $actor, $metadata): PaymentTransaction {
            $transaction = PaymentTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($transaction->provider !== $provider) {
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
                if ($transaction->status === PaymentStatus::Success) {
                    $this->confirmVerifiedOrderPayment->handle($transaction, $actor);
                }

                return $transaction->load('audits.actor', 'verifier');
            }

            $verification = $this->resolvePaymentGateway->handle($provider)->verify($transaction);
            $auditMetadata = array_merge($metadata, $verification->metadata, [
                'provider' => $provider->value,
                'provider_reference' => $transaction->provider_reference,
            ]);

            if ($verification->status === PaymentStatus::Success && $transaction->canTransitionTo(PaymentStatus::Success)) {
                $transaction->forceFill([
                    'status' => PaymentStatus::Success,
                    'verified_by' => $actor?->id,
                    'verified_at' => $verification->verifiedAt ?? Carbon::now(),
                    'failure_reason' => null,
                ])->save();

                $event = 'gateway_verified';
                $fromStatus = PaymentStatus::Pending;
                $toStatus = PaymentStatus::Success;
                PaymentVerified::dispatch($transaction->id);
            } elseif ($verification->status === PaymentStatus::Failed && $transaction->canTransitionTo(PaymentStatus::Failed)) {
                $transaction->forceFill([
                    'status' => PaymentStatus::Failed,
                    'failure_reason' => $verification->failureReason,
                ])->save();

                $event = 'gateway_failed';
                $fromStatus = PaymentStatus::Pending;
                $toStatus = PaymentStatus::Failed;
            } else {
                $event = 'gateway_checked';
                $fromStatus = $transaction->status;
                $toStatus = $transaction->status;
            }

            PaymentTransactionAudit::query()->create([
                'payment_transaction_id' => $transaction->id,
                'actor_id' => $actor?->id,
                'event' => $event,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'metadata' => $auditMetadata,
            ]);

            if ($transaction->status === PaymentStatus::Success) {
                $this->confirmVerifiedOrderPayment->handle($transaction, $actor);
            }

            return $transaction->refresh()->load('audits.actor', 'verifier');
        });
    }
}
