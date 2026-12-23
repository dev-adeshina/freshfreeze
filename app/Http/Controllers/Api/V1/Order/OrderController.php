<?php

namespace App\Http\Controllers\Api\V1\Order;

use App\Domains\Order\Actions\CreateOrderFromCart;
use App\Domains\Order\Enums\OrderChannel;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Queries\SummarizeOrder;
use App\Http\Requests\Order\StoreOrderRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController
{
    public function index(Request $request, SummarizeOrder $summarizeOrder): JsonResponse
    {
        $orders = Order::query()
            ->where('customer_id', $request->user()->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (Order $order): array => $summarizeOrder->handle($order))
            ->all();

        return response()->json([
            'orders' => $orders,
        ]);
    }

    public function store(StoreOrderRequest $request, CreateOrderFromCart $createOrderFromCart): JsonResponse
    {
        $result = $createOrderFromCart->handle($request->user(), $request->validated(), OrderChannel::Api);

        return response()->json([
            'message' => $result['replayed']
                ? 'Existing order returned for this idempotency key.'
                : 'Order created. Awaiting payment verification.',
            'replayed' => $result['replayed'],
            'order' => $result['order'],
        ], $result['replayed'] ? 200 : 201);
    }

    public function show(Request $request, Order $order, SummarizeOrder $summarizeOrder): JsonResponse
    {
        abort_unless($order->belongsToCustomer($request->user()), 404);

        return response()->json([
            'order' => $summarizeOrder->handle($order),
        ]);
    }
}
