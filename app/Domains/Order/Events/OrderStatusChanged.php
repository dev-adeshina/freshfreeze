<?php

namespace App\Domains\Order\Events;

use App\Domains\Order\Enums\OrderStatus;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class OrderStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $orderId,
        public readonly OrderStatus $fromStatus,
        public readonly OrderStatus $toStatus,
    ) {}
}
