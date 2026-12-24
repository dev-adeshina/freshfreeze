<?php

namespace App\Http\Controllers\Api\V1\WhatsApp;

use App\Domains\Communication\Actions\ProcessInboundWhatsAppWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController
{
    public function verify(Request $request): Response|JsonResponse
    {
        $verifyToken = config('services.whatsapp.webhook_verify_token');
        $mode = (string) $request->query('hub_mode', $request->query('hub.mode', ''));
        $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
        $challenge = (string) $request->query('hub_challenge', $request->query('hub.challenge', ''));

        if (! is_string($verifyToken) || $verifyToken === '' || $mode !== 'subscribe' || $token === '' || ! hash_equals($verifyToken, $token)) {
            return response()->json(['message' => 'Invalid WhatsApp webhook verification.'], 403);
        }

        return response($challenge, 200)->header('Content-Type', 'text/plain');
    }

    public function handle(Request $request, ProcessInboundWhatsAppWebhook $processInboundWhatsAppWebhook): JsonResponse
    {
        $appSecret = config('services.whatsapp.app_secret');
        $signature = (string) $request->header('X-Hub-Signature-256', '');

        if (! is_string($appSecret) || $appSecret === '') {
            return response()->json(['message' => 'WhatsApp webhook is not configured.'], 503);
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $appSecret);

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid WhatsApp webhook signature.'], 401);
        }

        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        try {
            $processInboundWhatsAppWebhook->handle($payload);
        } catch (\Throwable $exception) {
            Log::error('WhatsApp webhook processing failed.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            // Return 200 after safe failure? No - better 500 so Meta retries; but we are idempotent.
            return response()->json(['message' => 'Webhook processing failed.'], 500);
        }

        return response()->json(['message' => 'Webhook processed.'], 200);
    }
}
