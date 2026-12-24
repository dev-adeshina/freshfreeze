<?php

namespace App\Domains\Communication\Actions;

use App\Domains\Communication\Models\WhatsAppConversation;
use App\Domains\Communication\Models\WhatsAppMessage;
use App\Domains\Communication\Support\WhatsAppBotService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProcessInboundWhatsAppWebhook
{
    public function __construct(private readonly WhatsAppBotService $botService) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload): void
    {
        $entries = data_get($payload, 'entry', []);
        if (! is_array($entries)) {
            return;
        }

        foreach ($entries as $entry) {
            $changes = data_get($entry, 'changes', []);
            if (! is_array($changes)) {
                continue;
            }

            foreach ($changes as $change) {
                $value = data_get($change, 'value', []);
                $messages = data_get($value, 'messages', []);

                if (! is_array($messages)) {
                    continue;
                }

                foreach ($messages as $messageData) {
                    $this->processMessage($messageData);
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $messageData
     */
    private function processMessage(array $messageData): void
    {
        $providerMessageId = is_string(data_get($messageData, 'id')) ? trim((string) data_get($messageData, 'id')) : null;
        if ($providerMessageId !== null && WhatsAppMessage::query()->where('provider_message_id', $providerMessageId)->exists()) {
            return;
        }

        $phone = is_string(data_get($messageData, 'from')) ? trim((string) data_get($messageData, 'from')) : '';
        if ($phone === '') {
            return;
        }

        $normalizedPhone = '+'.ltrim($phone, '+');
        $textBody = is_string(data_get($messageData, 'text.body')) ? trim((string) data_get($messageData, 'text.body')) : '';
        $messageType = is_string(data_get($messageData, 'type')) ? trim((string) data_get($messageData, 'type')) : 'text';

        DB::transaction(function () use ($normalizedPhone, $providerMessageId, $textBody, $messageType, $messageData): void {
            $customer = User::query()
                ->where('account_type', 'customer')
                ->where(function ($query) use ($normalizedPhone): void {
                    $query->where('phone', $normalizedPhone)
                        ->orWhere('phone', ltrim($normalizedPhone, '+'));
                })
                ->first();

            $conversation = WhatsAppConversation::query()->firstOrCreate(
                ['phone' => $normalizedPhone],
                [
                    'customer_id' => $customer?->id,
                    'status' => 'active',
                    'last_message_at' => now(),
                ],
            );

            $updates = ['last_message_at' => now()];
            if ($conversation->customer_id === null && $customer !== null) {
                $updates['customer_id'] = $customer->id;
            }
            $conversation->update($updates);

            WhatsAppMessage::query()->create([
                'whatsapp_conversation_id' => $conversation->id,
                'provider_message_id' => $providerMessageId,
                'direction' => 'inbound',
                'message_type' => $messageType,
                'body' => $textBody !== '' ? $textBody : '['.$messageType.' message]',
                'payload' => $messageData,
                'status' => 'received',
            ]);

            if ($conversation->status === 'active' && $textBody !== '') {
                $this->botService->handleInbound($conversation, $textBody);
            }
        });
    }
}
