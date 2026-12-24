<?php

namespace App\Domains\Promotion\Actions;

use App\Domains\Catalog\Actions\RecordCatalogAudit;
use App\Domains\Promotion\Enums\QuotationRequestStatus;
use App\Domains\Promotion\Models\QuotationRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Captures non-standard bulk quotation requests separately from paid orders.
 * An authenticated active customer is required so identity and contact are server-owned.
 */
class CreateQuotationRequest
{
    public function __construct(private readonly RecordCatalogAudit $recordCatalogAudit) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $customer, array $attributes): QuotationRequest
    {
        if (! $customer->isCustomer() || ! $customer->is_active) {
            throw ValidationException::withMessages([
                'customer' => 'Sign in as an active customer to request a quotation.',
            ]);
        }

        $validated = validator($attributes, [
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'request_details' => ['required', 'string', 'min:10', 'max:2000'],
        ])->validate();

        $request = QuotationRequest::query()->create([
            'customer_id' => $customer->id,
            'customer_name' => (string) $customer->name,
            'customer_phone' => (string) $customer->phone,
            'customer_email' => $customer->email,
            'subject' => trim($validated['subject']),
            'request_details' => trim($validated['request_details']),
            'status' => QuotationRequestStatus::Pending,
        ]);

        $this->recordCatalogAudit->handle($customer, 'promotion.quotation.requested', $request);

        return $request;
    }
}
