<?php

namespace App\Domains\Inventory\Enums;

enum InventoryMovementType: string
{
    case Received = 'received';
    case AdjustmentIncrease = 'adjustment_increase';
    case AdjustmentDecrease = 'adjustment_decrease';
    case Damaged = 'damaged';
    case Expired = 'expired';
    case ReservationConfirmed = 'reservation_confirmed';
    case PreOrderReleased = 'pre_order_released';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::AdjustmentIncrease => 'Adjustment (increase)',
            self::AdjustmentDecrease => 'Adjustment (decrease)',
            self::Damaged => 'Damaged / spoiled',
            self::Expired => 'Expired',
            self::ReservationConfirmed => 'Reservation confirmed',
            self::PreOrderReleased => 'Pre-order released',
        };
    }

    public function direction(): int
    {
        return match ($this) {
            self::Received, self::AdjustmentIncrease => 1,
            self::AdjustmentDecrease,
            self::Damaged,
            self::Expired,
            self::ReservationConfirmed,
            self::PreOrderReleased => -1,
        };
    }

    public function reducesUsableStock(): bool
    {
        return $this->direction() === -1;
    }

    public function isManualAdjustment(): bool
    {
        return match ($this) {
            self::AdjustmentIncrease,
            self::AdjustmentDecrease,
            self::Damaged,
            self::Expired => true,
            self::Received,
            self::ReservationConfirmed,
            self::PreOrderReleased => false,
        };
    }
}
