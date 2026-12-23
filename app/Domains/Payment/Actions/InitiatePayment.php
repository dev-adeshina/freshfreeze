<?php

namespace App\Domains\Payment\Actions;

use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Models\PaymentTransactionAudit;
use App\Domains\Payment\Support\PaymentGatewayConfiguration;
use App\Domains\Payment\Support\PaymentInitiation;
use App\Domains\Payment\Support\ResolvePaymentGateway;
use App\Domains\Pricing\Support\KoboMoney;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates a bank-transfer payment attempt for an owned pending-payment order.
 * Duplicate submissions with the same idempotency key return the original transaction.
 */
class InitiatePayment
{
    public function __construct(
        private readonly ResolvePaymentGateway $resolvePaymentGateway,
        private readonly PaymentGatewayConfiguration $configuration,
    ) {}

    /**
     * @return array{transaction:PaymentTransaction,initiation:PaymentInitiation,replayed:bool}
     */
    public function handle(User $customer, Order $order, string $idempotencyKey): array
    {
        if (! $customer->isCustomer() || ! $customer->is_active || ! $order->belongsToCustomer($customer)) {
            throw ValidationException::withMessages([
                'order' => 'Order not found.',
            ])->status(404);
        }

        if (trim($idempotencyKey) === '' || strlen($idempotencyKey) > 100) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'A payment idempotency key is required.',
            ]);
        }

        $gateway = $this->resolvePaymentGateway->active();

        if (! $this->configuration->isConfigured($gateway->provider())) {
            throw ValidationException::withMessages([
                'payment' => $gateway->provider()->label().' is not fully configured.',
            ]);
        }

        $result = DB::transaction(function () use ($customer, $order, $idempotencyKey, $gateway): array {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = PaymentTransaction::query()
                ->where('order_id', $lockedOrder->id)
                ->where('idempotency_key', $idempotencyKey)
                ->with('audits.actor')
                ->first();

            if ($existing !== null) {
                return ['transaction' => $existing, 'replayed' => true];
            }

            if ($lockedOrder->status !== OrderStatus::PendingPayment) {
                throw ValidationException::withMessages([
                    'order' => 'This order is not awaiting payment.',
                ]);
            }

            if (PaymentTransaction::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', PaymentStatus::Success->value)
                ->exists()) {
                throw ValidationException::withMessages([
                    'payment' => 'This order already has a verified payment.',
                ]);
            }

            $prefix = config('payments.bank_transfer.reference_prefix');
            $prefix = is_string($prefix) && trim($prefix) !== '' ? trim($prefix) : 'FF-BT';

            do {
                $reference = match ($gateway->provider()) {
                    PaymentProvider::Paystack => Str::upper('FFPS'.$lockedOrder->id.Str::random(8)),
                    PaymentProvider::Flutterwave => Str::upper('FFFW'.$lockedOrder->id.Str::random(8)),
                    default => Str::upper($prefix.'-'.$lockedOrder->id.'-'.Str::random(10)),
                };
            } while (PaymentTransaction::query()->where('provider_reference', $reference)->exists());

            $transaction = new PaymentTransaction([
                'order_id' => $lockedOrder->id,
                'customer_id' => $customer->id,
                'provider_reference' => $reference,
                'idempotency_key' => $idempotencyKey,
                'amount_kobo' => (int) $lockedOrder->total_kobo,
                'currency' => $lockedOrder->currency ?: KoboMoney::CURRENCY,
            ]);
            $transaction->provider = $gateway->provider();
            $transaction->status = PaymentStatus::Pending;
            $transaction->save();

            $initiation = $gateway->initiate($transaction);
            $transaction->provider_reference = $initiation->providerReference;
            $transaction->status = $initiation->status;
            $transaction->instructions = $initiation->instructions;
            $transaction->save();

            PaymentTransactionAudit::query()->create([
                'payment_transaction_id' => $transaction->id,
                'actor_id' => $customer->id,
                'event' => 'initiated',
                'from_status' => null,
                'to_status' => PaymentStatus::Pending,
                'metadata' => [
                    'provider' => $gateway->provider()->value,
                    'provider_reference' => $reference,
                    'amount_kobo' => (int) $transaction->amount_kobo,
                ],
            ]);

            return ['transaction' => $transaction->refresh()->load('audits.actor'), 'initiation' => $initiation, 'replayed' => false];
        });

        if ($result['replayed']) {
            $result['initiation'] = new PaymentInitiation(
                provider: $result['transaction']->provider,
                providerReference: (string) $result['transaction']->provider_reference,
                status: $result['transaction']->status,
                instructions: $result['transaction']->instructions ?? [],
                redirectUrl: is_string(data_get($result['transaction']->instructions, 'authorization_url'))
                    ? data_get($result['transaction']->instructions, 'authorization_url')
                    : null,
            );
        }

        return $result;
    }
}
