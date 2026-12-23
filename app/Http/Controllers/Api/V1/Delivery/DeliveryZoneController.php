<?php

namespace App\Http\Controllers\Api\V1\Delivery;

use App\Domains\Delivery\Queries\CalculateDeliveryFee;
use App\Domains\Delivery\Queries\ListDeliveryZones;
use App\Domains\Pricing\Support\KoboMoney;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DeliveryZoneController
{
    public function index(ListDeliveryZones $listDeliveryZones): JsonResponse
    {
        $zones = $listDeliveryZones->handle(activeOnly: true)->map(fn ($zone): array => [
            'id' => $zone->id,
            'name' => $zone->name,
            'fee_kobo' => (int) $zone->fee_kobo,
            'fee_formatted' => KoboMoney::format((int) $zone->fee_kobo),
            'delivery_windows' => array_values($zone->delivery_windows ?? []),
            'is_active' => (bool) $zone->is_active,
        ])->values();

        return response()->json([
            'zones' => $zones,
        ]);
    }

    public function quote(Request $request, CalculateDeliveryFee $calculateDeliveryFee): JsonResponse
    {
        $validated = $request->validate([
            'delivery_zone_id' => ['nullable', 'integer', Rule::exists('delivery_zones', 'id')],
            'delivery_zone' => ['nullable', 'string', 'max:60'],
        ]);

        try {
            $quote = $calculateDeliveryFee->handle($validated['delivery_zone_id'] ?? null, $validated['delivery_zone'] ?? null);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => $exception->getMessage() ?: 'The given data was invalid.',
                'errors' => $exception->errors(),
            ], $exception->status);
        }

        return response()->json([
            'zone' => [
                'id' => $quote['id'],
                'name' => $quote['name'],
                'delivery_windows' => $quote['delivery_windows'],
            ],
            'fee_kobo' => $quote['fee_kobo'],
            'fee_formatted' => KoboMoney::format($quote['fee_kobo']),
        ]);
    }
}
