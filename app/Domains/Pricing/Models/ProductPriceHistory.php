<?php

namespace App\Domains\Pricing\Models;

use App\Domains\Catalog\Models\ProductVariation;
use App\Models\User;
use Database\Factories\ProductPriceHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Immutable record of a manual price change, in NGN kobo.
 *
 * @property int $id
 * @property int $product_variation_id
 * @property int|null $previous_price_kobo
 * @property int $new_price_kobo
 * @property Carbon $effective_at
 * @property int|null $actor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ProductPriceHistory extends Model
{
    /** @use HasFactory<ProductPriceHistoryFactory> */
    use HasFactory;

    protected static function newFactory(): ProductPriceHistoryFactory
    {
        return ProductPriceHistoryFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'product_variation_id',
        'previous_price_kobo',
        'new_price_kobo',
        'effective_at',
        'actor_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'previous_price_kobo' => 'integer',
            'new_price_kobo' => 'integer',
            'effective_at' => 'datetime',
            'actor_id' => 'integer',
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
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
