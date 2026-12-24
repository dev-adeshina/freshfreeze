<?php

namespace App\Domains\Promotion\Queries;

use App\Domains\Promotion\Models\QuotationRequest;

class PresentQuotationRequest
{
    /**
     * @return array<string, mixed>
     */
    public function handle(QuotationRequest $request): array
    {
        $request->loadMissing('reviewer');

        return [
            'id' => $request->id,
            'customer_id' => $request->customer_id,
            'customer_name' => $request->customer_name,
            'customer_phone' => $request->customer_phone,
            'customer_email' => $request->customer_email,
            'subject' => $request->subject,
            'request_details' => $request->request_details,
            'status' => $request->status->value,
            'status_label' => $request->status->label(),
            'review_notes' => $request->review_notes,
            'reviewed_by' => $request->reviewed_by,
            'reviewer_name' => $request->reviewer?->name,
            'reviewed_at' => $request->reviewed_at?->toIso8601String(),
            'created_at' => $request->created_at?->toIso8601String(),
        ];
    }
}
