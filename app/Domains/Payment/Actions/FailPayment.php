<?php

namespace App\Domains\Payment\Actions;

use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Models\PaymentTransactionAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FailPayment
{
    public function handle(PaymentTransaction $transaction, User $actor, string $reason): PaymentTransaction
    {
        $reason = trim($reason);

        if (! $actor->isStaff() || ! $actor->is_active || ! $actor->hasPermission('payments.verify')) {
            throw ValidationException::withMessages(['actor' => 'You are not allowed to verify payments.'])->status(403);
        }

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A failure reason is required.']);
        }

        return DB::transaction(function () use ($transaction, $actor, $reason): PaymentTransaction {
            $locked = PaymentTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($locked->provider !== PaymentProvider::BankTransfer) {
                throw ValidationException::withMessages([
                    'payment' => 'Only bank transfer payments can be manually marked as failed here.',
                ]);
            }

            if ($locked->status === PaymentStatus::Failed) {
                return $locked->load('audits.actor');
            }

            if (! $locked->canTransitionTo(PaymentStatus::Failed)) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment cannot be marked as failed in its current state.',
                ]);
            }

            $locked->forceFill(['status' => PaymentStatus::Failed, 'failure_reason' => $reason])->save();

            PaymentTransactionAudit::query()->create([
                'payment_transaction_id' => $locked->id,
                'actor_id' => $actor->id,
                'event' => 'manual_failed',
                'from_status' => PaymentStatus::Pending,
                'to_status' => PaymentStatus::Failed,
                'metadata' => ['reason' => $reason, 'provider_reference' => $locked->provider_reference],
            ]);

            return $locked->refresh()->load('audits.actor');
        });
    }
}
