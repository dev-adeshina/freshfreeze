<?php

namespace App\Domains\Delivery\Models;

use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Order\Models\Order;
use App\Models\User;
use Database\Factories\DeliveryAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryAssignment extends Model
{
    /** @use HasFactory<DeliveryAssignmentFactory> */
    use HasFactory;

    protected static function newFactory(): DeliveryAssignmentFactory
    {
        return DeliveryAssignmentFactory::new();
    }

    protected $fillable = [
        'order_id',
        'rider_id',
        'assigned_by',
        'status',
        'estimated_delivery_at',
        'dispatched_at',
        'on_the_way_at',
        'delivered_at',
        'is_current',
        'assigned_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeliveryStatus::class,
            'estimated_delivery_at' => 'immutable_datetime',
            'dispatched_at' => 'immutable_datetime',
            'on_the_way_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
            'is_current' => 'boolean',
            'assigned_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Rider, $this>
     */
    public function rider(): BelongsTo
    {
        return $this->belongsTo(Rider::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * @return HasMany<DeliveryAssignmentHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(DeliveryAssignmentHistory::class)->orderBy('id');
    }
}
