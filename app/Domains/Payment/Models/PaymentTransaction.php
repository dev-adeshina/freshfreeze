<?php

namespace App\Domains\Payment\Models;

use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Models\User;
use Database\Factories\PaymentTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property int $customer_id
 * @property PaymentProvider $provider
 * @property string $provider_reference
 * @property string|null $idempotency_key
 * @property int $amount_kobo
 * @property string $currency
 * @property PaymentStatus $status
 * @property string|null $customer_reference
 * @property array<string, mixed>|null $instructions
 * @property string|null $failure_reason
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PaymentTransaction extends Model
{
    /** @use HasFactory<PaymentTransactionFactory> */
    use HasFactory;

    protected static function newFactory(): PaymentTransactionFactory
    {
        return PaymentTransactionFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'order_id',
        'customer_id',
        'provider_reference',
        'idempotency_key',
        'amount_kobo',
        'currency',
        'customer_reference',
        'instructions',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => PaymentProvider::class,
            'status' => PaymentStatus::class,
            'amount_kobo' => 'integer',
            'instructions' => 'array',
            'verified_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasMany<PaymentTransactionAudit, $this>
     */
    public function audits(): HasMany
    {
        return $this->hasMany(PaymentTransactionAudit::class, 'payment_transaction_id');
    }

    public function belongsToCustomer(User $customer): bool
    {
        return $this->customer_id === $customer->id;
    }

    public function canTransitionTo(PaymentStatus $status): bool
    {
        return $this->status === PaymentStatus::Pending
            && in_array($status, [PaymentStatus::Success, PaymentStatus::Failed], true);
    }
}
