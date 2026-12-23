<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Models\User;
use Database\Factories\PreOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_variation_id
 * @property int|null $customer_id
 * @property string $customer_name
 * @property string $requested_quantity
 * @property PreOrderStatus $status
 * @property Carbon|null $paid_at
 * @property Carbon|null $released_at
 * @property int|null $released_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PreOrder extends Model
{
    /** @use HasFactory<PreOrderFactory> */
    use HasFactory;

    protected static function newFactory(): PreOrderFactory
    {
        return PreOrderFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'product_variation_id',
        'customer_id',
        'customer_name',
        'requested_quantity',
        'status',
        'paid_at',
        'released_at',
        'released_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_quantity' => 'decimal:2',
            'status' => PreOrderStatus::class,
            'paid_at' => 'datetime',
            'released_at' => 'datetime',
            'released_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ProductVariation, $this>
     */
    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'product_variation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    /**
     * @return HasMany<PreOrderReleaseAudit, $this>
     */
    public function releaseAudits(): HasMany
    {
        return $this->hasMany(PreOrderReleaseAudit::class, 'pre_order_id');
    }

    public function isEligibleForQueue(): bool
    {
        return $this->status === PreOrderStatus::AwaitingStock && $this->paid_at !== null;
    }
}
