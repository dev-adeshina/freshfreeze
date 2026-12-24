<?php

namespace App\Domains\Delivery\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class RiderAssigned implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly int $deliveryAssignmentId) {}
}
