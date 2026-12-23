<?php

namespace App\Http\Controllers\Api\V1\Payment;

use App\Domains\Order\Models\Order;
use App\Domains\Payment\Actions\CaptureBankTransferReference;
use App\Domains\Payment\Actions\InitiatePayment;
use App\Domains\Payment\Actions\VerifyProviderPayment;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Queries\SummarizePaymentTransaction;
use App\Http\Requests\Payment\CaptureBankTransferReferenceRequest;
use App\Http\Requests\Payment\InitiatePaymentRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PaymentController
{
    public function storeBankTransfer(
        InitiatePaymentRequest $request,
        Order $order,
        InitiatePayment $initiatePayment,
        SummarizePaymentTransaction $summarizePaymentTransaction,
    ): JsonResponse {
        return $this->storeWithProvider($request, $order, $initiatePayment, $summarizePaymentTransaction, PaymentProvider::BankTransfer);
    }

    public function storePaystack(
        InitiatePaymentRequest $request,
        Order $order,
        InitiatePayment $initiatePayment,
        SummarizePaymentTransaction $summarizePaymentTransaction,
    ): JsonResponse {
        return $this->storeWithProvider($request, $order, $initiatePayment, $summarizePaymentTransaction, PaymentProvider::Paystack);
    }

    public function storeFlutterwave(
        InitiatePaymentRequest $request,
        Order $order,
        InitiatePayment $initiatePayment,
        SummarizePaymentTransaction $summarizePaymentTransaction,
    ): JsonResponse {
        return $this->storeWithProvider($request, $order, $initiatePayment, $summarizePaymentTransaction, PaymentProvider::Flutterwave);
    }

    private function storeWithProvider(
        InitiatePaymentRequest $request,
        Order $order,
        InitiatePayment $initiatePayment,
        SummarizePaymentTransaction $summarizePaymentTransaction,
        PaymentProvider $provider,
    ): JsonResponse {
        $result = $initiatePayment->handle($request->user(), $order, (string) $request->validated('idempotency_key'));
        $provider = $result['transaction']->provider;

        return response()->json([
            'message' => $result['replayed']
                ? 'Existing payment attempt returned for this idempotency key.'
                : ($provider === PaymentProvider::BankTransfer ? 'Bank transfer instructions are ready.' : "{$provider->label()} payment initialized."),
            'replayed' => $result['replayed'],
            'authorization_url' => $result['initiation']->redirectUrl,
            'payment' => $summarizePaymentTransaction->handle($result['transaction']),
        ], $result['replayed'] ? 200 : 201);
    }

    public function show(Request $request, PaymentTransaction $payment, SummarizePaymentTransaction $summarizePaymentTransaction): JsonResponse
    {
        $this->ensureOwned($request, $payment);

        return response()->json([
            'payment' => $summarizePaymentTransaction->handle($payment),
        ]);
    }

    public function verify(
        Request $request,
        PaymentTransaction $payment,
        VerifyProviderPayment $verifyProviderPayment,
        SummarizePaymentTransaction $summarizePaymentTransaction,
    ): JsonResponse {
        $this->ensureOwned($request, $payment);

        if ($payment->provider === PaymentProvider::BankTransfer) {
            throw ValidationException::withMessages(['payment' => 'Bank transfer payments require manual verification.'])->status(422);
        }

        $transaction = $verifyProviderPayment->handle($payment, $payment->provider, null, ['source' => 'api_refresh']);

        return response()->json([
            'message' => 'Payment status refreshed.',
            'payment' => $summarizePaymentTransaction->handle($transaction),
        ]);
    }

    public function captureReference(
        CaptureBankTransferReferenceRequest $request,
        PaymentTransaction $payment,
        CaptureBankTransferReference $captureBankTransferReference,
        SummarizePaymentTransaction $summarizePaymentTransaction,
    ): JsonResponse {
        $transaction = $captureBankTransferReference->handle(
            $request->user(),
            $payment,
            (string) $request->validated('customer_reference'),
        );

        return response()->json([
            'message' => 'Transfer reference saved. A staff member will verify the payment.',
            'payment' => $summarizePaymentTransaction->handle($transaction),
        ]);
    }

    private function ensureOwned(Request $request, PaymentTransaction $payment): void
    {
        if (! $payment->belongsToCustomer($request->user())) {
            throw ValidationException::withMessages(['payment' => 'Payment not found.'])->status(404);
        }
    }
}
