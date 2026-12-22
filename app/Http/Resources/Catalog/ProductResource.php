<?php

namespace App\Http\Resources\Catalog;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Catalog\Support\MediaReference;
use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Domains\Pricing\Support\KoboMoney;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn (): ?array => (new ProductCategoryResource($this->category))->resolve()),
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            // Storage condition describes handling only; it is not a freshness or quality claim.
            'storage_condition' => $this->storage_condition->value,
            'storage_condition_label' => $this->storage_condition->label(),
            'is_published' => $this->is_published,
            'is_pre_order_eligible' => $this->is_pre_order_eligible,
            'image_disk' => $this->image_disk,
            'image_path' => $this->image_path,
            'image_url' => MediaReference::resolveUrl($this->image_disk, $this->image_path),
            'sort_order' => $this->sort_order,
            'variations' => $this->whenLoaded('variations', function (): array {
                $availability = app(ListInventoryAvailability::class)->handle($this->variations->modelKeys());

                return $this->variations
                    ->map(fn (ProductVariation $variation): array => (new ProductVariationResource($variation))
                        ->withAvailability($availability[$variation->id] ?? [
                            'usable_on_hand' => '0.00',
                            'reserved_quantity' => '0.00',
                            'available_quantity' => '0.00',
                            'in_stock' => false,
                        ])
                        ->resolve())
                    ->values()
                    ->all();
            }),
            'lowest_price' => $this->whenLoaded('variations', function (): ?array {
                $lowest = $this->variations
                    ->map(fn (ProductVariation $variation): ?int => $variation->price?->price_kobo)
                    ->filter()
                    ->min();

                return $lowest !== null ? [
                    'price_kobo' => (int) $lowest,
                    'currency' => KoboMoney::CURRENCY,
                    'formatted' => KoboMoney::format((int) $lowest),
                ] : null;
            }),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
