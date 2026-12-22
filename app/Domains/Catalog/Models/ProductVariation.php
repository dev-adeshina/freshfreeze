<?php

namespace App\Domains\Catalog\Models;

use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryReservation;
use App\Domains\Pricing\Models\ProductPrice;
use Database\Factories\ProductVariationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_id
 * @property string $name
 * @property string $slug
 * @property ProductSaleUnit $sale_unit
 * @property string $min_quantity
 * @property string|null $max_quantity
 * @property string $step_quantity
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProductPrice|null $price
 */
class ProductVariation extends Model
{
    /** @use HasFactory<ProductVariationFactory> */
    use HasFactory;

    protected static function newFactory(): ProductVariationFactory
    {
        return ProductVariationFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'name',
        'slug',
        'sale_unit',
        'min_quantity',
        'max_quantity',
        'step_quantity',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_unit' => ProductSaleUnit::class,
            'min_quantity' => 'decimal:2',
            'max_quantity' => 'decimal:2',
            'step_quantity' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasOne<ProductPrice, $this>
     */
    public function price(): HasOne
    {
        return $this->hasOne(ProductPrice::class, 'product_variation_id');
    }

    /**
     * @return HasMany<InventoryBatch, $this>
     */
    public function inventoryBatches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class, 'product_variation_id');
    }

    /**
     * @return HasMany<InventoryReservation, $this>
     */
    public function inventoryReservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class, 'product_variation_id');
    }
}
