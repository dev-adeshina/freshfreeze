<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Inventory\Enums\PreOrderReleaseOutcome;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $pre_order_id
 * @property int|null $recorded_by
 * @property string $requested_quantity
 * @property string $usable_on_hand
 * @property string $reserved_quantity
 * @property string $available_quantity
 * @property PreOrderReleaseOutcome $outcome
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PreOrderReleaseAudit extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'pre_order_id',
        'recorded_by',
        'requested_quantity',
        'usable_on_hand',
        'reserved_quantity',
        'available_quantity',
        'outcome',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_quantity' => 'decimal:2',
            'usable_on_hand' => 'decimal:2',
            'reserved_quantity' => 'decimal:2',
            'available_quantity' => 'decimal:2',
            'outcome' => PreOrderReleaseOutcome::class,
            'recorded_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PreOrder, $this>
     */
    public function preOrder(): BelongsTo
    {
        return $this->belongsTo(PreOrder::class, 'pre_order_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
