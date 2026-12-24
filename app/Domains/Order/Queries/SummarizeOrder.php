<?php

namespace App\Domains\Order\Queries;

use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Enums\PaymentMethodChoice;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Pricing\Support\KoboMoney;

class SummarizeOrder
{
    /**
     * @return array<string, mixed>
     */
    public function handle(Order $order): array
    {
        $order->loadMissing(['items.preOrder', 'packages', 'paymentTransactions', 'statusHistory.actor']);
        $items = $order->items->sortBy('id')->values();

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'channel' => $order->channel->value,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'customer' => [
                'name' => $order->customer_name,
                'phone' => $order->customer_phone,
                'email' => $order->customer_email,
            ],
            'delivery' => [
                'address_id' => $order->delivery_address_id,
                'zone' => $order->delivery_zone,
                'window' => $order->delivery_window,
                'street' => $order->delivery_street,
                'city' => $order->delivery_city,
                'state' => $order->delivery_state,
                'landmark' => $order->delivery_landmark,
                'notes' => $order->delivery_notes,
            ],
            'subtotal_kobo' => (int) $order->subtotal_kobo,
            'subtotal_formatted' => KoboMoney::format((int) $order->subtotal_kobo),
            'discount_kobo' => (int) $order->discount_kobo,
            'discount_formatted' => KoboMoney::format((int) $order->discount_kobo),
            'delivery_fee_kobo' => (int) $order->delivery_fee_kobo,
            'delivery_fee_formatted' => KoboMoney::format((int) $order->delivery_fee_kobo),
            'total_kobo' => (int) $order->total_kobo,
            'total_formatted' => KoboMoney::format((int) $order->total_kobo),
            'currency' => $order->currency,
            'is_pre_order' => (bool) $order->is_pre_order,
            'next_payment_state' => 'awaiting_payment_verification',
            'payment_methods' => PaymentMethodChoice::options(),
            'items' => $items->map(fn ($item): array => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_variation_id' => $item->product_variation_id,
                'pre_order_id' => $item->pre_order_id,
                'product_name' => $item->product_name,
                'variation_name' => $item->variation_name,
                'sale_unit' => $item->sale_unit,
                'requested_quantity' => (string) $item->requested_quantity,
                'unit_price_kobo' => (int) $item->unit_price_kobo,
                'unit_price_formatted' => KoboMoney::format((int) $item->unit_price_kobo),
                'discount_kobo' => (int) $item->discount_kobo,
                'line_total_kobo' => (int) $item->line_total_kobo,
                'line_total_formatted' => KoboMoney::format((int) $item->line_total_kobo),
                'is_pre_order' => (bool) $item->is_pre_order,
                'pre_order_status' => $item->preOrder?->status->value,
                'currency' => $item->currency,
            ])->all(),
            'packages' => $order->packages->sortBy('id')->values()->map(fn ($package): array => [
                'id' => $package->id,
                'promotional_package_id' => $package->promotional_package_id,
                'package_name' => $package->package_name,
                'package_slug' => $package->package_slug,
                'package_quantity' => $package->package_quantity,
                'regular_unit_price_kobo' => $package->regular_unit_price_kobo,
                'regular_unit_price_formatted' => KoboMoney::format($package->regular_unit_price_kobo),
                'discount_per_unit_kobo' => $package->discount_per_unit_kobo,
                'unit_price_kobo' => $package->unit_price_kobo,
                'unit_price_formatted' => KoboMoney::format($package->unit_price_kobo),
                'discount_kobo' => $package->discount_kobo,
                'discount_formatted' => KoboMoney::format($package->discount_kobo),
                'line_total_kobo' => $package->line_total_kobo,
                'line_total_formatted' => KoboMoney::format($package->line_total_kobo),
                'contents_snapshot' => $package->contents_snapshot,
                'currency' => $package->currency,
            ])->all(),
            'payments' => $order->paymentTransactions
                ->sortByDesc('id')
                ->values()
                ->map(fn ($payment): array => [
                    'provider' => $payment->provider->value,
                    'provider_reference' => $payment->provider_reference,
                    'amount_kobo' => (int) $payment->amount_kobo,
                    'status' => $payment->status->value,
                    'status_label' => $payment->status->label(),
                    'verified_at' => $payment->verified_at?->toIso8601String(),
                ])->all(),
            'status_history' => $order->statusHistory->map(fn ($history): array => [
                'from_status' => $history->from_status?->value,
                'to_status' => $history->to_status->value,
                'to_status_label' => $history->to_status->label(),
                'actor' => $history->actor?->name,
                'reason' => $history->reason,
                'created_at' => $history->created_at?->toIso8601String(),
            ])->all(),
            'can_cancel' => $order->status === OrderStatus::PendingPayment
                && ! $order->paymentTransactions->contains(fn ($payment): bool => $payment->status === PaymentStatus::Success),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }
}
