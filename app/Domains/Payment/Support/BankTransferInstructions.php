<?php

namespace App\Domains\Payment\Support;

use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Pricing\Support\KoboMoney;
use Illuminate\Validation\ValidationException;

/**
 * Builds customer-facing bank transfer instructions from application configuration.
 */
class BankTransferInstructions
{
    /**
     * @return array<string, mixed>
     */
    public function build(string $providerReference, int $amountKobo): array
    {
        $config = config('payments.bank_transfer');
        $accountName = is_array($config) ? trim((string) ($config['account_name'] ?? '')) : '';
        $accountNumber = is_array($config) ? trim((string) ($config['account_number'] ?? '')) : '';
        $bankName = is_array($config) ? trim((string) ($config['bank_name'] ?? '')) : '';

        if ($accountName === '' || $accountNumber === '' || $bankName === '') {
            throw ValidationException::withMessages([
                'payment' => 'Bank transfer instructions are not configured.',
            ]);
        }

        return [
            'method' => PaymentProvider::BankTransfer->value,
            'account_name' => $accountName,
            'account_number' => $accountNumber,
            'bank_name' => $bankName,
            'amount_kobo' => $amountKobo,
            'amount_formatted' => KoboMoney::format($amountKobo),
            'currency' => KoboMoney::CURRENCY,
            'transfer_reference' => $providerReference,
            'instruction' => 'Transfer '.KoboMoney::CURRENCY.' '.KoboMoney::format($amountKobo)." to {$accountName}, {$bankName}, {$accountNumber} and include {$providerReference} as the transfer narration/reference.",
        ];
    }
}
