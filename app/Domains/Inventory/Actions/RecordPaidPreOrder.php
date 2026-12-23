<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Inventory\Models\PreOrder;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPaidPreOrder
{
    /**
     * Move a pre-order into the outstanding FIFO queue once its payment is verified.
     */
    public function handle(PreOrder $preOrder, CarbonInterface $paidAt): PreOrder
    {
        $paidAt = Carbon::instance($paidAt);

        if ($paidAt->greaterThan(now())) {
            throw ValidationException::withMessages(['paid_at' => 'The verified paid timestamp cannot be in the future.']);
        }

        return DB::transaction(function () use ($preOrder, $paidAt): PreOrder {
            $locked = PreOrder::query()
                ->whereKey($preOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isEligibleForQueue()) {
                return $locked;
            }

            if ($locked->status !== PreOrderStatus::AwaitingPayment) {
                throw ValidationException::withMessages([
                    'pre_order' => 'Only an unpaid pre-order can enter the paid queue.',
                ]);
            }

            $locked->forceFill([
                'status' => PreOrderStatus::AwaitingStock,
                'paid_at' => $paidAt,
            ])->save();

            return $locked->refresh();
        });
    }
}
