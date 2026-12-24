<?php

namespace App\Domains\Promotion\Models;

use App\Domains\Order\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $promotional_package_id
 * @property string $package_name
 * @property string $package_slug
 * @property int $package_quantity
 * @property int $regular_unit_price_kobo
 * @property int $discount_per_unit_kobo
 * @property int $unit_price_kobo
 * @property int $discount_kobo
 * @property int $line_total_kobo
 * @property array<string, mixed> $contents_snapshot
 * @property string $currency
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class OrderPackage extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'order_id',
        'promotional_package_id',
        'package_name',
        'package_slug',
        'package_quantity',
        'regular_unit_price_kobo',
        'discount_per_unit_kobo',
        'unit_price_kobo',
        'discount_kobo',
        'line_total_kobo',
        'contents_snapshot',
        'currency',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'package_quantity' => 'integer',
            'regular_unit_price_kobo' => 'integer',
            'discount_per_unit_kobo' => 'integer',
            'unit_price_kobo' => 'integer',
            'discount_kobo' => 'integer',
            'line_total_kobo' => 'integer',
            'contents_snapshot' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<PromotionalPackage, $this>
     */
    public function sourcePackage(): BelongsTo
    {
        return $this->belongsTo(PromotionalPackage::class, 'promotional_package_id');
    }
}
