<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class WhatsAppCloudApiClient
{
    public function sendAuthenticationOtp(string $phone, string $code): void
    {
        $token = (string) config('services.whatsapp.access_token');
        $phoneNumberId = (string) config('services.whatsapp.phone_number_id');

        if ($token === '' || $phoneNumberId === '') {
            throw new WhatsAppDeliveryException('WhatsApp Cloud API credentials are not configured.', [
                'provider' => 'meta_whatsapp_cloud',
                'reason' => 'missing_credentials',
            ]);
        }

        $to = ltrim($phone, '+');
        $templateName = (string) config('services.whatsapp.otp_template', 'otp_auth');
        $languageCode = (string) config('services.whatsapp.otp_template_language', 'en');

        $components = [
            [
                'type' => 'body',
                'parameters' => [
                    ['type' => 'text', 'text' => $code],
                ],
            ],
        ];

        if (config('services.whatsapp.otp_template_has_url_button', true)) {
            $components[] = [
                'type' => 'button',
                'sub_type' => 'url',
                'index' => '0',
                'parameters' => [
                    ['type' => 'text', 'text' => $code],
                ],
            ];
        }

        try {
            $response = Http::baseUrl('https://graph.facebook.com/v22.0')
                ->timeout(10)
                ->withToken($token)
                ->acceptJson()
                ->asJson()
                ->post("/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'template',
                    'template' => [
                        'name' => $templateName,
                        'language' => ['code' => $languageCode],
                        'components' => $components,
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new WhatsAppDeliveryException('Unable to connect to WhatsApp Cloud API.', [
                'provider' => 'meta_whatsapp_cloud',
                'reason' => 'connection_error',
            ], 0, $exception);
        }

        $this->throwIfFailed($response);
    }

    private function throwIfFailed(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $error = data_get($response->json(), 'error', []);
        $message = is_array($error) ? ($error['message'] ?? null) : null;

        throw new WhatsAppDeliveryException(
            is_string($message) && $message !== '' ? $message : 'WhatsApp API request failed.',
            [
                'provider' => 'meta_whatsapp_cloud',
                'reason' => 'http_error',
                'http_status' => $response->status(),
                'meta_code' => is_array($error) ? ($error['code'] ?? null) : null,
                'meta_subcode' => is_array($error) ? ($error['error_subcode'] ?? null) : null,
                'meta_type' => is_array($error) ? ($error['type'] ?? null) : null,
            ],
        );
    }
}
