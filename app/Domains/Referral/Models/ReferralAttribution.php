<?php

namespace App\Domains\Referral\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralAttribution extends Model
{
    protected $table = 'referral_attributions';

    protected $fillable = ['referred_customer_id', 'referrer_customer_id', 'code', 'attributed_at'];

    protected function casts(): array
    {
        return ['attributed_at' => 'datetime'];
    }

    public function referredCustomer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_customer_id');
    }

    public function referrerCustomer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_customer_id');
    }
}
