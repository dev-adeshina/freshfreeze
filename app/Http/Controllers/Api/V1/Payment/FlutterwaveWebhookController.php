<?php

namespace App\Http\Controllers\Api\V1\Payment;

use App\Domains\Payment\Actions\VerifyFlutterwavePayment;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Models\PaymentTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FlutterwaveWebhookController
{
    /** @var list<string> */
    private const VERIFIABLE_EVENTS = [
        'charge.completed',
        'charge.failed',
    ];

    public function __invoke(Request $request, VerifyFlutterwavePayment $verifyFlutterwavePayment): JsonResponse
    {
        $secret = config('payments.flutterwave.webhook_secret');
        $signature = (string) $request->header('verif-hash', '');

        if (! is_string($secret) || $secret === '' || $signature === '' || ! hash_equals($secret, $signature)) {
            return response()->json(['message' => 'Invalid Flutterwave webhook signature.'], 401);
        }

        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        $event = is_string(data_get($payload, 'event')) ? substr(data_get($payload, 'event'), 0, 80) : '';

        if (! in_array($event, self::VERIFIABLE_EVENTS, true)) {
            return response()->json(['message' => 'Ignored.'], 200);
        }

        $data = data_get($payload, 'data');
        $reference = is_array($data) ? data_get($data, 'tx_ref') : null;
        $reference = is_array($data) && ! is_string($reference) ? data_get($data, 'reference') : $reference;

        if (! is_string($reference) || trim($reference) === '') {
            return response()->json(['message' => 'Ignored.'], 200);
        }

        $transaction = PaymentTransaction::query()
            ->where('provider', PaymentProvider::Flutterwave->value)
            ->where('provider_reference', $reference)
            ->first();

        if ($transaction === null) {
            return response()->json(['message' => 'Ignored.'], 200);
        }

        $eventId = is_scalar(data_get($data, 'id')) ? substr((string) data_get($data, 'id'), 0, 80) : null;
        $webhookStatus = is_string(data_get($data, 'status')) ? substr(data_get($data, 'status'), 0, 40) : null;

        $verifyFlutterwavePayment->handle($transaction, null, array_filter([
            'source' => 'webhook',
            'event' => $event,
            'provider_event_id' => $eventId,
            'webhook_status' => $webhookStatus,
        ], fn ($value): bool => $value !== null && $value !== ''));

        return response()->json(['message' => 'Webhook processed.'], 200);
    }
}
