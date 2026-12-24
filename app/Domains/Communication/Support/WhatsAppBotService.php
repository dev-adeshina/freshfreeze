<?php

namespace App\Domains\Communication\Support;

use App\Domains\Cart\Models\Cart;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Communication\Models\WhatsAppConversation;
use App\Domains\Communication\Models\WhatsAppMessage;
use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Domains\Order\Actions\CreateOrderFromCart;
use App\Domains\Order\Enums\OrderChannel;
use App\Domains\Pricing\Support\KoboMoney;
use App\Services\WhatsApp\WhatsAppCloudApiClient;
use App\Services\WhatsApp\WhatsAppDeliveryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class WhatsAppBotService
{
    public function __construct(
        private readonly ListInventoryAvailability $inventoryAvailability,
        private readonly CreateOrderFromCart $createOrderFromCart,
        private readonly WhatsAppCloudApiClient $client,
    ) {}

    public function handleInbound(WhatsAppConversation $conversation, string $body): void
    {
        $lower = strtolower(trim($body));
        $phone = $conversation->phone;

        if ($lower === 'hi' || $lower === 'hello' || $lower === 'menu' || $lower === 'help') {
            $reply = "Welcome to FRESH FREEZE 🧊!\n\n"
                ."How can we help you today?\n"
                ."1️⃣ Reply *products* to check available proteins.\n"
                ."2️⃣ Reply *order <variation_id> <qty>* to place an order (e.g. *order 1 2*).\n"
                .'3️⃣ Reply *agent* or *human* to connect with human support.';
            $this->sendOutbound($conversation, $reply);

            return;
        }

        if ($lower === 'products' || $lower === 'catalog' || $lower === 'stock') {
            $variations = ProductVariation::query()
                ->whereHas('product', fn ($q) => $q->where('is_published', true))
                ->with(['product', 'price'])
                ->limit(10)
                ->get();

            if ($variations->isEmpty()) {
                $this->sendOutbound($conversation, 'No published products are currently available.');

                return;
            }

            $lines = ['Fresh Freeze Available Products:'];
            foreach ($variations as $variation) {
                $avail = $this->inventoryAvailability->forVariation($variation->id);
                $price = $variation->price?->price_kobo ?? 0;
                $formattedPrice = KoboMoney::format((int) $price);
                $lines[] = "• ID *{$variation->id}*: {$variation->product->name} ({$variation->name}) - {$formattedPrice} | Available: {$avail['available_quantity']} {$variation->sale_unit->value}";
            }
            $lines[] = "\nTo order, reply: *order <id> <quantity>*";
            $this->sendOutbound($conversation, implode("\n", $lines));

            return;
        }

        if (str_starts_with($lower, 'order ')) {
            $this->handleOrderCommand($conversation, $lower);

            return;
        }

        if ($lower === 'agent' || $lower === 'human' || $lower === 'support') {
            $conversation->update(['status' => 'pending_handoff']);
            $this->sendOutbound($conversation, 'We have notified our support team. A human assistant will get back to you shortly.');

            return;
        }

        $this->sendOutbound($conversation, 'Thank you for messaging FRESH FREEZE. Type *products* to view stock or *agent* to speak with support.');
    }

    private function handleOrderCommand(WhatsAppConversation $conversation, string $command): void
    {
        $parts = preg_split('/\s+/', trim($command));
        if (count($parts) < 3 || ! is_numeric($parts[1]) || ! is_numeric($parts[2])) {
            $this->sendOutbound($conversation, 'Invalid order format. Please use: *order <variation_id> <quantity>* (e.g. *order 1 2*).');

            return;
        }

        $variationId = (int) $parts[1];
        $qty = (float) $parts[2];
        $customer = $conversation->customer;

        if ($customer === null || ! $customer->isCustomer() || ! $customer->is_active) {
            $this->sendOutbound($conversation, 'Please sign in or link your verified customer account on our web app before placing orders via WhatsApp.');

            return;
        }

        $address = $customer->addresses()->where('is_default', true)->first() ?? $customer->addresses()->first();
        if ($address === null) {
            $this->sendOutbound($conversation, 'Please add a delivery address in your web account profile before placing orders.');

            return;
        }

        $zone = DeliveryZone::query()
            ->where('name', $address->delivery_zone)
            ->where('is_active', true)
            ->first();
        $deliveryWindow = is_array($zone?->delivery_windows) && $zone->delivery_windows !== [] ? (string) $zone->delivery_windows[0] : 'ASAP';

        $variation = ProductVariation::query()->with('product')->find($variationId);
        if ($variation === null || ! $variation->product->is_published) {
            $this->sendOutbound($conversation, 'Selected product variation not found or unavailable.');

            return;
        }

        try {
            $order = DB::transaction(function () use ($customer, $address, $variation, $qty, $conversation, $variationId, $deliveryWindow): array {
                $cart = Cart::query()->firstOrCreate(['user_id' => $customer->id]);
                $cart->items()->delete();
                $cart->items()->create([
                    'product_variation_id' => $variation->id,
                    'quantity' => $qty,
                ]);

                $result = $this->createOrderFromCart->handle($customer, [
                    'delivery_address_id' => $address->id,
                    'delivery_zone' => $address->delivery_zone,
                    'delivery_window' => $deliveryWindow,
                    'idempotency_key' => 'WA-'.hash('sha256', $conversation->id.'|'.$variationId.'|'.$qty.'|'.now()->format('YmdHi')),
                ], OrderChannel::WhatsApp);

                return $result['order'];
            });

            $this->sendOutbound($conversation, "🎉 Order *{$order['order_number']}* placed successfully!\nTotal: {$order['total_formatted']}\nStatus: {$order['status_label']}\nPlease complete your payment on the web or via bank transfer.");
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first() ?: 'Unable to place order.';
            $this->sendOutbound($conversation, 'Unable to place order: '.$message);
        } catch (\Throwable $exception) {
            Log::warning('WhatsApp order creation failed.', ['exception' => $exception::class]);
            $this->sendOutbound($conversation, 'Sorry, we could not place your order right now. Please try again or reply *agent* for support.');
        }
    }

    private function sendOutbound(WhatsAppConversation $conversation, string $body): void
    {
        $message = WhatsAppMessage::query()->create([
            'whatsapp_conversation_id' => $conversation->id,
            'direction' => 'outbound',
            'message_type' => 'text',
            'body' => $body,
            'status' => 'pending',
        ]);

        try {
            $response = $this->client->sendText($conversation->phone, $body);
            $providerId = is_array($response) ? data_get($response, 'messages.0.id') : null;
            $message->update([
                'status' => 'sent',
                'provider_message_id' => is_string($providerId) ? $providerId : null,
                'payload' => is_array($response) ? $response : null,
            ]);
        } catch (WhatsAppDeliveryException $exception) {
            $message->update(['status' => 'failed', 'payload' => $exception->context()]);
            Log::warning('Outbound WhatsApp message delivery failed.', $exception->context());
        } catch (\Throwable $exception) {
            $message->update(['status' => 'failed']);
            Log::warning('Outbound WhatsApp message delivery failed.', ['exception' => $exception::class]);
        }
    }
}
