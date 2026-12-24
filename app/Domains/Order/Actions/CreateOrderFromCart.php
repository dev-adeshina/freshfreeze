<?php

namespace App\Domains\Order\Actions;

use App\Domains\Cart\Actions\ValidateCartLine;
use App\Domains\Cart\Models\Cart;
use App\Domains\Cart\Queries\GetCartSummary;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Customer\Queries\ResolveCustomerAddressForCheckout;
use App\Domains\Delivery\Queries\CalculateDeliveryFee;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Inventory\Models\PreOrder;
use App\Domains\Order\Enums\OrderChannel;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Order\Queries\SummarizeOrder;
use App\Domains\Pricing\Support\KoboMoney;
use App\Domains\Promotion\Models\CartPackageItem;
use App\Domains\Promotion\Models\OrderPackage;
use App\Domains\Promotion\Queries\QuoteCartPackages;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Central checkout service shared by web, API and future WhatsApp channels.
 *
 * Revalidates cart lines, prices, stock and delivery zone inside one transaction, then
 * persists an immutable pending-payment order snapshot and any unpaid pre-order candidates.
 */
class CreateOrderFromCart
{
    public function __construct(
        private readonly ResolveCustomerAddressForCheckout $resolveCustomerAddressForCheckout,
        private readonly CalculateDeliveryFee $calculateDeliveryFee,
        private readonly GetCartSummary $getCartSummary,
        private readonly ValidateCartLine $validateCartLine,
        private readonly SummarizeOrder $summarizeOrder,
        private readonly QuoteCartPackages $quoteCartPackages,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{order: array<string,mixed>, replayed: bool}
     */
    public function handle(User $customer, array $attributes, OrderChannel $channel = OrderChannel::Web): array
    {
        $idempotencyKey = isset($attributes['idempotency_key']) && is_string($attributes['idempotency_key'])
            ? trim($attributes['idempotency_key'])
            : '';

        if ($idempotencyKey === '' || strlen($idempotencyKey) > 100) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'A checkout idempotency key is required.',
            ]);
        }

        $existing = $this->findReplay($customer, $idempotencyKey);
        if ($existing !== null) {
            return ['order' => $this->summarizeOrder->handle($existing), 'replayed' => true];
        }

        try {
            $order = DB::transaction(function () use ($customer, $attributes, $channel, $idempotencyKey): Order {
                $replayed = $this->findReplay($customer, $idempotencyKey);
                if ($replayed !== null) {
                    return $replayed;
                }

                $addressId = isset($attributes['delivery_address_id'])
                    ? (is_numeric($attributes['delivery_address_id']) ? (int) $attributes['delivery_address_id'] : null)
                    : null;

                $address = $this->resolveCustomerAddressForCheckout->handle($customer, $addressId);

                if ($address === null) {
                    throw ValidationException::withMessages([
                        'delivery_address_id' => 'Add or choose a saved delivery address before placing an order.',
                    ]);
                }

                $lockedCart = Cart::query()
                    ->where('user_id', $customer->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedCart === null) {
                    throw ValidationException::withMessages([
                        'cart' => 'Your cart is empty.',
                    ]);
                }

                $zoneInput = isset($attributes['delivery_zone_id'])
                    ? (is_numeric($attributes['delivery_zone_id']) ? (int) $attributes['delivery_zone_id'] : null)
                    : null;
                $zoneName = isset($attributes['delivery_zone']) && is_string($attributes['delivery_zone'])
                    ? trim($attributes['delivery_zone'])
                    : null;

                $zone = $this->calculateDeliveryFee->handle($zoneInput, $zoneName ?? $address->delivery_zone);

                if ($zone['name'] !== $address->delivery_zone) {
                    throw ValidationException::withMessages([
                        'delivery_zone' => 'The selected delivery zone does not match your delivery address. Review your delivery details.',
                    ]);
                }

                $deliveryWindow = isset($attributes['delivery_window']) && is_string($attributes['delivery_window'])
                    ? trim($attributes['delivery_window'])
                    : '';

                if ($deliveryWindow === '' || ! in_array($deliveryWindow, $zone['delivery_windows'], true)) {
                    throw ValidationException::withMessages([
                        'delivery_window' => 'Choose an available delivery window for this zone.',
                    ]);
                }

                $cartSummary = $this->getCartSummary->handle($customer);

                if (! $cartSummary['can_checkout'] || $cartSummary['has_issues']) {
                    throw ValidationException::withMessages([
                        'cart' => 'Your cart, prices or stock have changed. Please review your cart before checkout.',
                    ]);
                }

                $preliminaryPackages = $this->quoteCartPackages->handle($lockedCart);
                $regularVariationIds = collect($cartSummary['items'])
                    ->pluck('product_variation_id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();
                $variationIds = array_values(array_unique(array_merge(
                    $regularVariationIds,
                    array_map('intval', array_keys($preliminaryPackages['required_by_variation'])),
                )));
                sort($variationIds);

                $lockedVariations = ProductVariation::query()
                    ->whereIn('id', $variationIds)
                    ->with('product.category', 'price')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $cartItemsById = collect($cartSummary['items'])->keyBy('product_variation_id');
                $validatedLines = [];
                $subtotalKobo = 0;
                $anyPreOrder = false;
                $preOrderCartItemIds = [];

                foreach ($regularVariationIds as $variationId) {
                    $variation = $lockedVariations->get($variationId);
                    $cartItem = $cartItemsById->get($variationId);

                    if ($variation === null || $cartItem === null) {
                        throw ValidationException::withMessages([
                            'cart' => 'Your cart has changed. Please review your cart before checkout.',
                        ]);
                    }

                    $validated = $this->validateCartLine->handle($variation, $cartItem['quantity']);
                    $cartUnitPrice = $cartItem['unit_price_kobo'];

                    if ($cartUnitPrice === null
                        || $validated['unit_price_kobo'] !== $cartUnitPrice
                        || $validated['is_pre_order'] !== (bool) $cartItem['is_pre_order']) {
                        throw ValidationException::withMessages([
                            'cart' => 'Current prices or availability changed. Please review your cart before checkout.',
                        ]);
                    }

                    $subtotalKobo += $validated['line_total_kobo'];
                    $anyPreOrder = $anyPreOrder || $validated['is_pre_order'];

                    if ($validated['is_pre_order']) {
                        $preOrderCartItemIds[] = (int) $cartItem['id'];
                    }

                    $validatedLines[] = $validated;
                }

                $packageQuote = $this->quoteCartPackages->handle(
                    $lockedCart,
                    lockAvailability: true,
                    skipRegularCartItemIds: $preOrderCartItemIds,
                );

                if ($validatedLines === [] && $packageQuote['lines'] === []) {
                    throw ValidationException::withMessages([
                        'cart' => 'Your cart is empty.',
                    ]);
                }

                if (! $packageQuote['can_checkout']) {
                    throw ValidationException::withMessages([
                        'cart' => $packageQuote['issues'][0] ?? 'Your cart, prices or stock have changed. Please review your cart before checkout.',
                    ]);
                }

                $summaryPackagesById = collect($cartSummary['packages'])->keyBy('id');

                foreach ($packageQuote['lines'] as $packageLine) {
                    $shownPackage = $summaryPackagesById->get($packageLine['id']);

                    if ($shownPackage === null
                        || $shownPackage['unit_price_kobo'] !== $packageLine['quote']['unit_price_kobo']
                        || $shownPackage['discount_kobo'] !== $packageLine['discount_kobo']
                        || $shownPackage['package_quantity'] !== $packageLine['package_quantity']) {
                        throw ValidationException::withMessages([
                            'cart' => 'Current prices or availability changed. Please review your cart before checkout.',
                        ]);
                    }
                }

                $subtotalKobo += $packageQuote['regular_total_kobo'];
                $discountKobo = min($packageQuote['discount_kobo'], $subtotalKobo);

                if ($subtotalKobo !== $cartSummary['subtotal_kobo']) {
                    throw ValidationException::withMessages([
                        'cart' => 'Current prices changed. Please review your cart before checkout.',
                    ]);
                }

                $this->assertExpectedTotals($attributes, $subtotalKobo, $zone['fee_kobo'], $discountKobo);

                $totalKobo = $subtotalKobo + $zone['fee_kobo'] - $discountKobo;
                $identity = $this->resolveIdentity($customer, $attributes);

                $order = Order::query()->create([
                    'order_number' => $this->generateOrderNumber(),
                    'customer_id' => $customer->id,
                    'channel' => $channel,
                    'status' => OrderStatus::PendingPayment,
                    'customer_name' => $identity['name'],
                    'customer_phone' => $identity['phone'],
                    'customer_email' => $identity['email'],
                    'delivery_address_id' => $address->id,
                    'delivery_zone' => $zone['name'],
                    'delivery_window' => $deliveryWindow,
                    'delivery_street' => $address->street,
                    'delivery_city' => $address->city,
                    'delivery_state' => $address->state,
                    'delivery_landmark' => $address->landmark,
                    'delivery_notes' => $address->notes,
                    'subtotal_kobo' => $subtotalKobo,
                    'discount_kobo' => $discountKobo,
                    'delivery_fee_kobo' => $zone['fee_kobo'],
                    'total_kobo' => $totalKobo,
                    'currency' => KoboMoney::CURRENCY,
                    'is_pre_order' => $anyPreOrder,
                    'idempotency_key' => $idempotencyKey,
                ]);
                $order->statusHistory()->create([
                    'from_status' => null,
                    'to_status' => OrderStatus::PendingPayment,
                ]);

                foreach ($validatedLines as $validated) {
                    $variation = $validated['variation'];
                    $product = $variation->product;
                    $preOrderId = null;

                    if ($validated['is_pre_order']) {
                        $preOrder = PreOrder::query()->create([
                            'product_variation_id' => $variation->id,
                            'customer_id' => $customer->id,
                            'customer_name' => $order->customer_name,
                            'requested_quantity' => $validated['quantity'],
                            'status' => PreOrderStatus::AwaitingPayment,
                            'paid_at' => null,
                        ]);

                        $preOrderId = $preOrder->id;
                    }

                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_variation_id' => $variation->id,
                        'pre_order_id' => $preOrderId,
                        'product_name' => $product->name,
                        'variation_name' => $variation->name,
                        'sale_unit' => $variation->sale_unit->value,
                        'requested_quantity' => $validated['quantity'],
                        'unit_price_kobo' => $validated['unit_price_kobo'],
                        'discount_kobo' => 0,
                        'line_total_kobo' => $validated['line_total_kobo'],
                        'is_pre_order' => $validated['is_pre_order'],
                        'currency' => KoboMoney::CURRENCY,
                    ]);
                }

                foreach ($packageQuote['lines'] as $packageLine) {
                    $quote = $packageLine['quote'];
                    $contentsSnapshot = [];

                    foreach ($quote['contents'] as $content) {
                        $orderItem = OrderItem::query()->create([
                            'order_id' => $order->id,
                            'product_id' => $content['product_id'],
                            'product_variation_id' => $content['product_variation_id'],
                            'pre_order_id' => null,
                            'product_name' => $content['product_name'],
                            'variation_name' => $content['variation_name'],
                            'sale_unit' => $content['sale_unit'],
                            'requested_quantity' => $content['quantity'],
                            'unit_price_kobo' => $content['unit_price_kobo'],
                            'discount_kobo' => 0,
                            'line_total_kobo' => $content['line_total_kobo'],
                            'is_pre_order' => false,
                            'currency' => KoboMoney::CURRENCY,
                        ]);

                        $contentsSnapshot[] = [
                            'order_item_id' => $orderItem->id,
                            'product_id' => $content['product_id'],
                            'product_variation_id' => $content['product_variation_id'],
                            'product_name' => $content['product_name'],
                            'variation_name' => $content['variation_name'],
                            'sale_unit' => $content['sale_unit'],
                            'quantity_per_package' => $content['quantity_per_package'],
                            'quantity' => $content['quantity'],
                            'unit_price_kobo' => $content['unit_price_kobo'],
                            'line_total_kobo' => $content['line_total_kobo'],
                        ];
                    }

                    OrderPackage::query()->create([
                        'order_id' => $order->id,
                        'promotional_package_id' => $packageLine['package_id'],
                        'package_name' => $quote['name'],
                        'package_slug' => $quote['slug'],
                        'package_quantity' => $packageLine['package_quantity'],
                        'regular_unit_price_kobo' => $quote['regular_unit_price_kobo'],
                        'discount_per_unit_kobo' => $quote['discount_per_unit_kobo'],
                        'unit_price_kobo' => $quote['unit_price_kobo'],
                        'discount_kobo' => $packageLine['discount_kobo'],
                        'line_total_kobo' => $packageLine['line_total_kobo'],
                        'contents_snapshot' => $contentsSnapshot,
                        'currency' => KoboMoney::CURRENCY,
                    ]);
                }

                $lockedCart->items()->delete();
                CartPackageItem::query()->where('cart_id', $lockedCart->id)->delete();

                return $order;
            });
        } catch (QueryException $exception) {
            $replayed = $this->findReplay($customer, $idempotencyKey);
            if ($replayed === null) {
                throw $exception;
            }

            return ['order' => $this->summarizeOrder->handle($replayed), 'replayed' => true];
        }

        return ['order' => $this->summarizeOrder->handle($order), 'replayed' => false];
    }

    private function findReplay(User $customer, string $idempotencyKey): ?Order
    {
        return Order::query()
            ->where('customer_id', $customer->id)
            ->where('idempotency_key', $idempotencyKey)
            ->with('items.preOrder')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assertExpectedTotals(
        array $attributes,
        int $subtotalKobo,
        int $deliveryFeeKobo,
        int $discountKobo = 0,
    ): void {
        $expected = $attributes['expected_totals_kobo'] ?? null;
        if (! is_array($expected)) {
            return;
        }

        $current = [
            'subtotal_kobo' => $subtotalKobo,
            'discount_kobo' => $discountKobo,
            'delivery_fee_kobo' => $deliveryFeeKobo,
            'total_kobo' => $subtotalKobo + $deliveryFeeKobo - $discountKobo,
        ];

        foreach ($current as $field => $value) {
            if (isset($expected[$field]) && (int) $expected[$field] !== $value) {
                throw ValidationException::withMessages([
                    'cart' => 'Current prices, stock or delivery fees changed. Please review your order before checkout.',
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{name:string,phone:string,email:string|null}
     */
    private function resolveIdentity(User $customer, array $attributes): array
    {
        $name = isset($attributes['customer_name']) && is_string($attributes['customer_name'])
            ? trim($attributes['customer_name'])
            : trim((string) $customer->name);
        $phone = isset($attributes['customer_phone']) && is_string($attributes['customer_phone'])
            ? trim($attributes['customer_phone'])
            : trim((string) $customer->phone);
        $email = isset($attributes['customer_email']) && is_string($attributes['customer_email']) && trim($attributes['customer_email']) !== ''
            ? trim($attributes['customer_email'])
            : $customer->email;

        if ($name === '' || $phone === '') {
            throw ValidationException::withMessages([
                'customer_name' => 'Confirm your name and phone number before placing an order.',
                'customer_phone' => 'Confirm your name and phone number before placing an order.',
            ]);
        }

        return ['name' => $name, 'phone' => $phone, 'email' => $email];
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'FF-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
