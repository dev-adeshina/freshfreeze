<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Cart\Actions\ReorderFromOrder;
use App\Domains\Order\Actions\CreateOrderFromCart;
use App\Domains\Order\Enums\OrderChannel;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Queries\SummarizeCustomerOrderTracking;
use App\Domains\Order\Queries\SummarizeOrder;
use App\Domains\Payment\Queries\SummarizePaymentTransaction;
use App\Domains\Payment\Support\PaymentGatewayConfiguration;
use App\Domains\Payment\Support\ResolvePaymentGateway;
use App\Http\Requests\Order\StoreOrderRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController
{
    public function index(Request $request): Response
    {
        $customer = $request->user();
        $orders = $customer !== null && $customer->isCustomer() && $customer->is_active
            ? Order::query()
                ->where('customer_id', $customer->id)
                ->latest('id')
                ->get(['id', 'order_number', 'status', 'created_at'])
                ->map(fn (Order $order): array => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status->value,
                    'status_label' => $order->status->label(),
                    'created_at' => $order->created_at?->toIso8601String(),
                ])
                ->all()
            : [];

        return Inertia::render('customer/Orders', ['orders' => $orders]);
    }

    public function tracking(
        Request $request,
        SummarizeCustomerOrderTracking $summarizeCustomerOrderTracking,
    ): Response {
        $customer = $request->user();
        $orders = $customer !== null && $customer->isCustomer() && $customer->is_active
            ? Order::query()
                ->where('customer_id', $customer->id)
                ->latest('id')
                ->get(['id', 'order_number', 'status'])
                ->map(fn (Order $order): array => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status_label' => $order->status->label(),
                ])
                ->all()
            : [];

        $selectedOrder = null;
        $requestedOrderId = $request->query('order');

        if ($customer !== null && $customer->isCustomer() && $customer->is_active) {
            $orderQuery = Order::query()->where('customer_id', $customer->id);
            $selectedOrder = filter_var($requestedOrderId, FILTER_VALIDATE_INT) !== false
                ? $orderQuery->whereKey((int) $requestedOrderId)->first()
                : $orderQuery->latest('id')->first();
        }

        return Inertia::render('customer/TrackOrder', [
            'orders' => $orders,
            'tracking' => $selectedOrder === null
                ? null
                : $summarizeCustomerOrderTracking->handle($selectedOrder),
            'customerId' => $customer !== null && $customer->isCustomer() && $customer->is_active
                ? (int) $customer->id
                : null,
        ]);
    }

    public function cancel(Request $request, Order $order, CancelOrder $cancelOrder): RedirectResponse
    {
        abort_unless($order->belongsToCustomer($request->user()), 404);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $cancelOrder->handle($order, $request->user(), $validated['reason'] ?? null);

        return redirect()->route('orders')->with('status', 'Order cancelled.');
    }

    public function reorder(Request $request, Order $order, ReorderFromOrder $reorderFromOrder): RedirectResponse
    {
        abort_unless($order->belongsToCustomer($request->user()), 404);

        $result = $reorderFromOrder->handle($request->user(), $order);

        $message = count($result['added']).' item(s) added to cart.';
        if (count($result['skipped']) > 0) {
            $message .= ' '.count($result['skipped']).' item(s) skipped.';
        }

        return redirect()->route('cart')->with('status', $message);
    }

    public function store(StoreOrderRequest $request, CreateOrderFromCart $createOrderFromCart): RedirectResponse
    {
        $result = $createOrderFromCart->handle($request->user(), $request->validated(), OrderChannel::Web);

        return redirect()
            ->route('confirmation', ['order' => $result['order']['order_number']])
            ->with('status', $result['replayed'] ? 'Your existing order is shown below.' : 'Order placed. Awaiting payment verification.');
    }

    public function confirmation(
        Request $request,
        SummarizeOrder $summarizeOrder,
        SummarizePaymentTransaction $summarizePaymentTransaction,
        ResolvePaymentGateway $resolvePaymentGateway,
        PaymentGatewayConfiguration $configuration,
    ): Response {
        $customer = $request->user();
        $orderNumber = $request->query('order');
        $order = null;
        $payment = null;

        if ($customer !== null && $customer->isCustomer() && $customer->is_active && is_string($orderNumber) && $orderNumber !== '') {
            $record = Order::query()
                ->where('customer_id', $customer->id)
                ->where('order_number', $orderNumber)
                ->firstOrFail();

            $order = $summarizeOrder->handle($record);

            $paymentRecord = $record->paymentTransactions()
                ->latest('id')
                ->first();

            if ($paymentRecord !== null) {
                $payment = $summarizePaymentTransaction->handle($paymentRecord);
            }
        }

        return Inertia::render('customer/OrderConfirmation', [
            'order' => $order,
            'payment' => $payment,
            'activeGateway' => $resolvePaymentGateway->active()->provider()->value,
            'activeGatewayConfigured' => $configuration->isConfigured($resolvePaymentGateway->active()->provider()),
        ]);
    }
}
