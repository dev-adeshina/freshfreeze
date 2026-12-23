<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Domains\Inventory\Actions\ReleasePreOrder;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Inventory\Models\PreOrder;
use App\Domains\Inventory\Models\PreOrderReleaseAudit;
use App\Domains\Inventory\Queries\ListOutstandingPreOrders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PreOrderController
{
    public function index(Request $request, ListOutstandingPreOrders $listOutstandingPreOrders): Response
    {
        $rows = $listOutstandingPreOrders->handle();
        $audits = PreOrderReleaseAudit::query()
            ->with(['preOrder.variation.product:id,name', 'recorder:id,name'])
            ->latest('id')
            ->limit(25)
            ->get();

        return Inertia::render('admin/PreOrders', [
            'preOrders' => array_map(fn (array $row): array => $this->preOrderPayload($row), $rows),
            'releaseAudits' => $audits->map(fn (PreOrderReleaseAudit $audit): array => [
                'id' => $audit->id,
                'pre_order_id' => $audit->pre_order_id,
                'customer_name' => $audit->preOrder?->customer_name,
                'product_name' => $audit->preOrder?->variation?->product?->name,
                'variation_name' => $audit->preOrder?->variation?->name,
                'recorded_by' => $audit->recorder?->name,
                'requested_quantity' => $audit->requested_quantity,
                'usable_on_hand' => $audit->usable_on_hand,
                'reserved_quantity' => $audit->reserved_quantity,
                'available_quantity' => $audit->available_quantity,
                'outcome' => $audit->outcome->value,
                'outcome_label' => $audit->outcome->label(),
                'created_at' => $audit->created_at?->toIso8601String(),
            ])->values()->all(),
            'canReleasePreOrders' => $request->user('staff')?->hasPermission('orders.release-preorder') ?? false,
            'flash' => ['status' => $request->session()->pull('status')],
        ]);
    }

    public function release(
        Request $request,
        PreOrder $preOrder,
        ReleasePreOrder $releasePreOrder,
    ): RedirectResponse {
        $releasePreOrder->handle($preOrder, $request->user('staff'));

        return redirect()->route('admin.pre-orders')
            ->with('status', 'Pre-order released.');
    }

    /**
     * @param  array{position: int, pre_order: PreOrder, requested_quantity: string, usable_on_hand: string, reserved_quantity: string, available_quantity: string, in_stock: bool, blocked_by_older_pre_order: bool, can_release: bool}  $row
     * @return array<string, mixed>
     */
    private function preOrderPayload(array $row): array
    {
        $preOrder = $row['pre_order'];

        return [
            'id' => $preOrder->id,
            'position' => $row['position'],
            'paid_at' => $preOrder->paid_at?->toIso8601String(),
            'customer_name' => $preOrder->customer_name,
            'product_name' => $preOrder->variation?->product?->name,
            'variation_name' => $preOrder->variation?->name,
            'sale_unit' => $preOrder->variation?->sale_unit->value,
            'requested_quantity' => $row['requested_quantity'],
            'usable_on_hand' => $row['usable_on_hand'],
            'reserved_quantity' => $row['reserved_quantity'],
            'available_quantity' => $row['available_quantity'],
            'status' => PreOrderStatus::AwaitingStock->value,
            'status_label' => PreOrderStatus::AwaitingStock->label(),
            'blocked_by_older_pre_order' => $row['blocked_by_older_pre_order'],
            'can_release' => $row['can_release'],
        ];
    }
}
