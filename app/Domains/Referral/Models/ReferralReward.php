<?php

namespace App\Domains\Referral\Models;

use App\Domains\Order\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralReward extends Model
{
    protected $table = 'referral_rewards';

    protected $fillable = ['referrer_customer_id', 'referred_customer_id', 'qualifying_order_id', 'amount_kobo', 'status', 'issued_at', 'redeemed_at', 'redeemed_order_id'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'redeemed_at' => 'datetime'];
    }

    public function referrerCustomer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_customer_id');
    }

    public function referredCustomer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_customer_id');
    }

    public function qualifyingOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'qualifying_order_id');
    }

    public function redeemedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'redeemed_order_id');
    }
}
