<?php

namespace App\Domains\Cart\Actions;

use App\Domains\Order\Models\Order;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ReorderFromOrder
{
    public function __construct(private readonly AddCartItem $addCartItem) {}

    /**
     * @return array{added: list<array>, skipped: list<array>}
     */
    public function handle(User $customer, Order $order): array
    {
        if ($order->customer_id !== $customer->id) {
            throw ValidationException::withMessages(['order' => 'Order not found.'])->status(404);
        }

        $added = [];
        $skipped = [];

        foreach ($order->items as $item) {
            $variation = $item->variation ?? null;
            if ($variation === null || ! $variation->is_active || ! $variation->product?->is_published) {
                $skipped[] = ['order_item_id' => $item->id, 'reason' => 'Product or variation no longer available.'];

                continue;
            }
            try {
                $this->addCartItem->handle($customer, $variation->id, $item->requested_quantity);
                $added[] = ['order_item_id' => $item->id, 'variation_id' => $variation->id];
            } catch (\Throwable $e) {
                $skipped[] = ['order_item_id' => $item->id, 'reason' => $e->getMessage()];
            }
        }

        return ['added' => $added, 'skipped' => $skipped];
    }
}
