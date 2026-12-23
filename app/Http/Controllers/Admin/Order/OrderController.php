<?php

namespace App\Http\Controllers\Admin\Order;

use App\Domains\Order\Actions\CancelOrder;
use App\Domains\Order\Actions\TransitionOrderStatus;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Queries\ListOrders;
use App\Domains\Order\Queries\SummarizeOrder;
use App\Domains\Pricing\Support\KoboMoney;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController
{
    public function index(Request $request, ListOrders $listOrders): Response
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_map(
                fn (OrderStatus $status): string => $status->value,
                OrderStatus::cases(),
            ))],
        ]);
        $orders = $listOrders->handle([
            'q' => $validated['q'] ?? null,
            'status' => $validated['status'] ?? null,
        ]);

        return Inertia::render('admin/Orders', [
            'orders' => $orders->through(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'total_kobo' => (int) $order->total_kobo,
                'total_formatted' => KoboMoney::format((int) $order->total_kobo),
                'item_count' => $order->items->count(),
                'created_at' => $order->created_at?->toIso8601String(),
            ]),
            'filters' => [
                'q' => $validated['q'] ?? '',
                'status' => $validated['status'] ?? '',
            ],
            'statusOptions' => $listOrders->statusOptions(),
            'canManageOrders' => $request->user('staff')?->hasPermission('orders.manage') ?? false,
            'flash' => ['status' => $request->session()->pull('status')],
        ]);
    }

    public function show(Request $request, Order $order, SummarizeOrder $summarizeOrder): Response
    {
        $order->load(['statusHistory.actor']);

        return Inertia::render('admin/OrderDetail', [
            'order' => $summarizeOrder->handle($order),
            'canManageOrders' => $request->user('staff')?->hasPermission('orders.manage') ?? false,
            'flash' => ['status' => $request->session()->pull('status')],
            'allowedNextStatuses' => array_map(
                fn (OrderStatus $status): array => ['id' => $status->value, 'label' => $status->label()],
                $order->status->allowedNextStatuses(),
            ),
        ]);
    }

    public function transition(
        Request $request,
        Order $order,
        TransitionOrderStatus $transitionOrderStatus,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', array_map(
                fn (OrderStatus $status): string => $status->value,
                OrderStatus::cases(),
            ))],
        ]);

        $transitionOrderStatus->handle($order, OrderStatus::from($validated['status']), $request->user('staff'));

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order status updated.');
    }

    public function cancel(Request $request, Order $order, CancelOrder $cancelOrder): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $cancelOrder->handle($order, $request->user('staff'), $validated['reason'] ?? null);

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order cancelled.');
    }
}
