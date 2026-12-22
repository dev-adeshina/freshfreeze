<?php

namespace Database\Factories;

use App\Domains\Catalog\Enums\ProductStorageCondition;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true));

        return [
            'category_id' => ProductCategory::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'description' => fake()->optional()->sentence(),
            'storage_condition' => ProductStorageCondition::Frozen,
            'is_published' => false,
            'is_pre_order_eligible' => false,
            'image_disk' => null,
            'image_path' => null,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['is_published' => true]);
    }

    public function preOrderEligible(): static
    {
        return $this->state(fn (): array => ['is_pre_order_eligible' => true]);
    }
}
