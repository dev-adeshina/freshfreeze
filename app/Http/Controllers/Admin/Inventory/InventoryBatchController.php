<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Actions\ReceiveInventoryBatch;
use App\Domains\Inventory\Actions\RecordInventoryAdjustment;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Queries\ListInventoryBatches;
use App\Domains\Inventory\Queries\ListInventoryMovements;
use App\Domains\Inventory\Queries\ListInventoryStockSummary;
use App\Domains\Inventory\Support\EnsureDefaultInventoryLocation;
use App\Http\Requests\Admin\Inventory\StoreInventoryAdjustmentRequest;
use App\Http\Requests\Admin\Inventory\StoreInventoryReceiptRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryBatchController
{
    public function index(
        Request $request,
        ListInventoryBatches $listInventoryBatches,
        ListInventoryMovements $listInventoryMovements,
        ListInventoryStockSummary $listInventoryStockSummary,
        EnsureDefaultInventoryLocation $ensureDefaultInventoryLocation,
    ): Response {
        $location = $ensureDefaultInventoryLocation->handle();
        $search = $request->string('q')->toString() ?: null;
        $status = $request->string('status')->toString() ?: null;
        $batches = $listInventoryBatches->handle($search, $status);
        $movements = $listInventoryMovements->handle();
        $stockSummary = $listInventoryStockSummary->handle();

        $variations = ProductVariation::query()
            ->with('product:id,name')
            ->whereHas('product')
            ->orderBy('product_id')
            ->orderBy('sort_order')
            ->get(['id', 'product_id', 'name', 'sale_unit'])
            ->map(fn (ProductVariation $variation): array => [
                'id' => $variation->id,
                'label' => ($variation->product?->name ?? 'Product').' — '.$variation->name.' ('.$variation->sale_unit->value.')',
            ])
            ->values()
            ->all();

        return Inertia::render('admin/Inventory', [
            'location' => [
                'id' => $location->id,
                'name' => $location->name,
                'city' => $location->city,
            ],
            'batches' => $batches->through(fn (InventoryBatch $batch): array => $this->batchPayload($batch))->items(),
            'pagination' => [
                'current_page' => $batches->currentPage(),
                'last_page' => $batches->lastPage(),
                'total' => $batches->total(),
            ],
            'movements' => $movements->through(fn ($movement): array => [
                'id' => $movement->id,
                'batch_code' => $movement->batch?->batch_code,
                'product_name' => $movement->batch?->variation?->product?->name,
                'variation_name' => $movement->batch?->variation?->name,
                'type' => $movement->type->value,
                'type_label' => $movement->type->label(),
                'quantity' => $movement->quantity,
                'quantity_before' => $movement->quantity_before,
                'quantity_after' => $movement->quantity_after,
                'recorded_by' => $movement->recorder?->name,
                'recorded_at' => $movement->recorded_at?->toIso8601String(),
                'notes' => $movement->notes,
            ])->items(),
            'stockSummary' => $stockSummary->all(),
            'variations' => $variations,
            'statuses' => array_map(
                fn (InventoryBatchStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                InventoryBatchStatus::cases(),
            ),
            'adjustmentTypes' => array_map(
                fn (InventoryMovementType $type): array => ['value' => $type->value, 'label' => $type->label()],
                array_values(array_filter(
                    InventoryMovementType::cases(),
                    fn (InventoryMovementType $type): bool => $type !== InventoryMovementType::Received,
                )),
            ),
            'filters' => ['q' => $search, 'status' => $status],
            'canManageInventory' => $request->user('staff')?->hasPermission('inventory.manage') ?? false,
            'flash' => ['status' => $request->session()->pull('status')],
        ]);
    }

    public function storeReceipt(
        StoreInventoryReceiptRequest $request,
        ReceiveInventoryBatch $receiveInventoryBatch,
        EnsureDefaultInventoryLocation $ensureDefaultInventoryLocation,
    ): RedirectResponse {
        $receiveInventoryBatch->handle(
            $request->user('staff'),
            $request->validated(),
            $ensureDefaultInventoryLocation,
        );

        return redirect()->route('admin.inventory')
            ->with('status', 'Stock receipt recorded.');
    }

    public function storeAdjustment(
        StoreInventoryAdjustmentRequest $request,
        InventoryBatch $batch,
        RecordInventoryAdjustment $recordInventoryAdjustment,
    ): RedirectResponse {
        $recordInventoryAdjustment->handle(
            $request->user('staff'),
            $batch,
            $request->validated(),
        );

        return redirect()->route('admin.inventory')
            ->with('status', 'Inventory adjustment recorded.');
    }

    /**
     * @return array<string, mixed>
     */
    private function batchPayload(InventoryBatch $batch): array
    {
        return [
            'id' => $batch->id,
            'batch_code' => $batch->batch_code,
            'supplier_name' => $batch->supplier_name,
            'product_name' => $batch->variation?->product?->name,
            'variation_name' => $batch->variation?->name,
            'sale_unit' => $batch->variation?->sale_unit->value,
            'quantity_received' => $batch->quantity_received,
            'on_hand_quantity' => $batch->on_hand_quantity,
            'usable_on_hand' => $batch->usableOnHand(),
            'status' => $batch->status->value,
            'status_label' => $batch->status->label(),
            'received_at' => $batch->received_at?->toIso8601String(),
            'expires_at' => $batch->expires_at?->toDateString(),
            'processed_at' => $batch->processed_at?->toDateString(),
            'frozen_at' => $batch->frozen_at?->toDateString(),
            'received_by' => $batch->receiver?->name,
            'location' => $batch->location?->name,
            'movements_count' => $batch->movements_count ?? 0,
            'notes' => $batch->notes,
        ];
    }
}
