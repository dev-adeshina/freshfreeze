<?php

namespace App\Domains\Realtime\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class StaffNotificationRealtimeUpdated implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;

    public bool $afterCommit = true;

    public function __construct(public readonly int $staffUserId) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('staff.'.$this->staffUserId.'.notifications')];
    }

    /**
     * @return array{staff_user_id:int}
     */
    public function broadcastWith(): array
    {
        return ['staff_user_id' => $this->staffUserId];
    }

    public function broadcastAs(): string
    {
        return 'notification.updated';
    }
}
