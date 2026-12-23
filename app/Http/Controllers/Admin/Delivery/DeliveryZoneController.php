<?php

namespace App\Http\Controllers\Admin\Delivery;

use App\Domains\Delivery\Actions\CreateDeliveryZone;
use App\Domains\Delivery\Actions\UpdateDeliveryZone;
use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Delivery\Models\DeliveryAssignment;
use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Delivery\Models\Rider;
use App\Domains\Delivery\Queries\ListDeliveryQueue;
use App\Domains\Delivery\Queries\ListDeliveryZones;
use App\Domains\Delivery\Queries\ListRiders;
use App\Domains\Delivery\Support\DeliveryZoneWindows;
use App\Domains\Order\Models\Order;
use App\Domains\Pricing\Support\KoboMoney;
use App\Http\Requests\Admin\StoreDeliveryZoneRequest;
use App\Http\Requests\Admin\UpdateDeliveryZoneRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryZoneController
{
    public function index(
        Request $request,
        ListDeliveryZones $listDeliveryZones,
        ListDeliveryQueue $listDeliveryQueue,
        ListRiders $listRiders,
    ): Response {
        $zones = $listDeliveryZones->handle()->map(fn (DeliveryZone $zone): array => [
            'id' => $zone->id,
            'name' => $zone->name,
            'slug' => $zone->slug,
            'fee_kobo' => (int) $zone->fee_kobo,
            'fee_formatted' => KoboMoney::format((int) $zone->fee_kobo),
            'delivery_windows' => array_values($zone->delivery_windows ?? []),
            'is_active' => (bool) $zone->is_active,
            'sort_order' => (int) $zone->sort_order,
            'updated_at' => $zone->updated_at?->toIso8601String(),
        ])->values();
        $canManageDelivery = $request->user('staff')?->hasPermission('delivery.manage') ?? false;
        $riders = $canManageDelivery
            ? $listRiders->handle()->map(fn (Rider $rider): array => $this->riderPayload($rider))->values()
            : collect();
        $deliveryQueue = $canManageDelivery
            ? $listDeliveryQueue->handle()->through(fn (Order $order): array => $this->deliveryOrderPayload($order))
            : ['data' => [], 'current_page' => 1, 'last_page' => 1, 'links' => []];

        return Inertia::render('admin/Delivery', [
            'zones' => $zones,
            'riders' => $riders,
            'deliveryQueue' => $deliveryQueue,
            'windowOptions' => DeliveryZoneWindows::allowed(),
            'canManageDelivery' => $canManageDelivery,
            'flash' => ['status' => $request->session()->pull('status')],
        ]);
    }

    public function store(StoreDeliveryZoneRequest $request, CreateDeliveryZone $createDeliveryZone): RedirectResponse
    {
        $validated = $request->validated();
        $validated['fee_kobo'] = KoboMoney::parseNairaInput($validated['fee'], 'fee');

        $createDeliveryZone->handle($request->user('staff'), $validated);

        return redirect()->route('admin.delivery.index')->with('status', 'Delivery zone created.');
    }

    public function update(UpdateDeliveryZoneRequest $request, DeliveryZone $deliveryZone, UpdateDeliveryZone $updateDeliveryZone): RedirectResponse
    {
        $validated = $request->validated();
        $validated['fee_kobo'] = KoboMoney::parseNairaInput($validated['fee'], 'fee');

        $updateDeliveryZone->handle($request->user('staff'), $deliveryZone, $validated);

        return redirect()->route('admin.delivery.index')->with('status', 'Delivery zone updated.');
    }

    /**
     * @return array{id: int, name: string, phone: string, operational_notes: string|null, is_active: bool, completed_deliveries_count: int}
     */
    private function riderPayload(Rider $rider): array
    {
        return [
            'id' => $rider->id,
            'name' => $rider->name,
            'phone' => $rider->phone,
            'operational_notes' => $rider->operational_notes,
            'is_active' => $rider->is_active,
            'completed_deliveries_count' => $rider->completed_deliveries_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function deliveryOrderPayload(Order $order): array
    {
        /** @var DeliveryAssignment|null $currentAssignment */
        $currentAssignment = $order->deliveryAssignments->firstWhere('is_current', true);

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'item_count' => $order->items->count(),
            'current_assignment_id' => $currentAssignment?->id,
            'current_delivery_status' => $currentAssignment?->status->value,
            'current_delivery_status_label' => $currentAssignment?->status->label(),
            'current_rider_id' => $currentAssignment?->rider_id,
            'current_rider_name' => $currentAssignment?->rider?->name,
            'current_rider_phone' => $currentAssignment?->rider?->phone,
            'estimated_delivery_at' => $currentAssignment?->estimated_delivery_at?->format('Y-m-d\TH:i'),
            'assignments' => $order->deliveryAssignments->map(fn (DeliveryAssignment $assignment): array => [
                'rider_name' => $assignment->rider->name,
                'status_label' => $assignment->status->label(),
                'is_current' => $assignment->is_current,
                'assigned_by' => $assignment->assigner->name,
                'assigned_at' => $assignment->assigned_at?->toIso8601String(),
                'estimated_delivery_at' => $assignment->estimated_delivery_at?->toIso8601String(),
                'history' => $assignment->histories->map(fn ($history): array => [
                    'event' => $history->event,
                    'from_status' => $history->from_status?->label(),
                    'to_status' => $history->to_status->label(),
                    'from_rider' => $history->previousRider?->name,
                    'to_rider' => $history->rider->name,
                    'actor' => $history->actor->name,
                    'created_at' => $history->created_at?->toIso8601String(),
                ])->all(),
            ])->all(),
            'next_delivery_status' => $currentAssignment === null
                ? null
                : array_map(
                    fn (DeliveryStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                    $currentAssignment->status->allowedNextStatuses(),
                ),
        ];
    }
}
