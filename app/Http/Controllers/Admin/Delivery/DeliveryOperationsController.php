<?php

namespace App\Http\Controllers\Admin\Delivery;

use App\Domains\Delivery\Actions\AssignRiderToOrder;
use App\Domains\Delivery\Actions\UpdateDeliveryProgress;
use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Delivery\Models\DeliveryAssignment;
use App\Domains\Delivery\Models\Rider;
use App\Domains\Order\Models\Order;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignRiderRequest;
use App\Http\Requests\Admin\UpdateDeliveryStatusRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;

class DeliveryOperationsController extends Controller
{
    public function assignRider(
        AssignRiderRequest $request,
        Order $order,
        AssignRiderToOrder $assignRiderToOrder,
    ): RedirectResponse {
        $validated = $request->validated();
        $rider = Rider::query()->findOrFail($validated['rider_id']);
        $estimatedDeliveryAt = isset($validated['estimated_delivery_at'])
            ? Carbon::parse($validated['estimated_delivery_at'])
            : null;

        $assignRiderToOrder->handle($order, $rider, $request->user('staff'), $estimatedDeliveryAt);

        return redirect()->route('admin.delivery.index')->with('status', 'Rider assignment saved.');
    }

    public function updateStatus(
        UpdateDeliveryStatusRequest $request,
        DeliveryAssignment $assignment,
        UpdateDeliveryProgress $updateDeliveryProgress,
    ): RedirectResponse {
        $updateDeliveryProgress->handle(
            $assignment,
            DeliveryStatus::from($request->validated('status')),
            $request->user('staff'),
        );

        return redirect()->route('admin.delivery.index')->with('status', 'Delivery status updated.');
    }
}
