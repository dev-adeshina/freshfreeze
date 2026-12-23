<?php

namespace App\Http\Controllers\Api\V1\Payment;

use App\Domains\Payment\Actions\VerifyPaystackPayment;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Models\PaymentTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaystackWebhookController
{
    /** @var list<string> */
    private const VERIFIABLE_EVENTS = [
        'charge.success',
        'charge.failed',
        'charge.abandoned',
        'charge.reversed',
    ];

    public function __invoke(Request $request, VerifyPaystackPayment $verifyPaystackPayment): JsonResponse
    {
        $secret = config('payments.paystack.webhook_secret');
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Paystack-Signature', '');

        if (! is_string($secret) || $secret === '' || $signature === '' || ! hash_equals(hash_hmac('sha512', $rawBody, $secret), $signature)) {
            return response()->json(['message' => 'Invalid Paystack webhook signature.'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        $event = is_string(data_get($payload, 'event')) ? substr(data_get($payload, 'event'), 0, 80) : '';

        if (! in_array($event, self::VERIFIABLE_EVENTS, true)) {
            return response()->json(['message' => 'Ignored.'], 200);
        }

        $data = data_get($payload, 'data');
        $reference = is_array($data) ? data_get($data, 'reference') : null;

        if (! is_string($reference) || trim($reference) === '') {
            return response()->json(['message' => 'Ignored.'], 200);
        }

        $transaction = PaymentTransaction::query()
            ->where('provider', PaymentProvider::Paystack->value)
            ->where('provider_reference', $reference)
            ->first();

        if ($transaction === null) {
            return response()->json(['message' => 'Ignored.'], 200);
        }

        $eventId = is_scalar(data_get($data, 'id')) ? substr((string) data_get($data, 'id'), 0, 80) : null;
        $webhookStatus = is_string(data_get($data, 'status')) ? substr(data_get($data, 'status'), 0, 40) : null;

        $verifyPaystackPayment->handle($transaction, null, array_filter([
            'source' => 'webhook',
            'event' => $event,
            'provider_event_id' => $eventId,
            'webhook_status' => $webhookStatus,
        ], fn ($value): bool => $value !== null && $value !== ''));

        return response()->json(['message' => 'Webhook processed.'], 200);
    }
}
