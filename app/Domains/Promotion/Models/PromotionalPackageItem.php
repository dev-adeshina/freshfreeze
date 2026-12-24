<?php

namespace App\Domains\Promotion\Models;

use App\Domains\Catalog\Models\ProductVariation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $promotional_package_id
 * @property int $product_variation_id
 * @property string $quantity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PromotionalPackageItem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'promotional_package_id',
        'product_variation_id',
        'quantity',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<PromotionalPackage, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(PromotionalPackage::class, 'promotional_package_id');
    }

    /**
     * @return BelongsTo<ProductVariation, $this>
     */
    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'product_variation_id');
    }
}
