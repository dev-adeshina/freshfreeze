import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import { index as ordersIndex, show as showOrder } from '@/actions/App/Http/Controllers/Admin/Order/OrderController';
import { useRealtimeRefresh } from '../../lib/useRealtimeRefresh';
import { Alert, Badge, Button, Card, EmptyState, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow, TextInput } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';

type OrderRow = {
  id: number;
  order_number: string;
  customer_name: string;
  customer_phone: string;
  status: string;
  status_label: string;
  total_formatted: string;
  item_count: number;
  created_at: string | null;
};

type PageProps = {
  orders: { data: OrderRow[]; links: Array<{ url: string | null; label: string; active: boolean }> };
  filters: { q: string; status: string };
  statusOptions: Array<{ id: string; label: string }>;
  canManageOrders: boolean;
  flash?: { status?: string | null };
  [key: string]: unknown;
};

function statusTone(status: string) {
  if (status === 'delivered') return 'success' as const;
  if (status === 'cancelled') return 'danger' as const;
  if (status === 'pending_payment') return 'warning' as const;
  return 'info' as const;
}

export default function AdminOrders({ orders, filters, statusOptions, canManageOrders }: PageProps) {
  const { flash } = usePage<PageProps>().props;
  const refresh = useCallback(() => {
    router.reload({ only: ['orders'] });
  }, []);

  useRealtimeRefresh('staff.operations', '.order.updated', refresh);

  return (
    <>
      <Head title="Admin orders" />
      <AdminLayout
        title="Orders"
        description="Search orders, inspect purchase snapshots, and follow each order through its permitted lifecycle."
        breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Operations' }, { label: 'Orders' }]}
        notice={flash?.status ? <Alert tone="success" title="Updated">{flash.status}</Alert> : undefined}
      >
        <div className="space-y-5">
          <Card>
            <Form {...ordersIndex.form()} className="grid gap-3 sm:grid-cols-[minmax(0,1fr)_220px_auto]">
              <TextInput label="Search orders" name="q" placeholder="Order number, customer or phone" defaultValue={filters.q} />
              <label className="block text-sm font-medium text-[var(--color-text-primary)]">
                Status
                <select name="status" defaultValue={filters.status} className="mt-1.5 block min-h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                  <option value="">All statuses</option>
                  {statusOptions.map((status) => <option key={status.id} value={status.id}>{status.label}</option>)}
                </select>
              </label>
              <div className="flex items-end"><Button type="submit">Search</Button></div>
            </Form>
          </Card>

          {orders.data.length === 0 ? (
            <Card><EmptyState icon="⌕" title="No orders found" description="Try another order number, customer, phone number, or status." /></Card>
          ) : (
            <Card padding="none">
              <Table>
                <TableHead><TableRow><TableHeaderCell>Order</TableHeaderCell><TableHeaderCell>Customer</TableHeaderCell><TableHeaderCell>Items</TableHeaderCell><TableHeaderCell>Total</TableHeaderCell><TableHeaderCell>Status</TableHeaderCell><TableHeaderCell>Placed</TableHeaderCell></TableRow></TableHead>
                <TableBody>
                  {orders.data.map((order) => (
                    <TableRow key={order.id}>
                      <TableCell><Link className="font-semibold text-[var(--color-text-brand)] hover:underline" href={showOrder.url(order.id)}>{order.order_number}</Link></TableCell>
                      <TableCell><p className="font-medium">{order.customer_name}</p><p className="text-xs text-[var(--color-text-muted)]">{order.customer_phone}</p></TableCell>
                      <TableCell>{order.item_count}</TableCell>
                      <TableCell>{order.total_formatted}</TableCell>
                      <TableCell><Badge tone={statusTone(order.status)}>{order.status_label}</Badge></TableCell>
                      <TableCell>{order.created_at ? new Date(order.created_at).toLocaleString() : '—'}</TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </Card>
          )}

          {orders.links.length > 3 && (
            <nav aria-label="Order pages" className="flex flex-wrap gap-2">
              {orders.links.map((link, index) => link.url ? (
                <Link key={`${link.label}-${index}`} href={link.url} className={`rounded-[var(--radius-sm)] border px-3 py-2 text-sm ${link.active ? 'border-[var(--color-brand-600)] bg-[var(--color-brand-600)] text-white' : 'border-[var(--color-border)] bg-white text-[var(--color-text-secondary)]'}`}>
                  {link.label.replace('&laquo;', '‹').replace('&raquo;', '›')}
                </Link>
              ) : <span key={`${link.label}-${index}`} className="px-3 py-2 text-sm text-[var(--color-text-muted)]">{link.label.replace('&laquo;', '‹').replace('&raquo;', '›')}</span>)}
            </nav>
          )}

          {!canManageOrders && <Alert tone="info">You have read-only access to orders. Order lifecycle changes require the orders.manage permission.</Alert>}
        </div>
      </AdminLayout>
    </>
  );
}
