<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Domains\Inventory\Queries\ListInventoryAvailability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AvailabilityController
{
    public function index(Request $request, ListInventoryAvailability $listInventoryAvailability): JsonResponse
    {
        $validated = $request->validate([
            'variation_ids' => ['required', 'array', 'min:1', 'max:50'],
            'variation_ids.*' => ['required', 'integer', Rule::exists('product_variations', 'id')],
        ]);

        $variationIds = array_values(array_unique(array_map('intval', $validated['variation_ids'])));
        $availability = $listInventoryAvailability->handle($variationIds);

        return response()->json([
            'availabilities' => array_map(
                fn (int $variationId): array => [
                    'variation_id' => $variationId,
                    ...$availability[$variationId],
                ],
                $variationIds,
            ),
        ]);
    }
}
