import { Head, router, usePage } from '@inertiajs/react';
import { Alert, Badge, Button, Card, EmptyState, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';

type PreOrderRow = {
  id: number;
  position: number;
  paid_at: string | null;
  customer_name: string;
  product_name?: string | null;
  variation_name?: string | null;
  sale_unit?: string | null;
  requested_quantity: string;
  usable_on_hand: string;
  reserved_quantity: string;
  available_quantity: string;
  status: string;
  status_label: string;
  blocked_by_older_pre_order: boolean;
  can_release: boolean;
};

type ReleaseAudit = {
  id: number;
  pre_order_id: number;
  customer_name?: string | null;
  product_name?: string | null;
  variation_name?: string | null;
  recorded_by?: string | null;
  requested_quantity: string;
  usable_on_hand: string;
  reserved_quantity: string;
  available_quantity: string;
  outcome: string;
  outcome_label: string;
  created_at: string | null;
};

interface Props {
  preOrders: PreOrderRow[];
  releaseAudits: ReleaseAudit[];
  canReleasePreOrders: boolean;
  flash?: { status?: string | null };
}

export default function AdminPreOrders({ preOrders, releaseAudits, canReleasePreOrders, flash }: Props) {
  const errors = (usePage().props.errors ?? {}) as Record<string, string>;
  const oldest = preOrders[0];

  const release = (preOrderId: number) => {
    router.post(`/admin/pre-orders/${preOrderId}/release`, {}, { preserveScroll: true });
  };

  return (
    <>
      <Head title="Admin pre-orders" />
      <AdminLayout
        title="Pre-orders"
        description="Review paid pre-orders in FIFO order and manually release the oldest eligible order only when its full requested quantity is available."
        breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Operations' }, { label: 'Pre-orders' }]}
        notice={flash?.status ? <Alert tone="success" title="Saved">{flash.status}</Alert> : undefined}
      >
        <div className="space-y-6">
          {errors.pre_order && <Alert tone="danger" title="Release blocked">{errors.pre_order}</Alert>}

          <Card>
            <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
              <div>
                <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Outstanding paid pre-orders (FIFO)</h2>
                <p className="mt-1 text-sm text-[var(--color-text-secondary)]">
                  Ordered by verified payment time with ID tie-breaking. Partial receipts stay in general inventory and never auto-release a pre-order.
                </p>
              </div>
              {oldest && (
                <Badge tone={oldest.can_release ? 'success' : 'warning'}>
                  Oldest #{oldest.id}: {oldest.can_release ? 'ready to release in full' : 'awaiting full stock'}
                </Badge>
              )}
            </div>

            {preOrders.length === 0 ? (
              <div className="mt-4">
                <EmptyState icon="◷" title="No outstanding paid pre-orders" description="Paid pre-orders awaiting stock will appear here in FIFO order." />
              </div>
            ) : (
              <div className="mt-4 overflow-x-auto">
                <Table>
                  <TableHead>
                    <TableRow>
                      <TableHeaderCell>FIFO</TableHeaderCell>
                      <TableHeaderCell>Paid at</TableHeaderCell>
                      <TableHeaderCell>Customer</TableHeaderCell>
                      <TableHeaderCell>Product / variation</TableHeaderCell>
                      <TableHeaderCell>Requested</TableHeaderCell>
                      <TableHeaderCell>Usable / reserved / available</TableHeaderCell>
                      <TableHeaderCell>Status</TableHeaderCell>
                      <TableHeaderCell>Action</TableHeaderCell>
                    </TableRow>
                  </TableHead>
                  <TableBody>
                    {preOrders.map((row) => (
                      <TableRow key={row.id}>
                        <TableCell className="font-semibold">#{row.position}</TableCell>
                        <TableCell className="text-xs text-[var(--color-text-muted)]">{row.paid_at ? new Date(row.paid_at).toLocaleString() : '—'}</TableCell>
                        <TableCell>{row.customer_name}</TableCell>
                        <TableCell>
                          <div className="font-medium">{row.product_name}</div>
                          <div className="text-xs text-[var(--color-text-muted)]">{row.variation_name} {row.sale_unit ? `(${row.sale_unit})` : ''}</div>
                        </TableCell>
                        <TableCell className="font-medium">{row.requested_quantity}</TableCell>
                        <TableCell className="text-xs">
                          {row.usable_on_hand} / {row.reserved_quantity} / <span className="font-semibold">{row.available_quantity}</span>
                          <div className="text-[var(--color-text-muted)]">
                            {row.blocked_by_older_pre_order
                              ? 'Waiting for an older pre-order of this variation'
                              : row.can_release
                                ? 'Full quantity available'
                                : 'Insufficient available stock'}
                          </div>
                        </TableCell>
                        <TableCell><Badge tone={row.can_release ? 'success' : 'warning'}>{row.status_label}</Badge></TableCell>
                        <TableCell>
                          {canReleasePreOrders ? (
                            <Button size="sm" disabled={!row.can_release} onClick={() => release(row.id)}>
                              Release
                            </Button>
                          ) : (
                            <span className="text-xs text-[var(--color-text-muted)]">View only</span>
                          )}
                        </TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
              </div>
            )}
          </Card>

          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Release checks</h2>
            <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Administrator, timestamp and stock-check result for each manual release review (latest 25).</p>
            {releaseAudits.length === 0 ? (
              <div className="mt-4"><EmptyState icon="✓" title="No release checks yet" description="Stock checks recorded during manual release attempts appear here." /></div>
            ) : (
              <div className="mt-4 overflow-x-auto">
                <Table>
                  <TableHead>
                    <TableRow>
                      <TableHeaderCell>When</TableHeaderCell>
                      <TableHeaderCell>Pre-order</TableHeaderCell>
                      <TableHeaderCell>Requested</TableHeaderCell>
                      <TableHeaderCell>Usable / reserved / available</TableHeaderCell>
                      <TableHeaderCell>Outcome</TableHeaderCell>
                      <TableHeaderCell>Administrator</TableHeaderCell>
                    </TableRow>
                  </TableHead>
                  <TableBody>
                    {releaseAudits.map((audit) => (
                      <TableRow key={audit.id}>
                        <TableCell className="text-xs text-[var(--color-text-muted)]">{audit.created_at ? new Date(audit.created_at).toLocaleString() : '—'}</TableCell>
                        <TableCell>
                          <div className="font-medium">#{audit.pre_order_id} · {audit.customer_name}</div>
                          <div className="text-xs text-[var(--color-text-muted)]">{audit.product_name} {audit.variation_name ? `· ${audit.variation_name}` : ''}</div>
                        </TableCell>
                        <TableCell>{audit.requested_quantity}</TableCell>
                        <TableCell className="text-xs">{audit.usable_on_hand} / {audit.reserved_quantity} / {audit.available_quantity}</TableCell>
                        <TableCell><Badge tone={audit.outcome === 'released' ? 'success' : 'danger'}>{audit.outcome_label}</Badge></TableCell>
                        <TableCell className="text-xs text-[var(--color-text-muted)]">{audit.recorded_by ?? '—'}</TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
              </div>
            )}
          </Card>
        </div>
      </AdminLayout>
    </>
  );
}
