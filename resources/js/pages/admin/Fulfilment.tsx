import { Form, Head, Link, usePage } from '@inertiajs/react';
import { index as fulfillmentIndex, measure, pack, pick } from '@/actions/App/Http/Controllers/Admin/Fulfillment/FulfillmentController';
import { show as orderShow } from '@/actions/App/Http/Controllers/Admin/Order/OrderController';
import { Alert, Badge, Button, Card } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';

type Measurement = { quantity: string; recorded_by: string; recorded_at: string | null };
type Item = {
  id: number;
  product_name: string;
  variation_name: string;
  sale_unit: string;
  requested_quantity: string;
  state: 'to_pick' | 'picked' | 'weighed' | 'packed';
  picked_at: string | null;
  picked_by: string | null;
  measured_quantity: string | null;
  measurement_matches: boolean;
  measurements: Measurement[];
  packed_at: string | null;
  packed_by: string | null;
};
type Order = {
  id: number;
  order_number: string;
  status: string;
  status_label: string;
  customer_name: string;
  customer_phone: string;
  is_pre_order: boolean;
  items: Item[];
};
type PageProps = {
  orders: { data: Order[]; current_page: number; last_page: number };
  filters: { q: string };
  canManageFulfillment: boolean;
  flash?: { status?: string | null };
  [key: string]: unknown;
};

const stateLabels: Record<Item['state'], string> = {
  to_pick: 'To pick',
  picked: 'Picked',
  weighed: 'Exact quantity ready',
  packed: 'Packed',
};

export default function AdminFulfilment({ orders, filters, canManageFulfillment }: PageProps) {
  const { flash } = usePage<PageProps>().props;

  return (
    <>
      <Head title="Order fulfilment" />
      <AdminLayout title="Fulfilment" description="Pick and weigh paid, released orders. Every measurement attempt is recorded internally." breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Fulfilment' }]}>
        <div className="space-y-5">
          {flash?.status && <Alert tone="success" title="Fulfilment updated">{flash.status}</Alert>}
          <Card>
            <Form {...fulfillmentIndex.form()} className="flex flex-wrap items-end gap-3">
              <label className="min-w-60 flex-1 text-sm font-medium">
                Find an order
                <input name="q" defaultValue={filters.q} placeholder="Order number, customer or phone" className="mt-1 block min-h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white px-3" />
              </label>
              <Button type="submit" variant="secondary">Search</Button>
            </Form>
          </Card>

          {orders.data.length === 0 ? (
            <Card><h2 className="font-semibold">No orders need fulfilment</h2><p className="mt-1 text-sm text-[var(--color-text-secondary)]">Paid orders appear here after acceptance and any required manual pre-order release.</p></Card>
          ) : orders.data.map((order) => (
            <Card key={order.id}>
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <Link href={orderShow.url(order.id)} className="text-lg font-semibold text-[var(--color-text-brand)] hover:underline">{order.order_number}</Link>
                  <p className="mt-1 text-sm text-[var(--color-text-secondary)]">{order.customer_name} · {order.customer_phone}{order.is_pre_order ? ' · Released pre-order' : ''}</p>
                </div>
                <Badge tone="info">{order.status_label}</Badge>
              </div>

              <div className="mt-4 divide-y divide-[var(--color-border-light)]">
                {order.items.map((item) => (
                  <section key={item.id} className="py-4 first:pt-0 last:pb-0">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                      <div>
                        <h3 className="font-semibold">{item.product_name} <span className="font-normal text-[var(--color-text-secondary)]">· {item.variation_name}</span></h3>
                        <p className="mt-1 text-sm">Target: <strong>{item.requested_quantity} {item.sale_unit}</strong></p>
                      </div>
                      <Badge tone={item.state === 'packed' ? 'success' : item.state === 'weighed' ? 'info' : 'neutral'}>{stateLabels[item.state]}</Badge>
                    </div>

                    {item.measurements.length > 0 && (
                      <div className="mt-3 rounded-[var(--radius-md)] bg-[var(--color-surface-soft)] p-3">
                        <p className="text-xs font-semibold uppercase tracking-wide text-[var(--color-text-secondary)]">Measurement attempts</p>
                        <ul className="mt-2 space-y-1 text-sm">
                          {item.measurements.map((entry, index) => (
                            <li key={`${entry.recorded_at}-${index}`} className="flex flex-wrap justify-between gap-2">
                              <span>{entry.quantity} {item.sale_unit} · {entry.recorded_by}</span>
                              <span className={entry.quantity === item.requested_quantity ? 'text-[var(--color-success)]' : 'text-[var(--color-danger)]'}>
                                {entry.quantity === item.requested_quantity ? 'Exact' : 'Mismatch'}{entry.recorded_at ? ` · ${new Date(entry.recorded_at).toLocaleString()}` : ''}
                              </span>
                            </li>
                          ))}
                        </ul>
                      </div>
                    )}

                    {canManageFulfillment && order.status === 'picking' && item.state === 'to_pick' && (
                      <Form {...pick.form(item.id)} className="mt-3">
                        {({ processing }) => <Button type="submit" variant="secondary" disabled={processing}>{processing ? 'Saving…' : 'Mark picked'}</Button>}
                      </Form>
                    )}
                    {canManageFulfillment && order.status === 'weighing' && item.state !== 'packed' && (
                      <Form {...measure.form(item.id)} className="mt-3 flex flex-wrap items-end gap-2">
                        {({ errors, processing }) => (
                          <>
                            <label className="text-sm font-medium">Actual quantity ({item.sale_unit})
                              <input name="measured_quantity" inputMode="decimal" type="number" min="0.01" step="0.01" required className="mt-1 block min-h-10 rounded-[var(--radius-md)] border border-[var(--color-border)] px-3" />
                            </label>
                            <Button type="submit" variant="secondary" disabled={processing}>{processing ? 'Recording…' : 'Record measurement'}</Button>
                            {errors.measured_quantity && <p className="basis-full text-sm text-[var(--color-danger)]">{errors.measured_quantity}</p>}
                          </>
                        )}
                      </Form>
                    )}
                    {canManageFulfillment && order.status === 'packing' && item.state !== 'packed' && (
                      <Form {...pack.form(item.id)} className="mt-3">
                        {({ errors, processing }) => (
                          <>
                            <Button type="submit" disabled={processing || !item.measurement_matches}>{processing ? 'Saving…' : 'Mark packed'}</Button>
                            {errors.item && <p className="mt-2 text-sm text-[var(--color-danger)]">{errors.item}</p>}
                          </>
                        )}
                      </Form>
                    )}
                    {item.picked_at && <p className="mt-2 text-xs text-[var(--color-text-muted)]">Picked by {item.picked_by ?? 'staff'} · {new Date(item.picked_at).toLocaleString()}</p>}
                    {item.packed_at && <p className="mt-1 text-xs text-[var(--color-text-muted)]">Packed by {item.packed_by ?? 'staff'} · {new Date(item.packed_at).toLocaleString()}</p>}
                  </section>
                ))}
              </div>
            </Card>
          ))}
          {orders.last_page > 1 && <p className="text-center text-sm text-[var(--color-text-secondary)]">Page {orders.current_page} of {orders.last_page}</p>}
        </div>
      </AdminLayout>
    </>
  );
}
