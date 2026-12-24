import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { store as storeQuotationRequest } from '@/actions/App/Http/Controllers/Customer/QuotationRequestController';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Badge, Button, Card, EmptyState, TextInput, Textarea } from '../../components/ui-system';
import type { QuotationRequestRecord } from '../../types';

interface Props {
  quotationRequests: QuotationRequestRecord[];
  flash?: { status?: string | null };
}

export default function QuotationRequests({ quotationRequests = [], flash }: Props) {
  const errors = (usePage().props.errors ?? {}) as Record<string, string>;
  const [subject, setSubject] = useState('');
  const [details, setDetails] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const submit = (event: FormEvent) => {
    event.preventDefault();
    setSubmitting(true);
    router.post(storeQuotationRequest.url(), { subject, request_details: details }, {
      preserveScroll: true,
      onSuccess: () => { setSubject(''); setDetails(''); },
      onFinish: () => setSubmitting(false),
    });
  };

  return (
    <PublicLayout>
      <Head title="FRESH FREEZE | Bulk quotation requests" />
      <section className="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Bulk orders</p>
        <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)]">Request a custom quotation</h1>
        <p className="mt-2 text-sm text-[var(--color-text-secondary)]">
          For non-standard bulk needs, send our team the details. Quotation requests are reviewed separately from paid orders and never create an order or charge you.
        </p>

        {flash?.status && <div className="mt-5"><Alert tone="success">{flash.status}</Alert></div>}

        <div className="mt-8 grid gap-6 lg:grid-cols-[1fr_1fr]">
          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Your request</h2>
            <p className="mt-1 text-xs text-[var(--color-text-secondary)]">Your name, phone and email come from your signed-in customer account.</p>
            <form onSubmit={submit} className="mt-4 space-y-4">
              <TextInput
                label="Subject"
                name="subject"
                required
                value={subject}
                onChange={(e) => setSubject(e.target.value)}
                placeholder="e.g. 40kg party order for Saturday"
                error={errors.subject}
              />
              <Textarea
                label="Order details"
                name="request_details"
                required
                rows={6}
                value={details}
                onChange={(e) => setDetails(e.target.value)}
                placeholder="List approximate items, quantities, delivery area and preferred date."
                error={errors.request_details}
              />
              {errors.customer && <Alert tone="danger">{errors.customer}</Alert>}
              <div className="flex flex-wrap items-center gap-3">
                <Button type="submit" loading={submitting} disabled={submitting}>Submit quotation request</Button>
                <Link href="/shop" className="text-sm font-medium text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)]">Back to shop</Link>
              </div>
            </form>
          </Card>

          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Your quotation requests</h2>
            {quotationRequests.length === 0 ? (
              <div className="mt-4"><EmptyState icon="📝" title="No quotation requests yet" description="Submitted requests and staff review notes appear here." /></div>
            ) : (
              <div className="mt-4 space-y-4">
                {quotationRequests.map((request) => (
                  <div key={request.id} className="rounded-[12px] border border-[var(--color-border)] p-4">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <h3 className="font-semibold text-[var(--color-text-primary)]">{request.subject}</h3>
                      <Badge tone={request.status === 'reviewed' ? 'success' : request.status === 'declined' ? 'danger' : 'warning'}>{request.status_label}</Badge>
                    </div>
                    <p className="mt-2 text-sm text-[var(--color-text-secondary)]">{request.request_details}</p>
                    {request.review_notes && <p className="mt-2 rounded-[8px] bg-[var(--color-surface-soft)] p-2 text-xs text-[var(--color-text-primary)]">Staff note: {request.review_notes}</p>}
                    <p className="mt-2 text-xs text-[var(--color-text-muted)]">Request #{request.id} · {request.created_at ? new Date(request.created_at).toLocaleString() : ''}</p>
                  </div>
                ))}
              </div>
            )}
          </Card>
        </div>
      </section>
    </PublicLayout>
  );
}
