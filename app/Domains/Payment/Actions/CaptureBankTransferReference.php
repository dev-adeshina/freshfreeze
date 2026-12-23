<?php

namespace App\Domains\Payment\Actions;

use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Models\PaymentTransactionAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CaptureBankTransferReference
{
    public function handle(User $customer, PaymentTransaction $transaction, string $reference): PaymentTransaction
    {
        $reference = trim($reference);

        if (! $customer->isCustomer() || ! $customer->is_active || ! $transaction->belongsToCustomer($customer)) {
            throw ValidationException::withMessages(['payment' => 'Payment not found.'])->status(404);
        }

        if ($reference === '' || strlen($reference) > 120) {
            throw ValidationException::withMessages([
                'customer_reference' => 'Enter the transfer reference used for this payment.',
            ]);
        }

        return DB::transaction(function () use ($customer, $transaction, $reference): PaymentTransaction {
            $locked = PaymentTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->provider !== PaymentProvider::BankTransfer) {
                throw ValidationException::withMessages([
                    'payment' => 'Only bank transfer payments accept a transfer reference.',
                ]);
            }

            if ($locked->status === PaymentStatus::Success) {
                return $locked->load('audits.actor');
            }

            if ($locked->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages([
                    'payment' => 'Only a pending bank transfer can be updated.',
                ]);
            }

            $locked->forceFill(['customer_reference' => $reference])->save();

            PaymentTransactionAudit::query()->create([
                'payment_transaction_id' => $locked->id,
                'actor_id' => $customer->id,
                'event' => 'reference_captured',
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'metadata' => ['customer_reference' => $reference],
            ]);

            return $locked->refresh()->load('audits.actor');
        });
    }
}
