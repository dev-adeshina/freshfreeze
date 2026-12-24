<?php

namespace App\Domains\Promotion\Actions;

use App\Domains\Catalog\Actions\RecordCatalogAudit;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Support\InventoryQuantity;
use App\Domains\Promotion\Enums\PackageDiscountType;
use App\Domains\Promotion\Enums\PromotionalPackageStatus;
use App\Domains\Promotion\Models\PromotionalPackage;
use App\Domains\Promotion\Models\PromotionalPackageItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Authoritative administrative package configuration: validates contents, discount,
 * publication window and records the acting staff member.
 */
class SavePromotionalPackage
{
    public function __construct(private readonly RecordCatalogAudit $recordCatalogAudit) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, array $attributes, ?PromotionalPackage $package = null): PromotionalPackage
    {
        if (! $actor->isStaff() || ! $actor->is_active || ! $actor->hasPermission('promotions.manage')) {
            throw new AuthorizationException('Only authorized staff can manage promotional packages.');
        }

        $validated = $this->validate($attributes, $package);
        $isUpdate = $package !== null;

        return DB::transaction(function () use ($actor, $validated, $package, $isUpdate): PromotionalPackage {
            $slug = $this->resolveSlug($validated['name'], $validated['slug'] ?? null, $package?->id);

            $values = [
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'status' => PromotionalPackageStatus::from($validated['status']),
                'publish_starts_at' => isset($validated['publish_starts_at'])
                    ? Carbon::parse($validated['publish_starts_at'])
                    : null,
                'publish_ends_at' => isset($validated['publish_ends_at'])
                    ? Carbon::parse($validated['publish_ends_at'])
                    : null,
                'discount_type' => PackageDiscountType::from($validated['discount_type']),
                'discount_value' => $validated['discount_value'],
                'updated_by' => $actor->id,
            ];

            if (! $isUpdate) {
                $values['created_by'] = $actor->id;
            }

            $saved = $isUpdate ? $package->fill($values) : new PromotionalPackage($values);
            $saved->save();

            $items = [];
            foreach ($validated['items'] as $item) {
                $quantity = InventoryQuantity::normalize($item['quantity'], 'items.quantity', allowZero: false);
                $variationId = (int) $item['product_variation_id'];

                if (isset($items[$variationId])) {
                    throw ValidationException::withMessages([
                        'items' => 'Each product variation can appear only once in a package.',
                    ]);
                }

                $variation = ProductVariation::query()
                    ->with('product.category')
                    ->find($variationId);

                $product = $variation?->product;

                if ($variation === null
                    || ! $variation->is_active
                    || $product === null
                    || $product->category === null
                    || ! $product->is_published
                    || ! $product->category->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Package items must reference active variations of published products.',
                    ]);
                }

                $items[$variationId] = [
                    'product_variation_id' => $variationId,
                    'quantity' => $quantity,
                ];
            }

            $saved->items()->delete();
            foreach ($items as $item) {
                PromotionalPackageItem::query()->create([
                    'promotional_package_id' => $saved->id,
                    ...$item,
                ]);
            }

            $this->recordCatalogAudit->handle(
                $actor,
                $isUpdate ? 'promotion.package.updated' : 'promotion.package.created',
                $saved,
                ['items' => array_values($items), 'status' => $saved->status->value],
            );

            return $saved->load('items.variation.product');
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function validate(array $attributes, ?PromotionalPackage $package): array
    {
        $discountType = is_string($attributes['discount_type'] ?? null)
            ? $attributes['discount_type']
            : PackageDiscountType::Percentage->value;

        $validated = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(PromotionalPackageStatus::values())],
            'publish_starts_at' => ['nullable', 'date'],
            'publish_ends_at' => ['nullable', 'date', 'after:publish_starts_at'],
            'discount_type' => ['required', Rule::in(PackageDiscountType::values())],
            'discount_value' => [
                'required',
                'numeric',
                'gt:0',
                'regex:/^\d+(\.\d{1,2})?$/',
                ...($discountType === PackageDiscountType::Percentage->value ? ['lte:100'] : []),
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variation_id' => ['required', 'integer', 'exists:product_variations,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ])->validate();

        if ($package !== null
            && isset($validated['slug'])
            && PromotionalPackage::query()->where('slug', $validated['slug'])->whereKeyNot($package->id)->exists()) {
            throw ValidationException::withMessages(['slug' => 'This package slug is already in use.']);
        }

        return $validated;
    }

    private function resolveSlug(string $name, ?string $slug, ?int $packageId): string
    {
        $base = $slug !== null && trim($slug) !== ''
            ? trim($slug)
            : Str::slug($name);

        if ($base === '') {
            throw ValidationException::withMessages(['name' => 'A valid package slug could not be generated.']);
        }

        $candidate = $base;
        $suffix = 2;

        while (PromotionalPackage::query()
            ->where('slug', $candidate)
            ->when($packageId !== null, fn ($query) => $query->whereKeyNot($packageId))
            ->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
