<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Domains\Catalog\Queries\FindPublicProduct;
use App\Domains\Catalog\Queries\GetProductRecommendations;
use App\Domains\Catalog\Queries\ListPublicProducts;
use App\Http\Resources\Catalog\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController
{
    public function index(Request $request, ListPublicProducts $listPublicProducts): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 12);
        $products = $listPublicProducts->handle(
            categorySlug: $request->string('category')->toString() ?: null,
            search: $request->string('q')->toString() ?: null,
            perPage: $perPage,
        );

        return response()->json([
            'products' => ProductResource::collection($products)->resolve(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function show(string $product, FindPublicProduct $findPublicProduct): JsonResponse
    {
        $resolved = $findPublicProduct->handle($product);

        return response()->json([
            'product' => (new ProductResource($resolved))->resolve(),
        ]);
    }

    public function recommendations(string $product, FindPublicProduct $findPublicProduct, GetProductRecommendations $getProductRecommendations): JsonResponse
    {
        $baseProduct = $findPublicProduct->handle($product);

        try {
            $recommended = $getProductRecommendations->handle($baseProduct);
        } catch (\Throwable $e) {
            // Recommendation retrieval must never block the catalogue.
            $recommended = [];
        }

        return response()->json([
            'recommendations' => ProductResource::collection($recommended)->resolve(),
        ]);
    }
}
