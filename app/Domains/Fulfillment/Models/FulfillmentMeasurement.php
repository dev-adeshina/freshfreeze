<?php

namespace App\Domains\Fulfillment\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $fulfillment_item_record_id
 * @property string $measured_quantity
 * @property int $recorded_by
 * @property Carbon|null $created_at
 */
class FulfillmentMeasurement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'measured_quantity',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'measured_quantity' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<FulfillmentItemRecord, $this>
     */
    public function fulfillmentItemRecord(): BelongsTo
    {
        return $this->belongsTo(FulfillmentItemRecord::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
