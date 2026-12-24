<?php

namespace App\Domains\Order\Models;

use App\Domains\Customer\Models\CustomerAddress;
use App\Domains\Delivery\Models\DeliveryAssignment;
use App\Domains\Order\Enums\OrderChannel;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Promotion\Models\OrderPackage;
use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $order_number
 * @property int $customer_id
 * @property OrderChannel $channel
 * @property OrderStatus $status
 * @property string $customer_name
 * @property string $customer_phone
 * @property string|null $customer_email
 * @property int|null $delivery_address_id
 * @property string $delivery_zone
 * @property string|null $delivery_window
 * @property string $delivery_street
 * @property string $delivery_city
 * @property string $delivery_state
 * @property string|null $delivery_landmark
 * @property string|null $delivery_notes
 * @property int $subtotal_kobo
 * @property int $discount_kobo
 * @property int $delivery_fee_kobo
 * @property int $total_kobo
 * @property string $currency
 * @property bool $is_pre_order
 * @property string|null $idempotency_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'order_number',
        'customer_id',
        'channel',
        'status',
        'customer_name',
        'customer_phone',
        'customer_email',
        'delivery_address_id',
        'delivery_zone',
        'delivery_window',
        'delivery_street',
        'delivery_city',
        'delivery_state',
        'delivery_landmark',
        'delivery_notes',
        'subtotal_kobo',
        'discount_kobo',
        'delivery_fee_kobo',
        'total_kobo',
        'currency',
        'is_pre_order',
        'idempotency_key',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => OrderChannel::class,
            'status' => OrderStatus::class,
            'subtotal_kobo' => 'integer',
            'discount_kobo' => 'integer',
            'delivery_fee_kobo' => 'integer',
            'total_kobo' => 'integer',
            'is_pre_order' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return BelongsTo<CustomerAddress, $this>
     */
    public function deliveryAddress(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class, 'delivery_address_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /**
     * @return HasMany<OrderPackage, $this>
     */
    public function packages(): HasMany
    {
        return $this->hasMany(OrderPackage::class, 'order_id')->orderBy('id');
    }

    /**
     * @return HasMany<PaymentTransaction, $this>
     */
    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class, 'order_id');
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderBy('id');
    }

    /**
     * @return HasMany<DeliveryAssignment, $this>
     */
    public function deliveryAssignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class);
    }

    /**
     * @return HasOne<DeliveryAssignment, $this>
     */
    public function currentDeliveryAssignment(): HasOne
    {
        return $this->hasOne(DeliveryAssignment::class)->where('is_current', true);
    }

    public function belongsToCustomer(User $customer): bool
    {
        return $this->customer_id === $customer->id;
    }
}
