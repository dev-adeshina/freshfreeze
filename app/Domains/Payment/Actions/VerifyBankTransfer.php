<?php

namespace App\Domains\Payment\Actions;

use App\Domains\Order\Actions\ConfirmVerifiedOrderPayment;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Models\PaymentTransactionAudit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifyBankTransfer
{
    public function __construct(private readonly ConfirmVerifiedOrderPayment $confirmVerifiedOrderPayment) {}

    /**
     * Manual, permissioned bank-transfer verification.
     * Successful pre-order payment verification records payment and enables the shared order lifecycle.
     */
    public function handle(PaymentTransaction $transaction, User $actor, ?string $note = null): PaymentTransaction
    {
        if (! $actor->isStaff() || ! $actor->is_active || ! $actor->hasPermission('payments.verify')) {
            throw ValidationException::withMessages([
                'actor' => 'You are not allowed to verify payments.',
            ])->status(403);
        }

        return DB::transaction(function () use ($transaction, $actor, $note): PaymentTransaction {
            $locked = PaymentTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->provider !== PaymentProvider::BankTransfer) {
                throw ValidationException::withMessages([
                    'payment' => 'Only bank transfer payments can be manually verified here.',
                ]);
            }

            if ($locked->status === PaymentStatus::Success) {
                $this->confirmVerifiedOrderPayment->handle($locked, $actor);

                return $locked->load('audits.actor');
            }

            if (! $locked->canTransitionTo(PaymentStatus::Success)) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment cannot be verified in its current state.',
                ]);
            }

            $locked->forceFill([
                'status' => PaymentStatus::Success,
                'verified_by' => $actor->id,
                'verified_at' => Carbon::now(),
                'failure_reason' => null,
            ])->save();

            PaymentTransactionAudit::query()->create([
                'payment_transaction_id' => $locked->id,
                'actor_id' => $actor->id,
                'event' => 'manual_verified',
                'from_status' => PaymentStatus::Pending,
                'to_status' => PaymentStatus::Success,
                'metadata' => [
                    'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                    'provider_reference' => $locked->provider_reference,
                    'customer_reference' => $locked->customer_reference,
                ],
            ]);

            $this->confirmVerifiedOrderPayment->handle($locked, $actor);

            return $locked->refresh()->load('audits.actor', 'verifier');
        });
    }
}
