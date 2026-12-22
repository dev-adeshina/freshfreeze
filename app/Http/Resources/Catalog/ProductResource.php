<?php

namespace App\Http\Resources\Catalog;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Support\MediaReference;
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
            'category' => new ProductCategoryResource($this->whenLoaded('category')),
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
            'variations' => ProductVariationResource::collection($this->whenLoaded('variations')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
