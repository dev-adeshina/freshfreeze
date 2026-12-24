<?php

namespace App\Http\Resources\Catalog;

use App\Domains\Catalog\Models\ProductRecommendation;
use App\Domains\Catalog\Support\MediaReference;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductRecommendation */
class ProductRecommendationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'base_product_id' => $this->base_product_id,
            'recommended_product_id' => $this->recommended_product_id,
            'sort_order' => (int) $this->sort_order,
            'is_active' => (bool) $this->is_active,
            'recommended_product' => $this->whenLoaded('recommendedProduct', fn (): array => [
                'id' => $this->recommendedProduct->id,
                'name' => $this->recommendedProduct->name,
                'slug' => $this->recommendedProduct->slug,
                'is_published' => $this->recommendedProduct->is_published,
                'image_url' => MediaReference::resolveUrl($this->recommendedProduct->image_disk, $this->recommendedProduct->image_path),
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
