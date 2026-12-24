<?php

namespace App\Http\Controllers\Api\V1\Promotion;

use App\Domains\Promotion\Queries\ListPublishedPromotionalPackages;
use Illuminate\Http\JsonResponse;

class PromotionalPackageController
{
    public function index(ListPublishedPromotionalPackages $listPublishedPromotionalPackages): JsonResponse
    {
        return response()->json([
            'packages' => $listPublishedPromotionalPackages->handle(),
        ]);
    }
}
