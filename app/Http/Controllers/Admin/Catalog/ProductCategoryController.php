<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Domains\Catalog\Actions\CreateProductCategory;
use App\Domains\Catalog\Actions\RecordCatalogAudit;
use App\Domains\Catalog\Actions\UpdateProductCategory;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Queries\ListProductCategories;
use App\Http\Requests\Admin\StoreProductCategoryRequest;
use App\Http\Requests\Admin\UpdateProductCategoryRequest;
use App\Http\Resources\Catalog\ProductCategoryResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductCategoryController
{
    public function index(Request $request, ListProductCategories $listProductCategories): Response
    {
        return Inertia::render('admin/Categories', [
            'categories' => ProductCategoryResource::collection($listProductCategories->handle())->resolve(),
            'canManageCatalog' => $request->user('staff')?->hasPermission('catalog.manage') ?? false,
            'flash' => ['status' => $request->session()->pull('status')],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('admin/CategoryForm', [
            ...$this->formOptions($request),
            'category' => null,
        ]);
    }

    public function store(
        StoreProductCategoryRequest $request,
        CreateProductCategory $createProductCategory,
        RecordCatalogAudit $recordCatalogAudit,
    ): RedirectResponse {
        $category = $createProductCategory->handle(
            $request->user('staff'),
            $request->validated(),
            $recordCatalogAudit,
        );

        return redirect()->route('admin.categories.edit', $category)
            ->with('status', 'Category created.');
    }

    public function edit(Request $request, ProductCategory $category): Response
    {
        return Inertia::render('admin/CategoryForm', [
            ...$this->formOptions($request),
            'category' => (new ProductCategoryResource($category))->resolve(),
        ]);
    }

    public function update(
        UpdateProductCategoryRequest $request,
        ProductCategory $category,
        UpdateProductCategory $updateProductCategory,
        RecordCatalogAudit $recordCatalogAudit,
    ): RedirectResponse {
        $updateProductCategory->handle(
            $request->user('staff'),
            $category,
            $request->validated(),
            $recordCatalogAudit,
        );

        return redirect()->route('admin.categories.index')
            ->with('status', 'Category updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Request $request): array
    {
        return [
            'canManageCatalog' => $request->user('staff')?->hasPermission('catalog.manage') ?? false,
            'flash' => ['status' => $request->session()->pull('status')],
        ];
    }
}
