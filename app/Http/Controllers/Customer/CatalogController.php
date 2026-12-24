<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Catalog\Queries\FindPublicProduct;
use App\Domains\Catalog\Queries\ListProductCategories;
use App\Domains\Catalog\Queries\ListPublicProducts;
use App\Domains\Promotion\Queries\ListPublishedPromotionalPackages;
use App\Http\Resources\Catalog\ProductCategoryResource;
use App\Http\Resources\Catalog\ProductResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

class CatalogController
{
    public function home(
        ListPublicProducts $listPublicProducts,
        ListProductCategories $listProductCategories,
        ListPublishedPromotionalPackages $listPublishedPromotionalPackages,
    ): InertiaResponse {
        $error = null;
        $products = [];
        $categories = [];
        $packages = [];

        try {
            $products = ProductResource::collection($listPublicProducts->handle(null, null, 8))->resolve();
            $categories = ProductCategoryResource::collection($listProductCategories->handle(onlyActive: true))->resolve();
            $packages = $listPublishedPromotionalPackages->handle(4);
        } catch (Throwable) {
            $error = 'Products could not be loaded right now. Please try again.';
        }

        return Inertia::render('customer/Home', [
            'featuredProducts' => $products,
            'categories' => $categories,
            'packages' => $packages,
            'catalogError' => $error,
        ]);
    }

    public function index(
        Request $request,
        ListPublicProducts $listPublicProducts,
        ListProductCategories $listProductCategories,
        ListPublishedPromotionalPackages $listPublishedPromotionalPackages,
    ): InertiaResponse {
        $category = $request->string('category')->toString() ?: null;
        $search = $request->string('q')->toString() ?: null;
        $error = null;
        $products = [];
        $categories = [];
        $packages = [];

        try {
            $products = ProductResource::collection($listPublicProducts->handle($category, $search))->resolve();
            $categories = ProductCategoryResource::collection($listProductCategories->handle(onlyActive: true))->resolve();
            $packages = $listPublishedPromotionalPackages->handle();
        } catch (Throwable) {
            $error = 'Products could not be loaded right now. Please refresh or try again.';
        }

        return Inertia::render('customer/Catalogue', [
            'products' => $products,
            'categories' => $categories,
            'packages' => $packages,
            'filters' => ['q' => $search, 'category' => $category],
            'catalogError' => $error,
        ]);
    }

    public function show(string $product, FindPublicProduct $findPublicProduct): InertiaResponse
    {
        try {
            $resolved = $findPublicProduct->handle($product);
        } catch (ModelNotFoundException) {
            return Inertia::render('customer/ProductDetail', ['product' => null, 'catalogError' => null]);
        } catch (Throwable) {
            return Inertia::render('customer/ProductDetail', [
                'product' => null,
                'catalogError' => 'This product could not be loaded right now. Please try again.',
            ]);
        }

        return Inertia::render('customer/ProductDetail', [
            'product' => (new ProductResource($resolved))->resolve(),
            'catalogError' => null,
        ]);
    }
}
