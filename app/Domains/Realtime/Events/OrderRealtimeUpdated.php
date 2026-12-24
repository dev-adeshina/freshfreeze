<?php

namespace App\Domains\Realtime\Events;

use App\Domains\Order\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class OrderRealtimeUpdated implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;

    public bool $afterCommit = true;

    public function __construct(public readonly int $orderId) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('staff.operations')];

        $customerId = Order::query()->whereKey($this->orderId)->value('customer_id');

        if (is_numeric($customerId)) {
            $channels[] = new PrivateChannel('customers.'.((int) $customerId).'.orders');
        }

        return $channels;
    }

    /**
     * @return array{order_id:int}
     */
    public function broadcastWith(): array
    {
        return ['order_id' => $this->orderId];
    }

    public function broadcastAs(): string
    {
        return 'order.updated';
    }
}
