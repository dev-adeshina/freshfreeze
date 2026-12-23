<?php

namespace App\Domains\Payment\Models;

use App\Domains\Payment\Enums\PaymentStatus;
use App\Models\User;
use Database\Factories\PaymentTransactionAuditFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $payment_transaction_id
 * @property int|null $actor_id
 * @property string $event
 * @property PaymentStatus|null $from_status
 * @property PaymentStatus|null $to_status
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PaymentTransactionAudit extends Model
{
    /** @use HasFactory<PaymentTransactionAuditFactory> */
    use HasFactory;

    protected static function newFactory(): PaymentTransactionAuditFactory
    {
        return PaymentTransactionAuditFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'payment_transaction_id',
        'actor_id',
        'event',
        'from_status',
        'to_status',
        'metadata',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => PaymentStatus::class,
            'to_status' => PaymentStatus::class,
            'metadata' => 'array',
        ];
    }

    /**
     * @return BelongsTo<PaymentTransaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
