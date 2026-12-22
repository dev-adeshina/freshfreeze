<?php

namespace App\Http\Resources\Catalog;

use App\Domains\Catalog\Models\ProductVariation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductVariation */
class ProductVariationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sale_unit' => $this->sale_unit->value,
            'sale_unit_label' => $this->sale_unit->label(),
            'min_quantity' => $this->min_quantity,
            'max_quantity' => $this->max_quantity,
            'step_quantity' => $this->step_quantity,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
