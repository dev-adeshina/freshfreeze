<?php

namespace App\Domains\Promotion\Actions;

use App\Domains\Catalog\Actions\RecordCatalogAudit;
use App\Domains\Promotion\Enums\QuotationRequestStatus;
use App\Domains\Promotion\Models\QuotationRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewQuotationRequest
{
    public function __construct(private readonly RecordCatalogAudit $recordCatalogAudit) {}

    public function handle(
        User $actor,
        QuotationRequest $quotationRequest,
        QuotationRequestStatus $status,
        ?string $reviewNotes = null,
    ): QuotationRequest {
        if (! $actor->isStaff() || ! $actor->is_active || ! $actor->hasPermission('promotions.manage')) {
            throw new AuthorizationException('Only authorized staff can review quotation requests.');
        }

        if (! in_array($status, [QuotationRequestStatus::Reviewed, QuotationRequestStatus::Declined], true)) {
            throw ValidationException::withMessages(['status' => 'Choose a valid review outcome.']);
        }

        $notes = $reviewNotes !== null ? trim($reviewNotes) : null;

        if ($status === QuotationRequestStatus::Declined && ($notes === null || $notes === '')) {
            throw ValidationException::withMessages(['review_notes' => 'Provide a reason when declining a quotation request.']);
        }

        if ($notes !== null && strlen($notes) > 1000) {
            throw ValidationException::withMessages(['review_notes' => 'Review notes must not exceed 1000 characters.']);
        }

        return DB::transaction(function () use ($actor, $quotationRequest, $status, $notes): QuotationRequest {
            $locked = QuotationRequest::query()->whereKey($quotationRequest->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== QuotationRequestStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending quotation requests can be reviewed.',
                ]);
            }

            $locked->forceFill([
                'status' => $status,
                'review_notes' => $notes,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            $this->recordCatalogAudit->handle($actor, 'promotion.quotation.reviewed', $locked, [
                'status' => $status->value,
            ]);

            return $locked->refresh();
        });
    }
}
