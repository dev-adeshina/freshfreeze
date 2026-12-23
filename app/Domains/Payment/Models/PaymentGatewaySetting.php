<?php

namespace App\Domains\Payment\Models;

use App\Domains\Payment\Enums\PaymentProvider;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentGatewaySetting extends Model
{
    protected $fillable = [
        'active_gateway',
        'updated_by',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function provider(): PaymentProvider
    {
        return PaymentProvider::from($this->active_gateway);
    }
}
