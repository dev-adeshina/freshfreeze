<?php

namespace App\Domains\Order\Models;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Fulfillment\Models\FulfillmentItemRecord;
use App\Domains\Inventory\Models\PreOrder;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property int $product_id
 * @property int $product_variation_id
 * @property int|null $pre_order_id
 * @property string $product_name
 * @property string $variation_name
 * @property string $sale_unit
 * @property string $requested_quantity
 * @property int $unit_price_kobo
 * @property int $discount_kobo
 * @property int $line_total_kobo
 * @property bool $is_pre_order
 * @property string $currency
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    protected static function newFactory(): OrderItemFactory
    {
        return OrderItemFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'order_id',
        'product_id',
        'product_variation_id',
        'pre_order_id',
        'product_name',
        'variation_name',
        'sale_unit',
        'requested_quantity',
        'unit_price_kobo',
        'discount_kobo',
        'line_total_kobo',
        'is_pre_order',
        'currency',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_quantity' => 'decimal:2',
            'unit_price_kobo' => 'integer',
            'discount_kobo' => 'integer',
            'line_total_kobo' => 'integer',
            'is_pre_order' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * @return BelongsTo<ProductVariation, $this>
     */
    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'product_variation_id');
    }

    /**
     * @return BelongsTo<PreOrder, $this>
     */
    public function preOrder(): BelongsTo
    {
        return $this->belongsTo(PreOrder::class, 'pre_order_id');
    }

    /**
     * @return HasOne<FulfillmentItemRecord, $this>
     */
    public function fulfillmentRecord(): HasOne
    {
        return $this->hasOne(FulfillmentItemRecord::class);
    }
}
