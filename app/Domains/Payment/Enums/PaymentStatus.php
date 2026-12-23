<?php

namespace App\Domains\Payment\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Success = 'success';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting verification',
            self::Success => 'Payment verified',
            self::Failed => 'Payment failed',
        };
    }
}
