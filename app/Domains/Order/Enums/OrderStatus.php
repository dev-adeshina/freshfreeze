<?php

namespace App\Domains\Order\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case PaymentConfirmed = 'payment_confirmed';
    case Accepted = 'accepted';
    case Picking = 'picking';
    case Weighing = 'weighing';
    case Packing = 'packing';
    case RiderAssigned = 'rider_assigned';
    case Dispatched = 'dispatched';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Awaiting payment',
            self::PaymentConfirmed => 'Payment confirmed',
            self::Accepted => 'Accepted',
            self::Picking => 'Picking',
            self::Weighing => 'Weighing',
            self::Packing => 'Packing',
            self::RiderAssigned => 'Rider assigned',
            self::Dispatched => 'Dispatched',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::PendingPayment => [self::PaymentConfirmed],
            self::PaymentConfirmed => [self::Accepted],
            self::Accepted => [self::Picking],
            self::Picking => [self::Weighing],
            self::Weighing => [self::Packing],
            self::Packing => [self::RiderAssigned],
            self::RiderAssigned => [self::Dispatched],
            self::Dispatched => [self::Delivered],
            self::Delivered, self::Cancelled => [],
        };
    }

    public function isBeforeDispatch(): bool
    {
        return ! in_array($this, [self::Dispatched, self::Delivered, self::Cancelled], true);
    }
}
