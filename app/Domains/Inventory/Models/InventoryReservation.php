<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryReservationStatus;
use App\Models\User;
use Database\Factories\InventoryReservationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $inventory_location_id
 * @property int $product_variation_id
 * @property string|null $checkout_key
 * @property string $quantity
 * @property InventoryReservationStatus $status
 * @property Carbon|null $expires_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $released_at
 * @property Carbon|null $expired_at
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property int|null $recorded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class InventoryReservation extends Model
{
    /** @use HasFactory<InventoryReservationFactory> */
    use HasFactory;

    protected static function newFactory(): InventoryReservationFactory
    {
        return InventoryReservationFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'inventory_location_id',
        'product_variation_id',
        'checkout_key',
        'quantity',
        'status',
        'expires_at',
        'confirmed_at',
        'released_at',
        'expired_at',
        'reference_type',
        'reference_id',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'status' => InventoryReservationStatus::class,
            'expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'released_at' => 'datetime',
            'expired_at' => 'datetime',
            'reference_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<InventoryLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'inventory_location_id');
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
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function holdsStock(): bool
    {
        return $this->status === InventoryReservationStatus::Active
            && ($this->expires_at === null || $this->expires_at->greaterThan(now()));
    }
}
