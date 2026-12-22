<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Catalog\Queries\FindPublicProduct;
use App\Domains\Catalog\Queries\ListProductCategories;
use App\Domains\Catalog\Queries\ListPublicProducts;
use App\Http\Resources\Catalog\ProductCategoryResource;
use App\Http\Resources\Catalog\ProductResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CatalogController
{
    public function index(Request $request, ListPublicProducts $listPublicProducts, ListProductCategories $listProductCategories): InertiaResponse
    {
        $category = $request->string('category')->toString() ?: null;
        $search = $request->string('q')->toString() ?: null;
        $products = $listPublicProducts->handle($category, $search);

        return Inertia::render('customer/Catalogue', [
            'products' => ProductResource::collection($products)->resolve(),
            'categories' => ProductCategoryResource::collection($listProductCategories->handle(onlyActive: true))->resolve(),
            'filters' => ['q' => $search, 'category' => $category],
        ]);
    }

    public function show(string $product, FindPublicProduct $findPublicProduct): InertiaResponse
    {
        try {
            $resolved = $findPublicProduct->handle($product);
        } catch (ModelNotFoundException) {
            return Inertia::render('customer/ProductDetail', ['product' => null]);
        }

        return Inertia::render('customer/ProductDetail', [
            'product' => (new ProductResource($resolved))->resolve(),
        ]);
    }
}
