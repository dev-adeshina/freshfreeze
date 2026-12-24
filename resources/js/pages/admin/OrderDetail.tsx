import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import { cancel as cancelOrder, transition as transitionOrder } from '@/actions/App/Http/Controllers/Admin/Order/OrderController';
import { index as ordersIndex } from '@/actions/App/Http/Controllers/Admin/Order/OrderController';
import { useRealtimeRefresh } from '../../lib/useRealtimeRefresh';
import { Alert, Badge, Button, Card, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';

type Item = { id: number; product_name: string; variation_name: string; sale_unit: string; requested_quantity: string; unit_price_formatted: string; line_total_formatted: string };
type Payment = { provider: string; provider_reference: string; amount_kobo: number; status: string; status_label: string; verified_at: string | null };
type History = { from_status: string | null; to_status: string; to_status_label: string; actor: string | null; reason: string | null; created_at: string | null };
type Order = {
  id: number; order_number: string; status: string; status_label: string; channel: string; is_pre_order: boolean;
  customer: { name: string; phone: string; email: string | null };
  delivery: { zone: string; window: string | null; street: string; city: string; state: string; landmark: string | null; notes: string | null };
  subtotal_formatted: string; discount_formatted: string; delivery_fee_formatted: string; total_formatted: string;
  items: Item[]; payments: Payment[]; status_history: History[];
};
type PageProps = { order: Order; allowedNextStatuses: Array<{ id: string; label: string }>; canManageOrders: boolean; flash?: { status?: string | null }; [key: string]: unknown };

export default function AdminOrderDetail({ order, allowedNextStatuses, canManageOrders }: PageProps) {
  const { flash } = usePage<PageProps>().props;
  const refresh = useCallback(() => {
    router.reload({ only: ['order', 'allowedNextStatuses'] });
  }, []);

  useRealtimeRefresh('staff.operations', '.order.updated', refresh);

  return (
    <>
      <Head title={`Order ${order.order_number}`} />
      <AdminLayout title={`Order ${order.order_number}`} description="Immutable purchase details, payment records, delivery snapshot and auditable status history." breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Orders', href: ordersIndex.url() }, { label: order.order_number }]}>
        <div className="space-y-5">
          {flash?.status && <Alert tone="success" title="Updated">{flash.status}</Alert>}
          <Card>
            <div className="flex flex-wrap items-start justify-between gap-4">
              <div><Badge tone={order.status === 'cancelled' ? 'danger' : order.status === 'delivered' ? 'success' : 'info'}>{order.status_label}</Badge><p className="mt-3 text-sm text-[var(--color-text-secondary)]">Channel: {order.channel}{order.is_pre_order ? ' · Pre-order' : ''}</p></div>
              {canManageOrders && allowedNextStatuses.length > 0 && (
                <Form {...transitionOrder.form(order.id)} className="flex flex-wrap items-end gap-2">
                  {({ errors, processing }) => (
                    <>
                      <label className="text-sm font-medium">Move to<select name="status" required className="mt-1 block min-h-10 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-white px-3">{allowedNextStatuses.map((status) => <option key={status.id} value={status.id}>{status.label}</option>)}</select></label>
                      <Button type="submit" disabled={processing}>{processing ? 'Saving…' : 'Update status'}</Button>
                      {errors.status && <span className="basis-full text-sm text-[var(--color-danger)]">{errors.status}</span>}
                    </>
                  )}
                </Form>
              )}
            </div>
          </Card>

          <div className="grid gap-5 lg:grid-cols-2">
            <Card><h2 className="text-lg font-semibold">Customer</h2><p className="mt-3">{order.customer.name}</p><p className="text-sm text-[var(--color-text-secondary)]">{order.customer.phone}</p>{order.customer.email && <p className="text-sm text-[var(--color-text-secondary)]">{order.customer.email}</p>}</Card>
            <Card><h2 className="text-lg font-semibold">Delivery snapshot</h2><p className="mt-3">{order.delivery.street}, {order.delivery.city}, {order.delivery.state}</p><p className="text-sm text-[var(--color-text-secondary)]">{order.delivery.zone} · {order.delivery.window ?? 'No window'}</p>{order.delivery.landmark && <p className="text-sm">Landmark: {order.delivery.landmark}</p>}{order.delivery.notes && <p className="text-sm">Notes: {order.delivery.notes}</p>}</Card>
          </div>

          <Card padding="none"><div className="p-5 pb-2"><h2 className="text-lg font-semibold">Purchased item snapshots</h2></div><Table><TableHead><TableRow><TableHeaderCell>Product</TableHeaderCell><TableHeaderCell>Quantity</TableHeaderCell><TableHeaderCell>Unit price</TableHeaderCell><TableHeaderCell>Line total</TableHeaderCell></TableRow></TableHead><TableBody>{order.items.map((item) => <TableRow key={item.id}><TableCell><p className="font-medium">{item.product_name}</p><p className="text-xs text-[var(--color-text-muted)]">{item.variation_name}</p></TableCell><TableCell>{item.requested_quantity} {item.sale_unit}</TableCell><TableCell>{item.unit_price_formatted}</TableCell><TableCell>{item.line_total_formatted}</TableCell></TableRow>)}</TableBody></Table><div className="ml-auto max-w-sm space-y-1 p-5 text-sm"><p className="flex justify-between"><span>Subtotal</span><span>{order.subtotal_formatted}</span></p><p className="flex justify-between"><span>Discount</span><span>{order.discount_formatted}</span></p><p className="flex justify-between"><span>Delivery</span><span>{order.delivery_fee_formatted}</span></p><p className="flex justify-between border-t border-[var(--color-border)] pt-2 font-semibold"><span>Total</span><span>{order.total_formatted}</span></p></div></Card>

          <Card><h2 className="text-lg font-semibold">Payment history</h2>{order.payments.length === 0 ? <p className="mt-3 text-sm text-[var(--color-text-muted)]">No payment attempts recorded.</p> : <ul className="mt-3 divide-y divide-[var(--color-border-light)]">{order.payments.map((payment) => <li key={`${payment.provider}-${payment.provider_reference}`} className="flex flex-wrap justify-between gap-2 py-3 text-sm"><span>{payment.provider} · {payment.provider_reference}</span><span>{payment.status_label}{payment.verified_at ? ` · ${new Date(payment.verified_at).toLocaleString()}` : ''}</span></li>)}</ul>}</Card>

          <Card><h2 className="text-lg font-semibold">Status history</h2><ol className="mt-3 space-y-3">{order.status_history.map((history, index) => <li key={`${history.to_status}-${history.created_at}-${index}`} className="border-l-2 border-[var(--color-border-brand)] pl-3"><p className="font-medium">{history.to_status_label}</p><p className="text-sm text-[var(--color-text-secondary)]">{history.actor ?? 'System'} · {history.created_at ? new Date(history.created_at).toLocaleString() : '—'}</p>{history.reason && <p className="text-sm text-[var(--color-text-muted)]">{history.reason}</p>}</li>)}</ol></Card>

          {canManageOrders && !order.is_pre_order && order.status !== 'cancelled' && order.status !== 'dispatched' && order.status !== 'delivered' && (
            <Card><h2 className="text-lg font-semibold">Cancel order</h2><p className="mt-1 text-sm text-[var(--color-text-secondary)]">This records an order cancellation only; it does not change payment or refund status.</p><Form {...cancelOrder.form(order.id)} className="mt-3 flex flex-wrap items-end gap-3">{({ processing }) => <><label className="flex-1 text-sm font-medium">Reason (optional)<input name="reason" maxLength={255} className="mt-1 block min-h-10 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] px-3" /></label><Button type="submit" variant="danger" disabled={processing}>Cancel order</Button></>}</Form></Card>
          )}
          <Link href={ordersIndex.url()} className="inline-flex text-sm font-medium text-[var(--color-text-brand)] hover:underline">← Back to orders</Link>
        </div>
      </AdminLayout>
    </>
  );
}
