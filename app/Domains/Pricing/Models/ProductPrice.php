<?php

namespace App\Domains\Pricing\Models;

use App\Domains\Catalog\Models\ProductVariation;
use App\Models\User;
use Database\Factories\ProductPriceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Current selling price for one catalogue variation, in NGN kobo.
 *
 * @property int $id
 * @property int $product_variation_id
 * @property int $price_kobo
 * @property Carbon $effective_at
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ProductPrice extends Model
{
    /** @use HasFactory<ProductPriceFactory> */
    use HasFactory;

    protected static function newFactory(): ProductPriceFactory
    {
        return ProductPriceFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'product_variation_id',
        'price_kobo',
        'effective_at',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_kobo' => 'integer',
            'effective_at' => 'datetime',
            'updated_by' => 'integer',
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
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany<ProductPriceHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ProductPriceHistory::class, 'product_variation_id', 'product_variation_id');
    }
}
