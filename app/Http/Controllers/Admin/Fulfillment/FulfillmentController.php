<?php

namespace App\Http\Controllers\Admin\Fulfillment;

use App\Domains\Fulfillment\Actions\MarkOrderItemPacked;
use App\Domains\Fulfillment\Actions\MarkOrderItemPicked;
use App\Domains\Fulfillment\Actions\RecordOrderItemMeasurement;
use App\Domains\Fulfillment\Queries\CheckOrderFulfillmentReadiness;
use App\Domains\Fulfillment\Queries\ListFulfillmentOrders;
use App\Domains\Order\Models\OrderItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FulfillmentController
{
    public function index(Request $request, ListFulfillmentOrders $listFulfillmentOrders): Response
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $orders = $listFulfillmentOrders->handle($validated['q'] ?? null);

        return Inertia::render('admin/Fulfilment', [
            'orders' => $orders->through(fn ($order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'is_pre_order' => $order->is_pre_order,
                'items' => $order->items->map(fn (OrderItem $item): array => array_merge(
                    [
                        'id' => $item->id,
                        'product_name' => $item->product_name,
                        'variation_name' => $item->variation_name,
                        'sale_unit' => $item->sale_unit,
                        'requested_quantity' => $item->requested_quantity,
                    ],
                    $listFulfillmentOrders->summarizeItem($item->fulfillmentRecord, $item->requested_quantity),
                ))->all(),
            ]),
            'filters' => ['q' => $validated['q'] ?? ''],
            'canManageFulfillment' => $request->user('staff')?->hasPermission('orders.manage') ?? false,
        ]);
    }

    public function pick(
        Request $request,
        OrderItem $orderItem,
        MarkOrderItemPicked $markOrderItemPicked,
        CheckOrderFulfillmentReadiness $fulfillmentReadiness,
    ): RedirectResponse {
        $markOrderItemPicked->handle($orderItem, $request->user('staff'), $fulfillmentReadiness);

        return back()->with('status', 'Item marked as picked.');
    }

    public function measure(
        Request $request,
        OrderItem $orderItem,
        RecordOrderItemMeasurement $recordOrderItemMeasurement,
        CheckOrderFulfillmentReadiness $fulfillmentReadiness,
    ): RedirectResponse {
        $validated = $request->validate([
            'measured_quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);
        $recordOrderItemMeasurement->handle(
            $orderItem,
            (string) $validated['measured_quantity'],
            $request->user('staff'),
            $fulfillmentReadiness,
        );

        return back()->with('status', 'Measurement attempt recorded.');
    }

    public function pack(
        Request $request,
        OrderItem $orderItem,
        MarkOrderItemPacked $markOrderItemPacked,
        CheckOrderFulfillmentReadiness $fulfillmentReadiness,
    ): RedirectResponse {
        $markOrderItemPacked->handle($orderItem, $request->user('staff'), $fulfillmentReadiness);

        return back()->with('status', 'Item marked as packed.');
    }
}
