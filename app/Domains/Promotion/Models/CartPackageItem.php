<?php

namespace App\Domains\Promotion\Models;

use App\Domains\Cart\Models\Cart;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cart_id
 * @property int $promotional_package_id
 * @property int $package_quantity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CartPackageItem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'cart_id',
        'promotional_package_id',
        'package_quantity',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'package_quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * @return BelongsTo<PromotionalPackage, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(PromotionalPackage::class, 'promotional_package_id');
    }
}
