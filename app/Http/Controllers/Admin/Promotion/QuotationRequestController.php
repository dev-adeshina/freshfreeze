<?php

namespace App\Http\Controllers\Admin\Promotion;

use App\Domains\Promotion\Actions\ReviewQuotationRequest;
use App\Domains\Promotion\Enums\QuotationRequestStatus;
use App\Domains\Promotion\Models\QuotationRequest;
use App\Domains\Promotion\Queries\ListQuotationRequests;
use App\Domains\Promotion\Queries\PresentQuotationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class QuotationRequestController
{
    public function index(
        Request $request,
        ListQuotationRequests $listQuotationRequests,
        PresentQuotationRequest $presentQuotationRequest,
    ): Response {
        return Inertia::render('admin/QuotationRequests', [
            'quotationRequests' => $listQuotationRequests->handle($request->user('staff'))
                ->map(fn (QuotationRequest $item): array => $presentQuotationRequest->handle($item))
                ->values()
                ->all(),
            'canReviewRequests' => $request->user('staff')?->hasPermission('promotions.manage') ?? false,
        ]);
    }

    public function review(
        Request $request,
        QuotationRequest $quotationRequest,
        ReviewQuotationRequest $reviewQuotationRequest,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                QuotationRequestStatus::Reviewed->value,
                QuotationRequestStatus::Declined->value,
            ])],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $reviewQuotationRequest->handle(
            $request->user('staff'),
            $quotationRequest,
            QuotationRequestStatus::from($validated['status']),
            $validated['review_notes'] ?? null,
        );

        return redirect()->route('admin.quotations.index')->with('status', 'Quotation request reviewed.');
    }
}
