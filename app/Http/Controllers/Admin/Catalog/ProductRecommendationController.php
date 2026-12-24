<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Domains\Catalog\Actions\CreateProductRecommendation;
use App\Domains\Catalog\Actions\ProductRecommendationMutations;
use App\Domains\Catalog\Actions\RecordCatalogAudit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductRecommendation;
use App\Http\Requests\Admin\StoreProductRecommendationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductRecommendationController
{
    public function store(
        Product $product,
        StoreProductRecommendationRequest $request,
        CreateProductRecommendation $createRecommendation,
        RecordCatalogAudit $recordCatalogAudit,
    ): RedirectResponse {
        $recommendation = $createRecommendation->handle(
            $product->id,
            (int) $request->validated('recommended_product_id'),
            (int) $request->validated('sort_order', 0),
        );

        $recordCatalogAudit->handle(
            $request->user('staff'),
            'product.recommendation.created',
            $product,
            ['recommendation_id' => $recommendation->id, 'recommended_product_id' => $recommendation->recommended_product_id],
        );

        return redirect()->route('admin.products.show', $product)
            ->with('status', 'Recommendation added.');
    }

    public function update(
        Request $request,
        Product $product,
        ProductRecommendation $recommendation,
    ): RedirectResponse {
        abort_unless($recommendation->base_product_id === $product->id, 404);
        abort_unless($request->user('staff')?->hasPermission('catalog.manage'), 403);

        $validated = $request->validate([
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        app(ProductRecommendationMutations::class)->reorder($recommendation->id, $validated['sort_order']);

        app(RecordCatalogAudit::class)->handle(
            $request->user('staff'),
            'product.recommendation.reordered',
            $product,
            ['recommendation_id' => $recommendation->id, 'sort_order' => $validated['sort_order']],
        );

        return back()->with('status', 'Recommendation order updated.');
    }

    public function activate(
        Request $request,
        Product $product,
        ProductRecommendation $recommendation,
    ): RedirectResponse {
        return $this->toggleActive($request, $product, $recommendation, true);
    }

    public function deactivate(
        Request $request,
        Product $product,
        ProductRecommendation $recommendation,
    ): RedirectResponse {
        return $this->toggleActive($request, $product, $recommendation, false);
    }

    public function destroy(
        Request $request,
        Product $product,
        ProductRecommendation $recommendation,
    ): RedirectResponse {
        abort_unless($recommendation->base_product_id === $product->id, 404);
        abort_unless($request->user('staff')?->hasPermission('catalog.manage'), 403);

        app(ProductRecommendationMutations::class)->delete($recommendation->id);

        app(RecordCatalogAudit::class)->handle(
            $request->user('staff'),
            'product.recommendation.deleted',
            $product,
            ['recommendation_id' => $recommendation->id, 'recommended_product_id' => $recommendation->recommended_product_id],
        );

        return back()->with('status', 'Recommendation removed.');
    }

    private function toggleActive(
        Request $request,
        Product $product,
        ProductRecommendation $recommendation,
        bool $active,
    ): RedirectResponse {
        abort_unless($recommendation->base_product_id === $product->id, 404);
        abort_unless($request->user('staff')?->hasPermission('catalog.manage'), 403);

        app(ProductRecommendationMutations::class)->setActive($recommendation->id, $active);

        app(RecordCatalogAudit::class)->handle(
            $request->user('staff'),
            $active ? 'product.recommendation.activated' : 'product.recommendation.deactivated',
            $product,
            ['recommendation_id' => $recommendation->id, 'is_active' => $active],
        );

        return back()->with('status', $active ? 'Recommendation activated.' : 'Recommendation deactivated.');
    }
}
