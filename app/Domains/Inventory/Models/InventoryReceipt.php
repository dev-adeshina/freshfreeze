<?php

namespace App\Domains\Inventory\Models;

use App\Models\User;
use Database\Factories\InventoryReceiptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $inventory_location_id
 * @property string $reference
 * @property string $supplier_name
 * @property Carbon $received_at
 * @property string|null $notes
 * @property int|null $received_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class InventoryReceipt extends Model
{
    /** @use HasFactory<InventoryReceiptFactory> */
    use HasFactory;

    protected static function newFactory(): InventoryReceiptFactory
    {
        return InventoryReceiptFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'inventory_location_id',
        'reference',
        'supplier_name',
        'received_at',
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
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * @return HasMany<InventoryBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }
}
