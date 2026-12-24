<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Domains\Catalog\Actions\CreateProduct;
use App\Domains\Catalog\Actions\RecordCatalogAudit;
use App\Domains\Catalog\Actions\SetProductPublicationStatus;
use App\Domains\Catalog\Actions\SyncProductVariations;
use App\Domains\Catalog\Actions\UpdateProduct;
use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Enums\ProductStorageCondition;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Queries\ListAdminProducts;
use App\Domains\Catalog\Queries\ListProductCategories;
use App\Domains\Pricing\Queries\ListProductPriceHistory;
use App\Domains\Pricing\Support\KoboMoney;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Resources\Catalog\ProductCategoryResource;
use App\Http\Resources\Catalog\ProductRecommendationResource;
use App\Http\Resources\Catalog\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController
{
    public function index(Request $request, ListAdminProducts $listAdminProducts, ListProductCategories $listProductCategories): Response
    {
        $search = $request->string('q')->toString() ?: null;
        $status = $request->string('status')->toString() ?: null;
        $products = $listAdminProducts->handle($search, $status);

        return Inertia::render('admin/Products', [
            'products' => ProductResource::collection($products)->resolve(),
            'categories' => ProductCategoryResource::collection($listProductCategories->handle())->resolve(),
            'filters' => ['q' => $search, 'status' => $status],
            'canManageCatalog' => $request->user('staff')?->hasPermission('catalog.manage') ?? false,
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
            ],
            'flash' => ['status' => $request->session()->pull('status')],
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $search = $request->string('q')->toString() ?: null;

        $products = Product::query()
            ->where('is_published', true)
            ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'slug'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
            ]);

        return response()->json($products);
    }

    public function create(Request $request, ListProductCategories $listProductCategories): Response
    {
        return Inertia::render('admin/ProductForm', [
            ...$this->formOptions($request, $listProductCategories),
            'product' => null,
        ]);
    }

    public function store(
        StoreProductRequest $request,
        CreateProduct $createProduct,
        SyncProductVariations $syncProductVariations,
        RecordCatalogAudit $recordCatalogAudit,
    ): RedirectResponse {
        $product = $createProduct->handle(
            $request->user('staff'),
            $request->validated(),
            $syncProductVariations,
            $recordCatalogAudit,
        );

        return redirect()->route('admin.products.show', $product)
            ->with('status', 'Product created.');
    }

    public function show(Request $request, Product $product, ListProductPriceHistory $listProductPriceHistory): Response
    {
        $product->load(['category', 'variations.price', 'catalogAudits.user', 'recommendations.recommendedProduct']);
        $priceHistories = $listProductPriceHistory->handle($product);

        return Inertia::render('admin/ProductDetail', [
            'product' => (new ProductResource($product))->resolve(),
            'recommendations' => ProductRecommendationResource::collection($product->recommendations)->resolve(),
            'audits' => $product->catalogAudits->map(fn ($audit): array => [
                'id' => $audit->id,
                'event' => $audit->event,
                'actor' => $audit->user?->name,
                'created_at' => $audit->created_at?->toIso8601String(),
                'metadata' => $audit->metadata,
            ])->all(),
            'priceHistories' => $priceHistories->map(fn ($history): array => [
                'id' => $history->id,
                'variation_id' => $history->product_variation_id,
                'variation_name' => $history->variation?->name,
                'previous_price_kobo' => $history->previous_price_kobo,
                'previous_price_formatted' => $history->previous_price_kobo !== null ? KoboMoney::format($history->previous_price_kobo) : null,
                'new_price_kobo' => $history->new_price_kobo,
                'new_price_formatted' => KoboMoney::format($history->new_price_kobo),
                'actor' => $history->actor?->name,
                'effective_at' => $history->effective_at?->toIso8601String(),
            ])->all(),
            'canManageCatalog' => $request->user('staff')?->hasPermission('catalog.manage') ?? false,
            'canManagePricing' => $request->user('staff')?->hasPermission('pricing.manage') ?? false,
            'flash' => ['status' => $request->session()->pull('status')],
        ]);
    }

    public function edit(Request $request, Product $product, ListProductCategories $listProductCategories): Response
    {
        $product->load(['category', 'variations.price']);

        return Inertia::render('admin/ProductForm', [
            ...$this->formOptions($request, $listProductCategories),
            'product' => (new ProductResource($product))->resolve(),
        ]);
    }

    public function update(
        UpdateProductRequest $request,
        Product $product,
        UpdateProduct $updateProduct,
        SyncProductVariations $syncProductVariations,
        RecordCatalogAudit $recordCatalogAudit,
    ): RedirectResponse {
        $updateProduct->handle(
            $request->user('staff'),
            $product,
            $request->validated(),
            $syncProductVariations,
            $recordCatalogAudit,
        );

        return redirect()->route('admin.products.show', $product)
            ->with('status', 'Product updated.');
    }

    public function publish(
        Request $request,
        Product $product,
        SetProductPublicationStatus $setProductPublicationStatus,
        RecordCatalogAudit $recordCatalogAudit,
    ): RedirectResponse {
        $setProductPublicationStatus->handle(
            $request->user('staff'),
            $product,
            true,
            $recordCatalogAudit,
        );

        return back()->with('status', 'Product published.');
    }

    public function unpublish(
        Request $request,
        Product $product,
        SetProductPublicationStatus $setProductPublicationStatus,
        RecordCatalogAudit $recordCatalogAudit,
    ): RedirectResponse {
        $setProductPublicationStatus->handle(
            $request->user('staff'),
            $product,
            false,
            $recordCatalogAudit,
        );

        return back()->with('status', 'Product unpublished.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Request $request, ListProductCategories $listProductCategories): array
    {
        return [
            'categories' => ProductCategoryResource::collection($listProductCategories->handle(onlyActive: true))->resolve(),
            'storageConditions' => array_map(
                fn (ProductStorageCondition $condition): array => [
                    'value' => $condition->value,
                    'label' => $condition->label(),
                ],
                ProductStorageCondition::cases(),
            ),
            'saleUnits' => array_map(
                fn (ProductSaleUnit $unit): array => [
                    'value' => $unit->value,
                    'label' => $unit->label(),
                ],
                ProductSaleUnit::cases(),
            ),
            'canManageCatalog' => $request->user('staff')?->hasPermission('catalog.manage') ?? false,
            'flash' => ['status' => $request->session()->pull('status')],
        ];
    }
}
