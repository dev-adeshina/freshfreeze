<?php

namespace App\Domains\Delivery\Models;

use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Order\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryAssignmentHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'delivery_assignment_id',
        'order_id',
        'actor_id',
        'from_rider_id',
        'to_rider_id',
        'event',
        'from_status',
        'to_status',
        'estimated_delivery_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => DeliveryStatus::class,
            'to_status' => DeliveryStatus::class,
            'estimated_delivery_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<DeliveryAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(DeliveryAssignment::class, 'delivery_assignment_id');
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<Rider, $this>
     */
    public function previousRider(): BelongsTo
    {
        return $this->belongsTo(Rider::class, 'from_rider_id');
    }

    /**
     * @return BelongsTo<Rider, $this>
     */
    public function rider(): BelongsTo
    {
        return $this->belongsTo(Rider::class, 'to_rider_id');
    }
}
