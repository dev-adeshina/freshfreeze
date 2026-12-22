<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryReservationStatus;
use App\Domains\Inventory\Models\InventoryReservation;
use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Domains\Inventory\Support\EnsureDefaultInventoryLocation;
use App\Domains\Inventory\Support\InventoryQuantity;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reserves sellable stock at payment time (approved Unit 011 §7 decision), keyed by a
 * stable checkout/payment attempt identifier. No expiry duration is applied by default;
 * callers pass an explicit expiresAt only once a timeout policy is approved.
 */
class ReserveInventoryForPayment
{
    /**
     * @param  list<array{product_variation_id: mixed, quantity: mixed}>  $lines
     * @return Collection<int, InventoryReservation>
     */
    public function handle(
        string $checkoutKey,
        array $lines,
        ?CarbonInterface $expiresAt = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?User $actor = null,
        ?EnsureDefaultInventoryLocation $ensureDefaultInventoryLocation = null,
        ?ListInventoryAvailability $listInventoryAvailability = null,
    ): Collection {
        $checkoutKey = trim($checkoutKey);
        $expiresAt = $expiresAt !== null ? Carbon::instance($expiresAt) : null;
        $ensureDefaultInventoryLocation ??= new EnsureDefaultInventoryLocation;
        $listInventoryAvailability ??= new ListInventoryAvailability;

        if ($checkoutKey === '') {
            throw ValidationException::withMessages(['checkout_key' => 'A checkout key is required.']);
        }

        if ($expiresAt !== null && ! $expiresAt->greaterThan(now())) {
            throw ValidationException::withMessages(['expires_at' => 'The reservation expiry must be in the future.']);
        }

        if (($referenceType === null) !== ($referenceId === null)) {
            throw ValidationException::withMessages(['reference' => 'A reference type and ID must be provided together.']);
        }

        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => 'At least one line must be reserved.']);
        }

        $normalizedLines = [];
        $seenVariations = [];

        foreach ($lines as $index => $line) {
            $variationId = (int) ($line['product_variation_id'] ?? 0);

            if ($variationId <= 0 || isset($seenVariations[$variationId])) {
                throw ValidationException::withMessages(["lines.{$index}.product_variation_id" => 'Select a valid, unique product variation.']);
            }

            $seenVariations[$variationId] = true;
            $normalizedLines[] = [
                'product_variation_id' => $variationId,
                'quantity' => InventoryQuantity::normalize($line['quantity'] ?? null, "lines.{$index}.quantity"),
            ];
        }

        return DB::transaction(function () use (
            $checkoutKey,
            $normalizedLines,
            $expiresAt,
            $referenceType,
            $referenceId,
            $actor,
            $ensureDefaultInventoryLocation,
            $listInventoryAvailability,
        ): Collection {
            $variationIds = array_column($normalizedLines, 'product_variation_id');
            sort($variationIds);

            // Locking the variation rows in deterministic order serializes all stock mutations for these variations.
            $lockedVariations = ProductVariation::query()
                ->whereIn('id', $variationIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($lockedVariations->count() !== count($variationIds)) {
                throw ValidationException::withMessages(['lines' => 'Select valid product variations.']);
            }

            $location = $ensureDefaultInventoryLocation->handle();
            $existing = InventoryReservation::query()
                ->where('checkout_key', $checkoutKey)
                ->whereIn('product_variation_id', $variationIds)
                ->get()
                ->keyBy('product_variation_id');

            if ($existing->isNotEmpty()) {
                if ($existing->count() !== count($normalizedLines)) {
                    throw ValidationException::withMessages(['checkout_key' => 'This checkout key was used with different lines.']);
                }

                return collect($normalizedLines)->map(
                    fn (array $line): InventoryReservation => $existing->get($line['product_variation_id']),
                );
            }

            $availability = $listInventoryAvailability->handle($variationIds, lock: true);

            foreach ($normalizedLines as $index => $line) {
                if (bccomp($availability[$line['product_variation_id']]['available_quantity'], $line['quantity'], 2) < 0) {
                    throw ValidationException::withMessages([
                        "lines.{$index}.quantity" => 'Insufficient available stock for this variation.',
                    ]);
                }
            }

            return collect($normalizedLines)->map(function (array $line) use (
                $checkoutKey,
                $expiresAt,
                $location,
                $referenceType,
                $referenceId,
                $actor,
            ): InventoryReservation {
                return InventoryReservation::query()->create([
                    'inventory_location_id' => $location->id,
                    'product_variation_id' => $line['product_variation_id'],
                    'checkout_key' => $checkoutKey,
                    'quantity' => $line['quantity'],
                    'status' => InventoryReservationStatus::Active,
                    'expires_at' => $expiresAt,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'recorded_by' => $actor?->id,
                ]);
            })->values();
        });
    }
}
