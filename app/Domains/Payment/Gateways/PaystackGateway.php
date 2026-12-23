<?php

namespace App\Domains\Payment\Gateways;

use App\Domains\Payment\Contracts\PaymentGateway;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Support\PaymentInitiation;
use App\Domains\Payment\Support\PaymentVerification;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class PaystackGateway implements PaymentGateway
{
    public function provider(): PaymentProvider
    {
        return PaymentProvider::Paystack;
    }

    public function initiate(PaymentTransaction $transaction): PaymentInitiation
    {
        $secretKey = $this->secretKey();
        $callbackUrl = $this->callbackUrl();
        $email = $transaction->customer?->email ?: $transaction->order?->customer_email;
        $email = is_string($email) && trim($email) !== '' ? trim($email) : $this->fallbackEmail($transaction);

        try {
            $response = Http::baseUrl($this->baseUrl())
                ->acceptJson()
                ->asJson()
                ->withToken($secretKey)
                ->timeout(15)
                ->retry(2, 100)
                ->post('/transaction/initialize', [
                    'email' => $email,
                    'amount' => (int) $transaction->amount_kobo,
                    'currency' => $transaction->currency,
                    'reference' => (string) $transaction->provider_reference,
                    'callback_url' => $callbackUrl,
                    'metadata' => [
                        'order_id' => $transaction->order_id,
                        'order_number' => $transaction->order?->order_number,
                        'payment_transaction_id' => $transaction->id,
                        'customer_id' => $transaction->customer_id,
                    ],
                ]);
        } catch (ConnectionException) {
            throw ValidationException::withMessages([
                'payment' => 'Paystack is temporarily unreachable. Please try again.',
            ]);
        }

        $payload = $response->json();
        $authorizationUrl = is_array($payload) ? data_get($payload, 'data.authorization_url') : null;

        if (! $response->successful()
            || ! is_string($authorizationUrl)
            || trim($authorizationUrl) === ''
            || parse_url($authorizationUrl, PHP_URL_SCHEME) !== 'https'
            || parse_url($authorizationUrl, PHP_URL_HOST) === null) {
            throw ValidationException::withMessages([
                'payment' => 'Unable to initialize Paystack payment right now. Please try again.',
            ]);
        }

        return new PaymentInitiation(
            provider: $this->provider(),
            providerReference: (string) $transaction->provider_reference,
            status: PaymentStatus::Pending,
            instructions: [
                'authorization_url' => $authorizationUrl,
                'access_code' => is_string(data_get($payload, 'data.access_code')) ? data_get($payload, 'data.access_code') : null,
                'reference' => (string) $transaction->provider_reference,
            ],
            redirectUrl: $authorizationUrl,
        );
    }

    public function verify(PaymentTransaction $transaction): PaymentVerification
    {
        try {
            $response = Http::baseUrl($this->baseUrl())
                ->acceptJson()
                ->withToken($this->secretKey())
                ->timeout(15)
                ->retry(3, 100)
                ->get('/transaction/verify/'.rawurlencode((string) $transaction->provider_reference));
        } catch (ConnectionException) {
            return new PaymentVerification(
                provider: $this->provider(),
                providerReference: (string) $transaction->provider_reference,
                status: PaymentStatus::Pending,
                metadata: ['provider_error' => 'verification_timeout'],
            );
        }

        $payload = $response->json();
        $status = is_array($payload) ? data_get($payload, 'data.status') : null;
        $amount = is_array($payload) ? data_get($payload, 'data.amount') : null;
        $currency = is_array($payload) ? data_get($payload, 'data.currency') : null;
        $reference = is_array($payload) ? data_get($payload, 'data.reference') : null;
        $paidAt = is_array($payload) ? data_get($payload, 'data.paid_at') : null;
        $gatewayResponse = is_array($payload) ? data_get($payload, 'data.gateway_response') : null;

        $metadata = [
            'provider_status' => is_string($status) ? $status : null,
            'gateway_response' => is_string($gatewayResponse) ? $gatewayResponse : null,
            'provider_reference' => is_string($reference) ? $reference : null,
        ];

        $referenceMatches = is_string($reference) && hash_equals((string) $transaction->provider_reference, $reference);
        $amountMatches = is_numeric($amount) && (int) $amount === (int) $transaction->amount_kobo;
        $currencyMatches = is_string($currency) && strtoupper($currency) === strtoupper((string) $transaction->currency);

        if ($response->successful() && $status === 'success' && $referenceMatches && $amountMatches && $currencyMatches) {
            return new PaymentVerification(
                provider: $this->provider(),
                providerReference: (string) $transaction->provider_reference,
                status: PaymentStatus::Success,
                verifiedAt: is_string($paidAt) && $paidAt !== '' ? Carbon::parse($paidAt) : now(),
                metadata: $metadata,
            );
        }

        if (in_array($status, ['failed', 'abandoned', 'reversed'], true)) {
            return new PaymentVerification(
                provider: $this->provider(),
                providerReference: (string) $transaction->provider_reference,
                status: PaymentStatus::Failed,
                failureReason: is_string($gatewayResponse) && trim($gatewayResponse) !== '' ? trim($gatewayResponse) : 'Paystack reported payment failure.',
                metadata: $metadata,
            );
        }

        return new PaymentVerification(
            provider: $this->provider(),
            providerReference: (string) $transaction->provider_reference,
            status: PaymentStatus::Pending,
            metadata: $metadata,
        );
    }

    private function secretKey(): string
    {
        $secret = config('payments.paystack.secret_key');

        if (! is_string($secret) || trim($secret) === '') {
            throw ValidationException::withMessages([
                'payment' => 'Paystack is not configured.',
            ]);
        }

        return trim($secret);
    }

    private function baseUrl(): string
    {
        $baseUrl = config('payments.paystack.base_url');

        return is_string($baseUrl) && trim($baseUrl) !== '' ? rtrim(trim($baseUrl), '/') : 'https://api.paystack.co';
    }

    private function callbackUrl(): string
    {
        $configured = config('payments.paystack.callback_url');
        $url = is_string($configured) && trim($configured) !== '' ? trim($configured) : route('payments.paystack.callback');

        if (! str_starts_with($url, 'https://') && ! str_starts_with($url, 'http://')) {
            throw ValidationException::withMessages(['payment' => 'Paystack callback URL is invalid.']);
        }

        return $url;
    }

    private function fallbackEmail(PaymentTransaction $transaction): string
    {
        $configured = config('payments.paystack.fallback_email');

        return is_string($configured) && trim($configured) !== '' ? trim($configured) : 'customer+'.$transaction->customer_id.'@example.com';
    }
}
