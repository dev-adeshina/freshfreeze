<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Domains\Promotion\Actions\CreateQuotationRequest;
use App\Domains\Promotion\Models\QuotationRequest;
use App\Domains\Promotion\Queries\ListQuotationRequests;
use App\Domains\Promotion\Queries\PresentQuotationRequest;
use App\Http\Requests\Promotion\StoreQuotationRequestRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuotationRequestController
{
    public function index(
        Request $request,
        ListQuotationRequests $listQuotationRequests,
        PresentQuotationRequest $presentQuotationRequest,
    ): JsonResponse {
        return response()->json([
            'quotation_requests' => $listQuotationRequests->handle($request->user())
                ->map(fn (QuotationRequest $item): array => $presentQuotationRequest->handle($item))
                ->values()
                ->all(),
        ]);
    }

    public function store(
        StoreQuotationRequestRequest $request,
        CreateQuotationRequest $createQuotationRequest,
        PresentQuotationRequest $presentQuotationRequest,
    ): JsonResponse {
        $quotation = $createQuotationRequest->handle($request->user(), $request->validated());

        return response()->json([
            'message' => 'Quotation request submitted for review.',
            'quotation_request' => $presentQuotationRequest->handle($quotation),
        ], 201);
    }
}
