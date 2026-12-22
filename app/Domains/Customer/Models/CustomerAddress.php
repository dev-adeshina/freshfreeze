<?php

namespace App\Domains\Customer\Models;

use App\Domains\Customer\Exceptions\AddressNotOwnedException;
use App\Models\User;
use Database\Factories\CustomerAddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $label
 * @property string $street
 * @property string $city
 * @property string $state
 * @property string $delivery_zone
 * @property string|null $landmark
 * @property string|null $notes
 * @property bool $is_default
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CustomerAddress extends Model
{
    /** @use HasFactory<CustomerAddressFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'label',
        'street',
        'city',
        'state',
        'delivery_zone',
        'landmark',
        'notes',
        'is_default',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assertOwnedBy(User $customer): void
    {
        if ($this->user_id !== $customer->id) {
            throw AddressNotOwnedException::forCustomer($this->id);
        }
    }
}
