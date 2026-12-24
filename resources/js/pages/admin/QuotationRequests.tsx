import { Head, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { review as reviewQuotationRequest } from '@/actions/App/Http/Controllers/Admin/Promotion/QuotationRequestController';
import { Alert, Badge, Button, Card, EmptyState, Select, Textarea } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';
import type { QuotationRequestRecord } from '../../types';

interface Props {
  quotationRequests: QuotationRequestRecord[];
  canReviewRequests: boolean;
  flash?: { status?: string | null };
}

type ReviewForm = {
  status: string;
  review_notes: string;
};

export default function AdminQuotationRequests({ quotationRequests = [], canReviewRequests = false, flash }: Props) {
  const errors = (usePage().props.errors ?? {}) as Record<string, string>;
  const [reviewingId, setReviewingId] = useState<number | null>(null);
  const [form, setForm] = useState<ReviewForm>({ status: 'reviewed', review_notes: '' });
  const [submitting, setSubmitting] = useState(false);

  const submitReview = (event: FormEvent, requestId: number) => {
    event.preventDefault();
    setSubmitting(true);
    router.post(reviewQuotationRequest.url(requestId), form, {
      preserveScroll: true,
      onFinish: () => {
        setSubmitting(false);
        setReviewingId(null);
        setForm({ status: 'reviewed', review_notes: '' });
      },
    });
  };

  return (
    <>
      <Head title="Admin quotation requests" />
      <AdminLayout
        title="Quotation requests"
        description="Custom bulk enquiries submitted by customers. These are separate from paid orders."
        breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Quotation requests' }]}
        notice={flash?.status ? <Alert tone="success" title="Saved">{flash.status}</Alert> : undefined}
      >
        {quotationRequests.length === 0 ? (
          <Card>
            <EmptyState icon="📝" title="No quotation requests" description="Customer bulk enquiries will appear here for review." />
          </Card>
        ) : (
          <div className="space-y-4">
            {quotationRequests.map((request) => (
              <Card key={request.id}>
                <div className="flex flex-wrap items-start justify-between gap-3">
                  <div>
                    <h2 className="text-base font-semibold text-[var(--color-text-primary)]">{request.subject}</h2>
                    <p className="mt-1 text-xs text-[var(--color-text-muted)]">
                      Request #{request.id} · {request.customer_name} · {request.customer_phone}
                      {request.customer_email ? ` · ${request.customer_email}` : ''}
                      {request.created_at ? ` · ${new Date(request.created_at).toLocaleString()}` : ''}
                    </p>
                  </div>
                  <Badge tone={request.status === 'reviewed' ? 'success' : request.status === 'declined' ? 'danger' : 'warning'}>{request.status_label}</Badge>
                </div>
                <p className="mt-3 whitespace-pre-line text-sm text-[var(--color-text-secondary)]">{request.request_details}</p>
                {request.review_notes && (
                  <p className="mt-3 rounded-[8px] bg-[var(--color-surface-soft)] p-3 text-xs text-[var(--color-text-primary)]">
                    Staff note ({request.reviewer_name ?? `Staff #${request.reviewed_by}`}
                    {request.reviewed_at ? `, ${new Date(request.reviewed_at).toLocaleString()}` : ''}): {request.review_notes}
                  </p>
                )}
                {canReviewRequests && (
                  <div className="mt-4 border-t border-[var(--color-border)] pt-4">
                    {reviewingId === request.id ? (
                      <form onSubmit={(event) => submitReview(event, request.id)} className="space-y-3">
                        <div className="grid gap-3 sm:grid-cols-2">
                          <Select
                            label="Review outcome"
                            name="status"
                            value={form.status}
                            onChange={(e) => setForm({ ...form, status: e.target.value })}
                            options={[
                              { label: 'Reviewed', value: 'reviewed' },
                              { label: 'Declined', value: 'declined' },
                            ]}
                            error={errors.status}
                          />
                          <Textarea
                            label="Review notes"
                            name="review_notes"
                            rows={2}
                            value={form.review_notes}
                            onChange={(e) => setForm({ ...form, review_notes: e.target.value })}
                            error={errors.review_notes}
                          />
                        </div>
                        <div className="flex items-center gap-3">
                          <Button type="submit" size="sm" loading={submitting} disabled={submitting}>Save review</Button>
                          <button type="button" onClick={() => setReviewingId(null)} className="text-xs font-medium text-[var(--color-text-secondary)] hover:underline">Cancel</button>
                        </div>
                      </form>
                    ) : (
                      <Button size="sm" variant="secondary" onClick={() => setReviewingId(request.id)}>Review request</Button>
                    )}
                  </div>
                )}
              </Card>
            ))}
          </div>
        )}
      </AdminLayout>
    </>
  );
}
