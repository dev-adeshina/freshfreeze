import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Select, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow, TextInput } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';

type PaymentRow = {
  id: number;
  order_number?: string | null;
  customer_name?: string | null;
  provider: string;
  provider_label: string;
  provider_reference: string;
  customer_reference?: string | null;
  amount_formatted: string;
  status: string;
  status_label: string;
  verified_by?: string | null;
  verified_at?: string | null;
  created_at?: string | null;
};

interface Props {
  payments: { data: PaymentRow[] };
  filters: { status?: string | null };
  canVerifyPayments: boolean;
  flash?: { status?: string | null };
  errors?: Record<string, string>;
}

function statusTone(status: string): 'warning' | 'success' | 'danger' | 'neutral' {
  if (status === 'success') return 'success';
  if (status === 'failed') return 'danger';
  if (status === 'pending') return 'warning';
  return 'neutral';
}

export default function AdminPayments() {
  const { payments, filters, canVerifyPayments, flash, errors } = usePage<Props & { [key: string]: unknown }>().props;
  const [notes, setNotes] = useState<Record<number, string>>({});
  const [reasons, setReasons] = useState<Record<number, string>>({});

  function setStatusFilter(status: string): void {
    router.get('/admin/payments', status === '' ? {} : { status }, { preserveState: true, preserveScroll: true, replace: true });
  }

  function verify(paymentId: number): void {
    router.post(`/admin/payments/${paymentId}/verify`, { note: notes[paymentId] ?? '' }, { preserveScroll: true });
  }

  function fail(paymentId: number): void {
    router.post(`/admin/payments/${paymentId}/fail`, { reason: reasons[paymentId] ?? '' }, { preserveScroll: true });
  }

  return (
    <AdminLayout title="Payments" description="Review bank transfer attempts and manually verify or reject pending payments. Payment success does not change fulfilment state.">
      <Head title="Admin payments" />
      <div className="space-y-4">
        {flash?.status && <Alert tone="success" title="Saved">{flash.status}</Alert>}
        {errors?.actor && <Alert tone="danger" title="Action blocked">{errors.actor}</Alert>}
        {errors?.payment && <Alert tone="danger" title="Payment issue">{errors.payment}</Alert>}

        <Card>
          <div className="mb-4">
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Payment transactions</h2>
            <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Traceable by order, provider reference, amount, status, and audit history.</p>
          </div>
          <div className="mb-4 max-w-xs">
            <Select
              label="Status"
              value={filters.status ?? ''}
              onChange={(event) => setStatusFilter(event.target.value)}
              options={[
                { label: 'All statuses', value: '' },
                { label: 'Pending', value: 'pending' },
                { label: 'Success', value: 'success' },
                { label: 'Failed', value: 'failed' },
              ]}
            />
          </div>

          {payments.data.length === 0 ? (
            <EmptyState title="No payment transactions" description="Payment attempts will appear here after customers start bank transfer checkout." />
          ) : (
            <Table>
              <TableHead>
                <TableRow>
                  <TableHeaderCell>Order / customer</TableHeaderCell>
                  <TableHeaderCell>Reference</TableHeaderCell>
                  <TableHeaderCell>Amount</TableHeaderCell>
                  <TableHeaderCell>Status</TableHeaderCell>
                  <TableHeaderCell>Action</TableHeaderCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {payments.data.map((payment) => (
                  <TableRow key={payment.id}>
                    <TableCell>
                      <div className="font-medium text-[var(--color-text-primary)]">{payment.order_number ?? `#${payment.id}`}</div>
                      <div className="text-xs text-[var(--color-text-muted)]">{payment.customer_name ?? 'Customer'}</div>
                      <div className="text-xs text-[var(--color-text-muted)]">{payment.created_at ? new Date(payment.created_at).toLocaleString() : '—'}</div>
                    </TableCell>
                    <TableCell>
                      <div className="font-mono text-xs text-[var(--color-text-primary)]">{payment.provider_reference}</div>
                      <div className="text-xs text-[var(--color-text-muted)]">Customer ref: {payment.customer_reference || 'Not provided'}</div>
                      <div className="text-xs text-[var(--color-text-muted)]">{payment.provider_label}</div>
                    </TableCell>
                    <TableCell>{payment.amount_formatted}</TableCell>
                    <TableCell>
                      <Badge tone={statusTone(payment.status)} dot>{payment.status_label}</Badge>
                      {payment.verified_by && <div className="mt-1 text-xs text-[var(--color-text-muted)]">By {payment.verified_by}</div>}
                    </TableCell>
                    <TableCell>
                      {payment.status === 'pending' && canVerifyPayments ? (
                        <div className="space-y-2">
                          <TextInput label="Verification note" value={notes[payment.id] ?? ''} onChange={(event) => setNotes((current) => ({ ...current, [payment.id]: event.target.value }))} />
                          <div className="flex flex-wrap gap-2">
                            <Button type="button" size="sm" onClick={() => verify(payment.id)}>Verify</Button>
                          </div>
                          <TextInput label="Failure reason" value={reasons[payment.id] ?? ''} onChange={(event) => setReasons((current) => ({ ...current, [payment.id]: event.target.value }))} error={errors?.reason} />
                          <Button type="button" size="sm" variant="danger" onClick={() => fail(payment.id)}>Mark failed</Button>
                        </div>
                      ) : (
                        <span className="text-xs text-[var(--color-text-muted)]">
                          {payment.status === 'pending' ? 'Verification permission required.' : payment.verified_at ? `Updated ${new Date(payment.verified_at).toLocaleString()}` : 'No action available.'}
                        </span>
                      )}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          )}
        </Card>
      </div>
    </AdminLayout>
  );
}
