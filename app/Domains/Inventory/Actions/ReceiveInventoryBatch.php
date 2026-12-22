<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Models\InventoryReceipt;
use App\Domains\Inventory\Support\EnsureDefaultInventoryLocation;
use App\Domains\Inventory\Support\InventoryQuantity;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReceiveInventoryBatch
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, array $attributes, EnsureDefaultInventoryLocation $ensureDefaultInventoryLocation): InventoryBatch
    {
        $quantity = InventoryQuantity::normalize($attributes['quantity_received'] ?? null, 'quantity_received');
        $receivedAt = isset($attributes['received_at']) && $attributes['received_at'] !== ''
            ? Carbon::parse((string) $attributes['received_at'])
            : now();
        $expiresAt = $this->nullableDate($attributes['expires_at'] ?? null, 'expires_at');
        $processedAt = $this->nullableDate($attributes['processed_at'] ?? null, 'processed_at');
        $frozenAt = $this->nullableDate($attributes['frozen_at'] ?? null, 'frozen_at');

        $supplierName = trim((string) ($attributes['supplier_name'] ?? ''));
        if ($supplierName === '') {
            throw ValidationException::withMessages(['supplier_name' => 'The supplier name is required.']);
        }

        return DB::transaction(function () use (
            $actor,
            $attributes,
            $ensureDefaultInventoryLocation,
            $quantity,
            $receivedAt,
            $expiresAt,
            $processedAt,
            $frozenAt,
            $supplierName,
        ): InventoryBatch {
            $location = $ensureDefaultInventoryLocation->handle();
            $variation = ProductVariation::query()
                ->whereKey($attributes['product_variation_id'] ?? null)
                ->lockForUpdate()
                ->first();

            if (! $variation instanceof ProductVariation) {
                throw ValidationException::withMessages(['product_variation_id' => 'Select a valid product variation.']);
            }

            $receipt = InventoryReceipt::query()->create([
                'inventory_location_id' => $location->id,
                'reference' => $this->generateReference('RCPT'),
                'supplier_name' => $supplierName,
                'received_at' => $receivedAt,
                'notes' => $this->nullableString($attributes['notes'] ?? null),
                'received_by' => $actor->id,
            ]);

            $batch = InventoryBatch::query()->create([
                'inventory_receipt_id' => $receipt->id,
                'inventory_location_id' => $location->id,
                'product_variation_id' => $variation->id,
                'batch_code' => $this->generateReference('BATCH'),
                'supplier_name' => $supplierName,
                'received_at' => $receivedAt,
                'expires_at' => $expiresAt,
                'processed_at' => $processedAt,
                'frozen_at' => $frozenAt,
                'quantity_received' => $quantity,
                'on_hand_quantity' => $quantity,
                'status' => InventoryBatchStatus::Active,
                'notes' => $this->nullableString($attributes['notes'] ?? null),
                'received_by' => $actor->id,
            ]);

            InventoryMovement::query()->create([
                'inventory_batch_id' => $batch->id,
                'inventory_location_id' => $location->id,
                'product_variation_id' => $variation->id,
                'type' => InventoryMovementType::Received,
                'quantity' => $quantity,
                'quantity_before' => '0.00',
                'quantity_after' => $quantity,
                'reference_type' => InventoryReceipt::class,
                'reference_id' => $receipt->id,
                'notes' => $this->nullableString($attributes['notes'] ?? null),
                'recorded_by' => $actor->id,
                'recorded_at' => $receivedAt,
            ]);

            return $batch->load(['location', 'variation.product', 'receiver', 'receipt']);
        });
    }

    private function generateReference(string $prefix): string
    {
        $column = $prefix === 'RCPT' ? 'reference' : 'batch_code';
        $model = $prefix === 'RCPT' ? InventoryReceipt::query() : InventoryBatch::query();

        do {
            $code = $prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while ($model->where($column, $code)->exists());

        return $code;
    }

    private function nullableDate(mixed $value, string $field): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_string($value) && ! $value instanceof \DateTimeInterface) {
            throw ValidationException::withMessages([$field => 'The :attribute must be a valid date.']);
        }

        return Carbon::parse($value)->startOfDay();
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
