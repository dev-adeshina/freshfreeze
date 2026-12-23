<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Order\Models\Order;
use App\Domains\Payment\Actions\CaptureBankTransferReference;
use App\Domains\Payment\Actions\InitiatePayment;
use App\Domains\Payment\Actions\VerifyProviderPayment;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Http\Requests\Payment\CaptureBankTransferReferenceRequest;
use App\Http\Requests\Payment\InitiatePaymentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class PaymentController
{
    public function initiateBankTransfer(InitiatePaymentRequest $request, Order $order, InitiatePayment $initiatePayment): Response
    {
        return $this->initiateWithProvider($request, $order, $initiatePayment, PaymentProvider::BankTransfer);
    }

    public function initiatePaystack(InitiatePaymentRequest $request, Order $order, InitiatePayment $initiatePayment): Response
    {
        return $this->initiateWithProvider($request, $order, $initiatePayment, PaymentProvider::Paystack);
    }

    public function initiateFlutterwave(InitiatePaymentRequest $request, Order $order, InitiatePayment $initiatePayment): Response
    {
        return $this->initiateWithProvider($request, $order, $initiatePayment, PaymentProvider::Flutterwave);
    }

    private function initiateWithProvider(
        InitiatePaymentRequest $request,
        Order $order,
        InitiatePayment $initiatePayment,
        PaymentProvider $provider,
    ): Response {
        $result = $initiatePayment->handle($request->user(), $order, (string) $request->validated('idempotency_key'));
        $provider = $result['transaction']->provider;

        if ($provider !== PaymentProvider::BankTransfer
            && is_string($result['initiation']->redirectUrl)
            && $result['initiation']->redirectUrl !== '') {
            return Inertia::location($result['initiation']->redirectUrl);
        }

        return redirect()
            ->route('confirmation', ['order' => $order->order_number])
            ->with('status', $result['replayed'] ? 'Existing bank transfer instructions are shown below.' : 'Bank transfer instructions are ready.');
    }

    public function verify(
        Request $request,
        PaymentTransaction $payment,
        VerifyProviderPayment $verifyProviderPayment,
    ): RedirectResponse {
        if (! $payment->belongsToCustomer($request->user())) {
            throw ValidationException::withMessages(['payment' => 'Payment not found.'])->status(404);
        }

        if ($payment->provider !== PaymentProvider::BankTransfer) {
            $verifyProviderPayment->handle($payment, $payment->provider, null, ['source' => 'customer_refresh']);
        }

        return redirect()
            ->route('confirmation', ['order' => $payment->order()->value('order_number')])
            ->with('status', 'Payment status refreshed.');
    }

    public function captureReference(
        CaptureBankTransferReferenceRequest $request,
        PaymentTransaction $payment,
        CaptureBankTransferReference $captureBankTransferReference,
    ): RedirectResponse {
        if (! $payment->belongsToCustomer($request->user())) {
            throw ValidationException::withMessages(['payment' => 'Payment not found.'])->status(404);
        }

        $captureBankTransferReference->handle($request->user(), $payment, (string) $request->validated('customer_reference'));

        return redirect()
            ->route('confirmation', ['order' => $payment->order()->value('order_number')])
            ->with('status', 'Transfer reference saved. A staff member will verify the payment.');
    }
}
