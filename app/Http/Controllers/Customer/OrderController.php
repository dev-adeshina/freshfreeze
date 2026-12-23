<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Order\Actions\CancelOrder;
use App\Domains\Order\Actions\CreateOrderFromCart;
use App\Domains\Order\Enums\OrderChannel;
use App\Domains\Order\Models\Order;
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
    public function cancel(Request $request, Order $order, CancelOrder $cancelOrder): RedirectResponse
    {
        abort_unless($order->belongsToCustomer($request->user()), 404);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $cancelOrder->handle($order, $request->user(), $validated['reason'] ?? null);

        return redirect()->route('orders')->with('status', 'Order cancelled.');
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
