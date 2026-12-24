<?php

namespace App\Domains\Loyalty\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyReward extends Model
{
    protected $table = 'loyalty_rewards';

    protected $fillable = ['customer_id', 'reward_type', 'status', 'issued_at', 'redeemed_at', 'redeemed_by'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'redeemed_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function redeemedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }
}
