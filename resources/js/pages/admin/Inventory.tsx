import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Select, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow, TextInput, Textarea } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';

type Batch = {
  id: number;
  batch_code: string;
  supplier_name: string;
  product_name?: string | null;
  variation_name?: string | null;
  sale_unit?: string | null;
  quantity_received: string;
  on_hand_quantity: string;
  usable_on_hand: string;
  status: string;
  status_label: string;
  received_at: string | null;
  expires_at: string | null;
  processed_at: string | null;
  frozen_at: string | null;
  received_by?: string | null;
  location?: string | null;
  movements_count: number;
  notes?: string | null;
};

type Movement = {
  id: number;
  batch_code?: string | null;
  product_name?: string | null;
  variation_name?: string | null;
  type: string;
  type_label: string;
  quantity: string;
  quantity_before: string;
  quantity_after: string;
  recorded_by?: string | null;
  recorded_at: string | null;
  notes?: string | null;
};

type StockRow = {
  variation_id: number;
  product_name?: string | null;
  category_name?: string | null;
  variation_name: string;
  sale_unit: string;
  usable_on_hand: string;
  total_received: string;
  is_low_stock: boolean;
  is_out_of_stock: boolean;
};

interface Props {
  location: { id: number; name: string; city: string };
  batches: Batch[];
  pagination: { current_page: number; last_page: number; total: number };
  movements: Movement[];
  stockSummary: StockRow[];
  variations: Array<{ id: number; label: string }>;
  statuses: Array<{ value: string; label: string }>;
  adjustmentTypes: Array<{ value: string; label: string }>;
  filters: { q: string | null; status: string | null };
  canManageInventory: boolean;
  flash?: { status?: string | null };
}

function statusTone(status: string): 'success' | 'warning' | 'danger' | 'neutral' {
  if (status === 'active') return 'success';
  if (status === 'expired') return 'danger';
  if (status === 'depleted') return 'warning';
  return 'neutral';
}

export default function AdminInventory({ location, batches, movements, stockSummary, variations, statuses, adjustmentTypes, filters, canManageInventory, flash }: Props) {
  const [adjustingId, setAdjustingId] = useState<number | null>(null);
  const receipt = useForm({
    product_variation_id: '',
    supplier_name: '',
    received_at: new Date().toISOString().slice(0, 16),
    quantity_received: '',
    expires_at: '',
    processed_at: '',
    frozen_at: '',
    notes: '',
  });
  const adjust = useForm({ type: 'adjustment_decrease', quantity: '', notes: '' });
  const [query, setQuery] = useState(filters.q ?? '');
  const [status, setStatus] = useState(filters.status ?? '');

  const submitReceipt = (e: FormEvent) => {
    e.preventDefault();
    receipt.post('/admin/inventory/receipts', {
      preserveScroll: true,
      onSuccess: () => receipt.reset('quantity_received', 'notes', 'expires_at', 'processed_at', 'frozen_at'),
    });
  };

  const submitAdjustment = (e: FormEvent, batchId: number) => {
    e.preventDefault();
    adjust.post(`/admin/inventory/batches/${batchId}/adjustments`, {
      preserveScroll: true,
      onSuccess: () => {
        adjust.reset();
        setAdjustingId(null);
      },
    });
  };

  const applyFilters = (e: FormEvent) => {
    e.preventDefault();
    router.get('/admin/inventory', { q: query || undefined, status: status || undefined }, { preserveState: true, preserveScroll: true });
  };

  return (
    <>
      <Head title="Admin inventory" />
      <AdminLayout
        title="Inventory"
        description={`Receive supplier stock and manage batches for ${location.name} (${location.city}). All quantity changes are recorded as movements.`}
        breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Catalogue' }, { label: 'Inventory' }]}
        notice={flash?.status ? <Alert tone="success" title="Saved">{flash.status}</Alert> : undefined}
      >
        <div className="space-y-6">
          {canManageInventory && (
            <Card>
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Record stock receipt</h2>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Creates a receipt, a traceable batch and an opening movement. Quantities use the variation sale unit (2 decimal places).</p>
              <form onSubmit={submitReceipt} className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Select
                  label="Product variation"
                  name="product_variation_id"
                  value={receipt.data.product_variation_id}
                  onChange={(e) => receipt.setData('product_variation_id', e.target.value)}
                  error={receipt.errors.product_variation_id}
                  options={[{ label: 'Select variation', value: '' }, ...variations.map((v) => ({ label: v.label, value: String(v.id) }))]}
                  required
                />
                <TextInput label="Supplier name" name="supplier_name" value={receipt.data.supplier_name} onChange={(e) => receipt.setData('supplier_name', e.target.value)} error={receipt.errors.supplier_name} required />
                <TextInput label="Quantity received" name="quantity_received" type="number" step="0.01" min="0.01" value={receipt.data.quantity_received} onChange={(e) => receipt.setData('quantity_received', e.target.value)} error={receipt.errors.quantity_received} required />
                <TextInput label="Received at" name="received_at" type="datetime-local" value={receipt.data.received_at} onChange={(e) => receipt.setData('received_at', e.target.value)} error={receipt.errors.received_at} required />
                <TextInput label="Expiry date (optional)" name="expires_at" type="date" value={receipt.data.expires_at} onChange={(e) => receipt.setData('expires_at', e.target.value)} error={receipt.errors.expires_at} />
                <TextInput label="Processed date (optional)" name="processed_at" type="date" value={receipt.data.processed_at} onChange={(e) => receipt.setData('processed_at', e.target.value)} error={receipt.errors.processed_at} />
                <TextInput label="Frozen date (optional)" name="frozen_at" type="date" value={receipt.data.frozen_at} onChange={(e) => receipt.setData('frozen_at', e.target.value)} error={receipt.errors.frozen_at} />
                <div className="sm:col-span-2">
                  <Textarea label="Notes (optional)" name="notes" value={receipt.data.notes} onChange={(e) => receipt.setData('notes', e.target.value)} error={receipt.errors.notes} rows={2} />
                </div>
                <div className="flex items-end">
                  <Button type="submit" disabled={receipt.processing}>{receipt.processing ? 'Recording…' : 'Record receipt'}</Button>
                </div>
              </form>
            </Card>
          )}

          <Card>
            <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
              <div>
                <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Stock by variation</h2>
                <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Usable on-hand excludes expired/closed batches. Low stock threshold: 5.00 units (default, documented assumption).</p>
              </div>
            </div>
            {stockSummary.length === 0 ? (
              <div className="mt-4"><EmptyState icon="◫" title="No variations yet" description="Create catalogue variations before receiving stock." /></div>
            ) : (
              <div className="mt-4 overflow-x-auto">
                <Table>
                  <TableHead>
                    <TableRow>
                      <TableHeaderCell>Product / variation</TableHeaderCell>
                      <TableHeaderCell>Received</TableHeaderCell>
                      <TableHeaderCell>Usable on hand</TableHeaderCell>
                      <TableHeaderCell>Status</TableHeaderCell>
                    </TableRow>
                  </TableHead>
                  <TableBody>
                    {stockSummary.map((row) => (
                      <TableRow key={row.variation_id}>
                        <TableCell>
                          <div className="font-medium text-[var(--color-text-primary)]">{row.product_name}</div>
                          <div className="text-xs text-[var(--color-text-muted)]">{row.category_name ? `${row.category_name} · ` : ''}{row.variation_name}</div>
                        </TableCell>
                        <TableCell>{row.total_received} {row.sale_unit}</TableCell>
                        <TableCell className="font-semibold">{row.usable_on_hand} {row.sale_unit}</TableCell>
                        <TableCell>
                          {row.is_out_of_stock ? <Badge tone="danger">Out of stock</Badge> : row.is_low_stock ? <Badge tone="warning">Low stock</Badge> : <Badge tone="success">In stock</Badge>}
                        </TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
              </div>
            )}
          </Card>

          <Card>
            <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
              <div>
                <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Batches</h2>
                <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Each receipt creates a batch. Adjustments create movements and never allow negative quantities.</p>
              </div>
              <form onSubmit={applyFilters} className="flex flex-wrap items-end gap-2">
                <TextInput label="Search" name="q" value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Batch, supplier, product" />
                <Select label="Status" name="status" value={status} onChange={(e) => setStatus(e.target.value)} options={[{ label: 'All statuses', value: '' }, ...statuses.map((s) => ({ label: s.label, value: s.value }))]} />
                <Button type="submit" variant="secondary">Filter</Button>
              </form>
            </div>
            {batches.length === 0 ? (
              <div className="mt-4"><EmptyState icon="▤" title="No batches recorded" description="Record a supplier receipt to create the first batch." /></div>
            ) : (
              <div className="mt-4 overflow-x-auto">
                <Table>
                  <TableHead>
                    <TableRow>
                      <TableHeaderCell>Batch</TableHeaderCell>
                      <TableHeaderCell>Product</TableHeaderCell>
                      <TableHeaderCell>Supplier / received</TableHeaderCell>
                      <TableHeaderCell>Qty</TableHeaderCell>
                      <TableHeaderCell>Status</TableHeaderCell>
                      <TableHeaderCell>Action</TableHeaderCell>
                    </TableRow>
                  </TableHead>
                  <TableBody>
                    {batches.map((batch) => (
                      <TableRow key={batch.id}>
                        <TableCell>
                          <div className="font-medium text-[var(--color-text-primary)]">{batch.batch_code}</div>
                          <div className="text-xs text-[var(--color-text-muted)]">{batch.movements_count} movement(s) · {batch.location}</div>
                          {batch.notes && <div className="mt-1 text-xs text-[var(--color-text-muted)]">{batch.notes}</div>}
                        </TableCell>
                        <TableCell>
                          <div>{batch.product_name}</div>
                          <div className="text-xs text-[var(--color-text-muted)]">{batch.variation_name}</div>
                        </TableCell>
                        <TableCell>
                          <div>{batch.supplier_name}</div>
                          <div className="text-xs text-[var(--color-text-muted)]">{batch.received_at ? new Date(batch.received_at).toLocaleString() : '—'}{batch.received_by ? ` · ${batch.received_by}` : ''}</div>
                          {batch.expires_at && <div className="text-xs text-[var(--color-text-muted)]">Expires: {batch.expires_at}</div>}
                        </TableCell>
                        <TableCell>
                          <div>Received: {batch.quantity_received} {batch.sale_unit}</div>
                          <div className="font-semibold">On hand: {batch.on_hand_quantity} {batch.sale_unit}</div>
                          <div className="text-xs text-[var(--color-text-muted)]">Usable: {batch.usable_on_hand} {batch.sale_unit}</div>
                        </TableCell>
                        <TableCell><Badge tone={statusTone(batch.status)}>{batch.status_label}</Badge></TableCell>
                        <TableCell>
                          {canManageInventory ? (
                            <Button size="sm" variant="secondary" onClick={() => setAdjustingId(adjustingId === batch.id ? null : batch.id)}>
                              {adjustingId === batch.id ? 'Close' : 'Adjust'}
                            </Button>
                          ) : <span className="text-xs text-[var(--color-text-muted)]">View only</span>}
                        </TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
              </div>
            )}

            {adjustingId !== null && canManageInventory && (
              <form onSubmit={(e) => submitAdjustment(e, adjustingId)} className="mt-4 rounded-[12px] border border-[var(--color-border)] bg-[var(--color-surface-soft)] p-4">
                <h3 className="text-sm font-semibold text-[var(--color-text-primary)]">Record adjustment / damage / expiry</h3>
                <p className="mt-1 text-xs text-[var(--color-text-muted)]">Batch #{adjustingId}. Negative outcomes are blocked; every change creates a movement.</p>
                <div className="mt-3 grid gap-3 sm:grid-cols-3">
                  <Select label="Type" name="type" value={adjust.data.type} onChange={(e) => adjust.setData('type', e.target.value)} error={adjust.errors.type} options={adjustmentTypes.map((t) => ({ label: t.label, value: t.value }))} />
                  <TextInput label="Quantity" name="quantity" type="number" step="0.01" min="0.01" value={adjust.data.quantity} onChange={(e) => adjust.setData('quantity', e.target.value)} error={adjust.errors.quantity} required />
                  <TextInput label="Notes (optional)" name="notes" value={adjust.data.notes} onChange={(e) => adjust.setData('notes', e.target.value)} error={adjust.errors.notes} />
                </div>
                <div className="mt-3 flex gap-2">
                  <Button type="submit" size="sm" disabled={adjust.processing}>{adjust.processing ? 'Saving…' : 'Save adjustment'}</Button>
                  <Button type="button" size="sm" variant="ghost" onClick={() => setAdjustingId(null)}>Cancel</Button>
                </div>
              </form>
            )}
          </Card>

          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Recent movements</h2>
            <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Traceable history of receipts and stock changes (latest 25).</p>
            {movements.length === 0 ? (
              <div className="mt-4"><EmptyState icon="↕" title="No movements yet" description="Movements appear when stock is received or adjusted." /></div>
            ) : (
              <div className="mt-4 overflow-x-auto">
                <Table>
                  <TableHead>
                    <TableRow>
                      <TableHeaderCell>When</TableHeaderCell>
                      <TableHeaderCell>Batch / product</TableHeaderCell>
                      <TableHeaderCell>Type</TableHeaderCell>
                      <TableHeaderCell>Quantity</TableHeaderCell>
                      <TableHeaderCell>Before → after</TableHeaderCell>
                      <TableHeaderCell>Actor</TableHeaderCell>
                    </TableRow>
                  </TableHead>
                  <TableBody>
                    {movements.map((m) => (
                      <TableRow key={m.id}>
                        <TableCell className="text-xs text-[var(--color-text-muted)]">{m.recorded_at ? new Date(m.recorded_at).toLocaleString() : '—'}</TableCell>
                        <TableCell>
                          <div className="font-medium">{m.batch_code}</div>
                          <div className="text-xs text-[var(--color-text-muted)]">{m.product_name} {m.variation_name ? `· ${m.variation_name}` : ''}</div>
                        </TableCell>
                        <TableCell><Badge tone={m.type === 'received' || m.type === 'adjustment_increase' ? 'success' : 'warning'}>{m.type_label}</Badge></TableCell>
                        <TableCell>{m.quantity}</TableCell>
                        <TableCell>{m.quantity_before} → {m.quantity_after}</TableCell>
                        <TableCell className="text-xs text-[var(--color-text-muted)]">{m.recorded_by ?? '—'}{m.notes ? ` · ${m.notes}` : ''}</TableCell>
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
