<?php

namespace App\Domains\Loyalty\Models;

use App\Domains\Order\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyQualifyingOrder extends Model
{
    protected $table = 'loyalty_qualifying_orders';

    protected $fillable = ['customer_id', 'order_id', 'qualified_at'];

    protected function casts(): array
    {
        return ['qualified_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
