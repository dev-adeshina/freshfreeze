<?php

namespace App\Http\Resources\Catalog;

use App\Domains\Catalog\Models\ProductVariation;
use App\Http\Resources\Pricing\ProductPriceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductVariation */
class ProductVariationResource extends JsonResource
{
    /**
     * @var array{usable_on_hand: string, reserved_quantity: string, available_quantity: string, in_stock: bool}|null
     */
    private ?array $availability = null;

    /**
     * @param  array{usable_on_hand: string, reserved_quantity: string, available_quantity: string, in_stock: bool}  $availability
     */
    public function withAvailability(array $availability): self
    {
        $this->availability = $availability;

        return $this;
    }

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
            'price' => $this->whenLoaded('price', fn (): ?array => $this->price !== null ? (new ProductPriceResource($this->price))->resolve() : null),
            'usable_on_hand' => $this->when($this->availability !== null, fn (): string => $this->availability['usable_on_hand']),
            'reserved_quantity' => $this->when($this->availability !== null, fn (): string => $this->availability['reserved_quantity']),
            'available_quantity' => $this->when($this->availability !== null, fn (): string => $this->availability['available_quantity']),
            'in_stock' => $this->when($this->availability !== null, fn (): bool => $this->availability['in_stock']),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
