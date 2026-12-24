<?php

namespace App\Domains\Promotion\Models;

use App\Domains\Promotion\Enums\PackageDiscountType;
use App\Domains\Promotion\Enums\PromotionalPackageStatus;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property PromotionalPackageStatus $status
 * @property Carbon|null $publish_starts_at
 * @property Carbon|null $publish_ends_at
 * @property PackageDiscountType $discount_type
 * @property string $discount_value
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PromotionalPackage extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
        'publish_starts_at',
        'publish_ends_at',
        'discount_type',
        'discount_value',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PromotionalPackageStatus::class,
            'discount_type' => PackageDiscountType::class,
            'publish_starts_at' => 'datetime',
            'publish_ends_at' => 'datetime',
            'discount_value' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<PromotionalPackageItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PromotionalPackageItem::class, 'promotional_package_id')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isPubliclyAvailable(?CarbonInterface $at = null): bool
    {
        if ($this->status !== PromotionalPackageStatus::Published) {
            return false;
        }

        $at ??= now();

        if ($this->publish_starts_at !== null && $at->lessThan($this->publish_starts_at)) {
            return false;
        }

        return ! ($this->publish_ends_at !== null && $at->greaterThan($this->publish_ends_at));
    }
}
