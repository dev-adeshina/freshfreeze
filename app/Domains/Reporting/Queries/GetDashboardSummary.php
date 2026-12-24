<?php

namespace App\Domains\Reporting\Queries;

use App\Domains\Inventory\Models\PreOrder;
use App\Domains\Order\Models\Order;
use Carbon\Carbon;

class GetDashboardSummary
{
    public function handle(): array
    {
        $today = Carbon::today('Africa/Lagos');
        $ordersToday = Order::query()->whereDate('created_at', $today)->count();
        $totalSalesKobo = (int) Order::query()->where('status', 'delivered')->sum('total_kobo');
        $pendingOrders = Order::query()->whereIn('status', ['pending_payment', 'payment_confirmed', 'accepted', 'picking', 'weighing', 'packing', 'rider_assigned', 'dispatched'])->count();
        $completedOrders = Order::query()->where('status', 'delivered')->count();
        $cancelledOrders = Order::query()->where('status', 'cancelled')->count();
        $awaitingPreOrders = PreOrder::query()->where('status', 'awaiting_stock')->count();
        $lowStock = 0;
        $bestSelling = [];

        return [
            'orders_today' => $ordersToday,
            'total_sales_kobo' => $totalSalesKobo,
            'pending_orders' => $pendingOrders,
            'completed_orders' => $completedOrders,
            'cancelled_orders' => $cancelledOrders,
            'awaiting_pre_orders' => $awaitingPreOrders,
            'low_stock_count' => $lowStock,
        ];
    }
}
