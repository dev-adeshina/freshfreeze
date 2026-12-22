<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Models\User;
use Database\Factories\InventoryBatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $inventory_receipt_id
 * @property int $inventory_location_id
 * @property int $product_variation_id
 * @property string $batch_code
 * @property string $supplier_name
 * @property Carbon $received_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $processed_at
 * @property Carbon|null $frozen_at
 * @property string $quantity_received
 * @property string $on_hand_quantity
 * @property InventoryBatchStatus $status
 * @property string|null $notes
 * @property int|null $received_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class InventoryBatch extends Model
{
    /** @use HasFactory<InventoryBatchFactory> */
    use HasFactory;

    protected static function newFactory(): InventoryBatchFactory
    {
        return InventoryBatchFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'inventory_receipt_id',
        'inventory_location_id',
        'product_variation_id',
        'batch_code',
        'supplier_name',
        'received_at',
        'expires_at',
        'processed_at',
        'frozen_at',
        'quantity_received',
        'on_hand_quantity',
        'status',
        'notes',
        'received_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'expires_at' => 'date',
            'processed_at' => 'date',
            'frozen_at' => 'date',
            'quantity_received' => 'decimal:2',
            'on_hand_quantity' => 'decimal:2',
            'status' => InventoryBatchStatus::class,
        ];
    }

    /**
     * @return BelongsTo<InventoryReceipt, $this>
     */
    public function receipt(): BelongsTo
    {
        return $this->belongsTo(InventoryReceipt::class, 'inventory_receipt_id');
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
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * @return HasMany<InventoryMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function usableOnHand(): string
    {
        if (! $this->status->isUsable()) {
            return '0.00';
        }

        if ($this->expires_at !== null && $this->expires_at->isPast() && ! $this->expires_at->isToday()) {
            return '0.00';
        }

        return $this->on_hand_quantity;
    }
}
