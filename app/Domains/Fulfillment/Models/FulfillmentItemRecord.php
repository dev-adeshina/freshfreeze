<?php

namespace App\Domains\Fulfillment\Models;

use App\Domains\Order\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_item_id
 * @property int|null $picked_by
 * @property Carbon|null $picked_at
 * @property int|null $packed_by
 * @property Carbon|null $packed_at
 */
class FulfillmentItemRecord extends Model
{
    protected $fillable = [
        'order_item_id',
        'picked_by',
        'picked_at',
        'packed_by',
        'packed_at',
    ];

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function picker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'picked_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function packer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'packed_by');
    }

    /**
     * @return HasMany<FulfillmentMeasurement, $this>
     */
    public function measurements(): HasMany
    {
        return $this->hasMany(FulfillmentMeasurement::class);
    }
}
