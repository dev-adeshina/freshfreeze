<?php

namespace App\Http\Controllers\Admin\Promotion;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Promotion\Actions\SavePromotionalPackage;
use App\Domains\Promotion\Enums\PackageDiscountType;
use App\Domains\Promotion\Enums\PromotionalPackageStatus;
use App\Domains\Promotion\Models\PromotionalPackage;
use App\Domains\Promotion\Queries\ListAdminPromotionalPackages;
use App\Http\Requests\Promotion\StorePromotionalPackageRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PromotionalPackageController
{
    public function index(Request $request, ListAdminPromotionalPackages $listAdminPromotionalPackages): Response
    {
        $variations = ProductVariation::query()
            ->with('product.category')
            ->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->where('is_published', true)->whereHas('category', fn ($category) => $category->where('is_active', true)))
            ->orderBy('id')
            ->get(['id', 'product_id', 'name', 'sale_unit'])
            ->map(fn (ProductVariation $variation): array => [
                'id' => $variation->id,
                'product_name' => $variation->product?->name ?? '',
                'name' => $variation->name,
                'sale_unit' => $variation->sale_unit->value,
            ])->values()->all();

        return Inertia::render('admin/PromotionalPackages', [
            'packages' => $listAdminPromotionalPackages->handle(),
            'variations' => $variations,
            'statusOptions' => array_map(
                fn (PromotionalPackageStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                PromotionalPackageStatus::cases(),
            ),
            'discountTypeOptions' => array_map(
                fn (PackageDiscountType $type): array => ['value' => $type->value, 'label' => $type->label()],
                PackageDiscountType::cases(),
            ),
            'canManagePackages' => $request->user('staff')?->hasPermission('promotions.manage') ?? false,
        ]);
    }

    public function store(StorePromotionalPackageRequest $request, SavePromotionalPackage $savePromotionalPackage): RedirectResponse
    {
        $savePromotionalPackage->handle($request->user('staff'), $request->validated());

        return redirect()->route('admin.packages.index')->with('status', 'Promotional package created.');
    }

    public function update(
        StorePromotionalPackageRequest $request,
        PromotionalPackage $package,
        SavePromotionalPackage $savePromotionalPackage,
    ): RedirectResponse {
        $savePromotionalPackage->handle($request->user('staff'), $request->validated(), $package);

        return redirect()->route('admin.packages.index')->with('status', 'Promotional package updated.');
    }
}
