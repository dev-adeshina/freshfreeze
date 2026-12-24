<?php

namespace App\Domains\Catalog\Models;

use App\Domains\Catalog\Enums\ProductStorageCondition;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property ProductStorageCondition $storage_condition
 * @property bool $is_published
 * @property bool $is_pre_order_eligible
 * @property string|null $image_disk
 * @property string|null $image_path
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }

    /** @var list<string> */
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'storage_condition',
        'is_published',
        'is_pre_order_eligible',
        'image_disk',
        'image_path',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'storage_condition' => ProductStorageCondition::class,
            'is_published' => 'boolean',
            'is_pre_order_eligible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    /**
     * @return HasMany<ProductVariation, $this>
     */
    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class);
    }

    /**
     * @return MorphMany<CatalogAudit, $this>
     */
    public function catalogAudits(): MorphMany
    {
        return $this->morphMany(CatalogAudit::class, 'subject');
    }

    /**
     * @return HasMany<ProductRecommendation, $this>
     */
    public function recommendations(): HasMany
    {
        return $this->hasMany(ProductRecommendation::class, 'base_product_id')->orderBy('sort_order')->orderBy('id');
    }
}
