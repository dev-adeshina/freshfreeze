<?php

namespace App\Http\Controllers\Admin\Payment;

use App\Domains\Payment\Actions\FailPayment;
use App\Domains\Payment\Actions\SelectActivePaymentGateway;
use App\Domains\Payment\Actions\VerifyBankTransfer;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Models\PaymentGatewaySetting;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Queries\ListPaymentTransactions;
use App\Domains\Payment\Support\PaymentGatewayConfiguration;
use App\Domains\Pricing\Support\KoboMoney;
use App\Http\Requests\Admin\FailPaymentRequest;
use App\Http\Requests\Admin\UpdatePaymentGatewayRequest;
use App\Http\Requests\Admin\VerifyPaymentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentTransactionController
{
    public function index(
        Request $request,
        ListPaymentTransactions $listPaymentTransactions,
        PaymentGatewayConfiguration $configuration,
    ): Response {
        $status = $request->query('status');
        $status = is_string($status) ? $status : null;

        $paginator = $listPaymentTransactions->handle($status);

        return Inertia::render('admin/Payments', [
            'payments' => $paginator->through(fn (PaymentTransaction $transaction): array => [
                'id' => $transaction->id,
                'order_number' => $transaction->order?->order_number,
                'customer_name' => $transaction->customer?->name ?? $transaction->customer?->phone,
                'provider' => $transaction->provider->value,
                'provider_label' => $transaction->provider->label(),
                'provider_reference' => $transaction->provider_reference,
                'customer_reference' => $transaction->customer_reference,
                'amount_formatted' => KoboMoney::format((int) $transaction->amount_kobo),
                'status' => $transaction->status->value,
                'status_label' => $transaction->status->label(),
                'verified_by' => $transaction->verifier?->name,
                'verified_at' => $transaction->verified_at?->toIso8601String(),
                'created_at' => $transaction->created_at?->toIso8601String(),
            ]),
            'filters' => ['status' => $status],
            'canVerifyPayments' => $request->user('staff')?->hasPermission('payments.verify') ?? false,
            'activeGateway' => PaymentGatewaySetting::query()->value('active_gateway') ?? config('payments.active_gateway', 'bank_transfer'),
            'canManageGateways' => $request->user('staff')?->hasPermission('payments.manage-gateways') ?? false,
            'gateways' => collect(PaymentProvider::cases())->map(fn (PaymentProvider $provider): array => [
                'id' => $provider->value,
                'label' => $provider->label(),
                'configured' => $configuration->isConfigured($provider),
            ])->values(),
            'flash' => ['status' => $request->session()->pull('status')],
        ]);
    }

    public function updateGateway(
        UpdatePaymentGatewayRequest $request,
        SelectActivePaymentGateway $selectActivePaymentGateway,
    ): RedirectResponse {
        $selectActivePaymentGateway->handle(
            $request->user('staff'),
            PaymentProvider::from((string) $request->validated('active_gateway')),
        );

        return redirect()->route('admin.payments')->with('status', 'Active payment gateway updated.');
    }

    public function verify(VerifyPaymentRequest $request, PaymentTransaction $payment, VerifyBankTransfer $verifyBankTransfer): RedirectResponse
    {
        $verifyBankTransfer->handle($payment, $request->user('staff'), $request->validated('note'));

        return redirect()->route('admin.payments')->with('status', 'Payment verified.');
    }

    public function fail(FailPaymentRequest $request, PaymentTransaction $payment, FailPayment $failPayment): RedirectResponse
    {
        $failPayment->handle($payment, $request->user('staff'), (string) $request->validated('reason'));

        return redirect()->route('admin.payments')->with('status', 'Payment marked as failed.');
    }
}
