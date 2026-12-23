<?php

namespace App\Http\Controllers\Admin\Delivery;

use App\Domains\Delivery\Actions\CreateDeliveryZone;
use App\Domains\Delivery\Actions\UpdateDeliveryZone;
use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Delivery\Queries\ListDeliveryZones;
use App\Domains\Delivery\Support\DeliveryZoneWindows;
use App\Domains\Pricing\Support\KoboMoney;
use App\Http\Requests\Admin\StoreDeliveryZoneRequest;
use App\Http\Requests\Admin\UpdateDeliveryZoneRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryZoneController
{
    public function index(Request $request, ListDeliveryZones $listDeliveryZones): Response
    {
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

        return Inertia::render('admin/Delivery', [
            'zones' => $zones,
            'windowOptions' => DeliveryZoneWindows::allowed(),
            'canManageDelivery' => $request->user('staff')?->hasPermission('delivery.manage') ?? false,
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
}
