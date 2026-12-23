<?php

namespace App\Http\Controllers\Payment;

use App\Domains\Payment\Actions\VerifyPaystackPayment;
use App\Domains\Payment\Models\PaymentTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaystackCallbackController
{
    public function __invoke(Request $request, VerifyPaystackPayment $verifyPaystackPayment): RedirectResponse
    {
        $reference = $request->query('reference');
        $transaction = is_string($reference) ? PaymentTransaction::query()
            ->where('provider', 'paystack')
            ->where('provider_reference', $reference)
            ->first() : null;

        if ($transaction !== null) {
            $verifyPaystackPayment->handle($transaction, null, ['source' => 'callback']);

            return redirect()->route('confirmation', ['order' => $transaction->order?->order_number])
                ->with('status', 'Paystack payment verification completed.');
        }

        return redirect()->route('home')->with('status', 'Payment reference could not be matched.');
    }
}
