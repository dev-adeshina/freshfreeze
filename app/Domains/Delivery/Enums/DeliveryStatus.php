<?php

namespace App\Domains\Delivery\Enums;

enum DeliveryStatus: string
{
    case Assigned = 'assigned';
    case Dispatched = 'dispatched';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';

    /**
     * @return list<self>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::Assigned => [self::Dispatched],
            self::Dispatched => [self::OnTheWay],
            self::OnTheWay => [self::Delivered],
            self::Delivered => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Assigned => 'Rider assigned',
            self::Dispatched => 'Dispatched',
            self::OnTheWay => 'On the way',
            self::Delivered => 'Delivered',
        };
    }
}
