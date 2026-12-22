<?php

namespace App\Http\Controllers\Api\V1\Catalog;

use App\Domains\Catalog\Queries\ListProductCategories;
use App\Http\Resources\Catalog\ProductCategoryResource;
use Illuminate\Http\JsonResponse;

class ProductCategoryController
{
    public function index(ListProductCategories $listProductCategories): JsonResponse
    {
        $categories = $listProductCategories->handle(onlyActive: true);

        return response()->json([
            'categories' => ProductCategoryResource::collection($categories)->resolve(),
        ]);
    }
}
