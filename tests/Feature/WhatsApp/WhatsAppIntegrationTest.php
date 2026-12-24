<?php

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Communication\Models\WhatsAppConversation;
use App\Domains\Communication\Models\WhatsAppMessage;
use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Order\Enums\OrderChannel;
use App\Domains\Order\Models\Order;
use App\Domains\Pricing\Models\ProductPrice;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config()->set('services.whatsapp.access_token', 'test-token');
    config()->set('services.whatsapp.phone_number_id', '123456789');
    config()->set('services.whatsapp.webhook_verify_token', 'verify-me');
    config()->set('services.whatsapp.app_secret', 'app-secret');
});

function whatsappWebhookPayload(string $from, string $text, string $messageId = 'wamid.1'): array
{
    return [
        'object' => 'whatsapp_business_account',
        'entry' => [[
            'id' => 'WABA_ID',
            'changes' => [[
                'value' => [
                    'messaging_product' => 'whatsapp',
                    'metadata' => ['display_phone_number' => '2348000000000', 'phone_number_id' => '123456789'],
                    'contacts' => [['profile' => ['name' => 'Test'], 'wa_id' => ltrim($from, '+')]],
                    'messages' => [[
                        'from' => ltrim($from, '+'),
                        'id' => $messageId,
                        'timestamp' => '1710000000',
                        'type' => 'text',
                        'text' => ['body' => $text],
                    ]],
                ],
                'field' => 'messages',
            ]],
        ]],
    ];
}

function signedWhatsAppHeaders(array $payload): array
{
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);

    return [
        'X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', $raw, 'app-secret'),
        'Content-Type' => 'application/json',
    ];
}

test('meta webhook verification requires valid token and returns challenge', function () {
    $this->getJson('/api/v1/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=abc123')
        ->assertForbidden();

    $response = $this->get('/api/v1/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=abc123');
    $response->assertOk();
    expect($response->getContent())->toBe('abc123');
});

test('inbound webhook rejects invalid signature and missing config', function () {
    $payload = whatsappWebhookPayload('+2348011111111', 'hi');

    $this->postJson('/api/v1/whatsapp/webhook', $payload, ['X-Hub-Signature-256' => 'sha256=bad'])
        ->assertUnauthorized();

    config()->set('services.whatsapp.app_secret', null);
    $this->postJson('/api/v1/whatsapp/webhook', $payload)
        ->assertStatus(503);
});

test('inbound webhook is idempotent and stores conversation metadata', function () {
    Http::fake(['https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.out1']]], 200)]);

    $payload = whatsappWebhookPayload('+2348011111111', 'hi', 'wamid.dup-1');
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);

    $this->call('POST', '/api/v1/whatsapp/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $raw, 'app-secret'),
    ], $raw)->assertOk();

    $this->call('POST', '/api/v1/whatsapp/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $raw, 'app-secret'),
    ], $raw)->assertOk();

    expect(WhatsAppConversation::query()->count())->toBe(1);
    $conversation = WhatsAppConversation::query()->firstOrFail();
    expect($conversation->phone)->toBe('+2348011111111')
        ->and(WhatsAppMessage::query()->where('provider_message_id', 'wamid.dup-1')->count())->toBe(1)
        ->and(WhatsAppMessage::query()->where('direction', 'outbound')->count())->toBe(1);
});

test('product enquiry uses current backend data and handoff is available', function () {
    $out = 0;
    Http::fake(['https://graph.facebook.com/*' => function () use (&$out) {
        $out++;

        return Http::response(['messages' => [['id' => 'wamid.out-'.$out]]], 200);
    }]);

    $category = ProductCategory::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['category_id' => $category->id, 'is_published' => true, 'name' => 'Whole Chicken']);
    $variation = ProductVariation::factory()->create(['product_id' => $product->id, 'name' => '1kg', 'is_active' => true]);
    ProductPrice::query()->create(['product_variation_id' => $variation->id, 'price_kobo' => 450000, 'effective_at' => now()]);
    $location = InventoryLocation::factory()->create();
    InventoryBatch::factory()->create([
        'product_variation_id' => $variation->id,
        'inventory_location_id' => $location->id,
        'quantity_received' => '10.00',
        'on_hand_quantity' => '10.00',
        'status' => InventoryBatchStatus::Active,
        'expires_at' => null,
    ]);

    $payload = whatsappWebhookPayload('+2348022222222', 'products', 'wamid.prod1');
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/whatsapp/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $raw, 'app-secret'),
    ], $raw)->assertOk();

    $outbound = WhatsAppMessage::query()->where('direction', 'outbound')->latest('id')->firstOrFail();
    expect($outbound->body)->toContain('Whole Chicken')
        ->and($outbound->body)->toContain((string) $variation->id)
        ->and($outbound->body)->toContain('4,500');

    $handoffPayload = whatsappWebhookPayload('+2348022222222', 'agent', 'wamid.handoff1');
    $handoffRaw = json_encode($handoffPayload, JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/whatsapp/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $handoffRaw, 'app-secret'),
    ], $handoffRaw)->assertOk();

    expect(WhatsAppConversation::query()->firstOrFail()->status)->toBe('pending_handoff');
});

test('verified linked customer can place whatsapp order through central order workflow and unavailable products are rejected safely', function () {
    $out = 0;
    Http::fake(['https://graph.facebook.com/*' => function () use (&$out) {
        $out++;

        return Http::response(['messages' => [['id' => 'wamid.out-'.$out]]], 200);
    }]);

    $customer = User::factory()->customer()->create(['phone' => '+2348033333333', 'is_active' => true]);
    $address = $customer->addresses()->create([
        'label' => 'Home',
        'street' => '1 Test St',
        'city' => 'Ibadan',
        'state' => 'Oyo',
        'delivery_zone' => 'Bodija',
        'is_default' => true,
    ]);
    DeliveryZone::query()->updateOrCreate(
        ['slug' => 'bodija'],
        ['name' => 'Bodija', 'fee_kobo' => 150000, 'delivery_windows' => ['ASAP', '12-2pm'], 'is_active' => true, 'sort_order' => 1],
    );

    $category = ProductCategory::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['category_id' => $category->id, 'is_published' => true, 'name' => 'Goat Meat']);
    $variation = ProductVariation::factory()->create(['product_id' => $product->id, 'name' => '1kg', 'is_active' => true, 'min_quantity' => '1.00', 'max_quantity' => '10.00', 'step_quantity' => '1.00']);
    ProductPrice::query()->create(['product_variation_id' => $variation->id, 'price_kobo' => 500000, 'effective_at' => now()]);
    $location = InventoryLocation::factory()->create();
    InventoryBatch::factory()->create([
        'product_variation_id' => $variation->id,
        'inventory_location_id' => $location->id,
        'quantity_received' => '5.00',
        'on_hand_quantity' => '5.00',
        'status' => InventoryBatchStatus::Active,
        'expires_at' => null,
    ]);

    $payload = whatsappWebhookPayload('+2348033333333', "order {$variation->id} 1", 'wamid.order1');
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/whatsapp/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $raw, 'app-secret'),
    ], $raw)->assertOk();

    $order = Order::query()->firstOrFail();
    expect($order->channel)->toBe(OrderChannel::WhatsApp)
        ->and($order->customer_id)->toBe($customer->id)
        ->and($order->delivery_address_id)->toBe($address->id)
        ->and($order->status->value)->toBe('pending_payment');

    $badPayload = whatsappWebhookPayload('+2348033333333', 'order 99999 1', 'wamid.order-bad');
    $badRaw = json_encode($badPayload, JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/whatsapp/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $badRaw, 'app-secret'),
    ], $badRaw)->assertOk();

    expect(Order::query()->count())->toBe(1);
    $lastOutbound = WhatsAppMessage::query()->where('direction', 'outbound')->latest('id')->firstOrFail();
    expect($lastOutbound->body)->toContain('not found');
});

test('unlinked or inactive customer cannot place whatsapp order and no private details are exposed', function () {
    $out = 0;
    Http::fake(['https://graph.facebook.com/*' => function () use (&$out) {
        $out++;

        return Http::response(['messages' => [['id' => 'wamid.out-'.$out]]], 200);
    }]);

    $payload = whatsappWebhookPayload('+2348044444444', 'order 1 1', 'wamid.no-customer');
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);
    $this->call('POST', '/api/v1/whatsapp/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $raw, 'app-secret'),
    ], $raw)->assertOk();

    expect(Order::query()->count())->toBe(0);
    $outbound = WhatsAppMessage::query()->where('direction', 'outbound')->latest('id')->firstOrFail();
    expect($outbound->body)->toContain('link your verified customer account')
        ->and($outbound->body)->not->toContain('order_number');
});
