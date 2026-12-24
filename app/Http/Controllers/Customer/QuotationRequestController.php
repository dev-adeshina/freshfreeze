<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Promotion\Actions\CreateQuotationRequest;
use App\Domains\Promotion\Models\QuotationRequest;
use App\Domains\Promotion\Queries\ListQuotationRequests;
use App\Domains\Promotion\Queries\PresentQuotationRequest;
use App\Http\Requests\Promotion\StoreQuotationRequestRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuotationRequestController
{
    public function index(
        Request $request,
        ListQuotationRequests $listQuotationRequests,
        PresentQuotationRequest $presentQuotationRequest,
    ): Response {
        return Inertia::render('customer/QuotationRequests', [
            'quotationRequests' => $listQuotationRequests->handle($request->user())
                ->map(fn (QuotationRequest $item): array => $presentQuotationRequest->handle($item))
                ->values()
                ->all(),
        ]);
    }

    public function store(
        StoreQuotationRequestRequest $request,
        CreateQuotationRequest $createQuotationRequest,
    ): RedirectResponse {
        $createQuotationRequest->handle($request->user(), $request->validated());

        return redirect()->route('quotations.index')->with('status', 'Quotation request submitted for review.');
    }
}
