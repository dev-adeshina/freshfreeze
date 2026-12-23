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

class FlutterwaveGateway implements PaymentGateway
{
    public function provider(): PaymentProvider
    {
        return PaymentProvider::Flutterwave;
    }

    public function initiate(PaymentTransaction $transaction): PaymentInitiation
    {
        $secretKey = $this->secretKey();
        $callbackUrl = $this->callbackUrl();
        $amount = bcdiv((string) $transaction->amount_kobo, '100', 2);
        $reference = (string) $transaction->provider_reference;

        try {
            $response = Http::baseUrl($this->baseUrl())
                ->acceptJson()
                ->asJson()
                ->withToken($secretKey)
                ->timeout(15)
                ->retry(2, 100)
                ->post('/payments', [
                    'tx_ref' => $reference,
                    'amount' => $amount,
                    'currency' => $transaction->currency,
                    'redirect_url' => $callbackUrl,
                    'customer' => [
                        'email' => $this->customerEmail($transaction),
                        'phonenumber' => $this->customerPhone($transaction),
                        'name' => $this->customerName($transaction),
                    ],
                    'customizations' => [
                        'title' => 'Fresh Freeze',
                    ],
                    'meta' => [
                        'order_id' => $transaction->order_id,
                        'order_number' => $transaction->order?->order_number,
                        'payment_transaction_id' => $transaction->id,
                        'customer_id' => $transaction->customer_id,
                    ],
                ]);
        } catch (ConnectionException) {
            throw ValidationException::withMessages([
                'payment' => 'Flutterwave is temporarily unreachable. Please try again.',
            ]);
        }

        $payload = $response->json();
        $authorizationUrl = is_array($payload) ? data_get($payload, 'data.link') : null;

        if (! $response->successful()
            || data_get($payload, 'status') !== 'success'
            || ! is_string($authorizationUrl)
            || trim($authorizationUrl) === ''
            || parse_url($authorizationUrl, PHP_URL_SCHEME) !== 'https'
            || parse_url($authorizationUrl, PHP_URL_HOST) === null) {
            throw ValidationException::withMessages([
                'payment' => 'Unable to initialize Flutterwave payment right now. Please try again.',
            ]);
        }

        return new PaymentInitiation(
            provider: $this->provider(),
            providerReference: $reference,
            status: PaymentStatus::Pending,
            instructions: [
                'authorization_url' => $authorizationUrl,
                'reference' => $reference,
            ],
            redirectUrl: $authorizationUrl,
        );
    }

    public function verify(PaymentTransaction $transaction): PaymentVerification
    {
        $reference = (string) $transaction->provider_reference;

        try {
            $response = Http::baseUrl($this->baseUrl())
                ->acceptJson()
                ->withToken($this->secretKey())
                ->timeout(15)
                ->retry(3, 100)
                ->get('/transactions/verify_by_reference', ['tx_ref' => $reference]);
        } catch (ConnectionException) {
            return new PaymentVerification(
                provider: $this->provider(),
                providerReference: $reference,
                status: PaymentStatus::Pending,
                metadata: ['provider_error' => 'verification_timeout'],
            );
        }

        $payload = $response->json();
        $data = is_array($payload) && is_array(data_get($payload, 'data')) ? data_get($payload, 'data') : [];
        $status = is_string(data_get($data, 'status')) ? data_get($data, 'status') : null;
        $providerReference = data_get($data, 'tx_ref');
        $amount = data_get($data, 'amount');
        $currency = data_get($data, 'currency');
        $gatewayResponse = data_get($data, 'gateway_response');
        $providerId = data_get($data, 'id');

        $metadata = array_filter([
            'provider_status' => $status,
            'gateway_response' => is_string($gatewayResponse) ? substr($gatewayResponse, 0, 200) : null,
            'provider_reference' => is_string($providerReference) ? substr($providerReference, 0, 100) : null,
            'provider_id' => is_scalar($providerId) ? substr((string) $providerId, 0, 80) : null,
        ], fn ($value): bool => $value !== null && $value !== '');

        $referenceMatches = is_string($providerReference) && hash_equals($reference, $providerReference);
        $amountMatches = $this->amountMatches($amount, $transaction);
        $currencyMatches = is_string($currency) && strtoupper($currency) === strtoupper((string) $transaction->currency);

        if ($response->successful()
            && data_get($payload, 'status') === 'success'
            && $status === 'successful'
            && $referenceMatches
            && $amountMatches
            && $currencyMatches) {
            $paidAt = data_get($data, 'created_at');

            return new PaymentVerification(
                provider: $this->provider(),
                providerReference: $reference,
                status: PaymentStatus::Success,
                verifiedAt: is_string($paidAt) && $paidAt !== '' ? Carbon::parse($paidAt) : now(),
                metadata: $metadata,
            );
        }

        if (in_array($status, ['failed', 'cancelled', 'expired', 'declined'], true)) {
            return new PaymentVerification(
                provider: $this->provider(),
                providerReference: $reference,
                status: PaymentStatus::Failed,
                failureReason: is_string($gatewayResponse) && trim($gatewayResponse) !== ''
                    ? substr(trim($gatewayResponse), 0, 255)
                    : 'Flutterwave reported payment failure.',
                metadata: $metadata,
            );
        }

        return new PaymentVerification(
            provider: $this->provider(),
            providerReference: $reference,
            status: PaymentStatus::Pending,
            metadata: $metadata,
        );
    }

    private function amountMatches(mixed $amount, PaymentTransaction $transaction): bool
    {
        if (! is_string($amount) && ! is_int($amount) && ! is_float($amount)) {
            return false;
        }

        $raw = (string) $amount;

        return preg_match('/^\d+(\.\d{1,2})?$/', $raw) === 1
            && bccomp($raw, bcdiv((string) $transaction->amount_kobo, '100', 2), 2) === 0;
    }

    private function secretKey(): string
    {
        $secret = config('payments.flutterwave.secret_key');

        if (! is_string($secret) || trim($secret) === '') {
            throw ValidationException::withMessages([
                'payment' => 'Flutterwave is not configured.',
            ]);
        }

        return trim($secret);
    }

    private function baseUrl(): string
    {
        $baseUrl = config('payments.flutterwave.base_url');

        return is_string($baseUrl) && trim($baseUrl) !== ''
            ? rtrim(trim($baseUrl), '/')
            : 'https://api.flutterwave.com/v3';
    }

    private function callbackUrl(): string
    {
        $configured = config('payments.flutterwave.callback_url');
        $url = is_string($configured) && trim($configured) !== ''
            ? trim($configured)
            : route('payments.flutterwave.callback');

        if (! str_starts_with($url, 'https://') && ! str_starts_with($url, 'http://')) {
            throw ValidationException::withMessages(['payment' => 'Flutterwave callback URL is invalid.']);
        }

        return $url;
    }

    private function customerEmail(PaymentTransaction $transaction): string
    {
        $email = $transaction->customer?->email ?: $transaction->order?->customer_email;
        if (is_string($email) && trim($email) !== '') {
            return trim($email);
        }

        $configured = config('payments.flutterwave.fallback_email');

        return is_string($configured) && trim($configured) !== ''
            ? trim($configured)
            : 'customer+'.$transaction->customer_id.'@example.com';
    }

    private function customerPhone(PaymentTransaction $transaction): string
    {
        $phone = $transaction->customer?->phone ?: $transaction->order?->customer_phone;

        return is_string($phone) && trim($phone) !== '' ? trim($phone) : '+2340000000000';
    }

    private function customerName(PaymentTransaction $transaction): string
    {
        $name = $transaction->customer?->name ?: $transaction->order?->customer_name;

        return is_string($name) && trim($name) !== '' ? trim($name) : 'Fresh Freeze Customer';
    }
}
