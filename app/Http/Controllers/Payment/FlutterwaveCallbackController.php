<?php

namespace App\Http\Controllers\Payment;

use App\Domains\Payment\Actions\VerifyFlutterwavePayment;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Models\PaymentTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FlutterwaveCallbackController
{
    public function __invoke(Request $request, VerifyFlutterwavePayment $verifyFlutterwavePayment): RedirectResponse
    {
        $reference = $request->query('tx_ref');
        $transaction = is_string($reference)
            ? PaymentTransaction::query()
                ->where('provider', PaymentProvider::Flutterwave->value)
                ->where('provider_reference', $reference)
                ->first()
            : null;

        if ($transaction !== null) {
            $verifyFlutterwavePayment->handle($transaction, null, ['source' => 'callback']);

            return redirect()->route('confirmation', ['order' => $transaction->order?->order_number])
                ->with('status', 'Flutterwave payment verification completed.');
        }

        return redirect()->route('home')->with('status', 'Payment reference could not be matched.');
    }
}
