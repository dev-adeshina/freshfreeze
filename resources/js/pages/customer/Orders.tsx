import { Head, Link, usePage } from '@inertiajs/react';
import AccountLayout from '../../layouts/AccountLayout';
import { Badge, Card, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow } from '../../components/ui-system';

interface CustomerOrder {
  id: number;
  order_number: string;
  status: string;
  status_label: string;
  created_at: string | null;
}

type PageProps = {
  orders: CustomerOrder[];
  [key: string]: unknown;
};

function formatDate(value: string | null): string {
  if (!value) return '—';

  return new Date(value).toLocaleDateString('en-NG', {
    dateStyle: 'medium',
    timeZone: 'Africa/Lagos',
  });
}

function tone(status: string) {
  if (status === 'delivered') return 'success' as const;
  if (status === 'cancelled') return 'danger' as const;
  return 'info' as const;
}

export default function Orders() {
  const { orders } = usePage<PageProps>().props;

  return (
    <AccountLayout title="Order history" description="View your orders and follow their current progress.">
      <Head title="FRESH FREEZE | Orders" />
      {orders.length > 0 ? (
        <Card padding="none">
          <Table>
            <TableHead>
              <TableRow>
                <TableHeaderCell>Order</TableHeaderCell>
                <TableHeaderCell>Date</TableHeaderCell>
                <TableHeaderCell>Status</TableHeaderCell>
                <TableHeaderCell>Action</TableHeaderCell>
              </TableRow>
            </TableHead>
            <TableBody>
              {orders.map((order) => (
                <TableRow key={order.id}>
                  <TableCell><p className="font-medium text-[var(--color-text-primary)]">{order.order_number}</p></TableCell>
                  <TableCell>{formatDate(order.created_at)}</TableCell>
                  <TableCell><Badge tone={tone(order.status)} dot>{order.status_label}</Badge></TableCell>
                  <TableCell>
                    <Link href={`/track-order?order=${order.id}`} className="text-sm font-medium text-[var(--color-brand-700)] hover:underline">
                      Track order
                    </Link>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </Card>
      ) : (
        <Card>
          <h2 className="font-semibold text-[var(--color-text-primary)]">No orders to show</h2>
          <p className="mt-2 text-sm text-[var(--color-text-secondary)]">
            Sign in to see orders placed on your account, or browse the shop to place an order.
          </p>
          <Link href="/shop" className="mt-4 inline-flex text-sm font-semibold text-[var(--color-brand-700)] hover:underline">
            Browse the shop
          </Link>
        </Card>
      )}
    </AccountLayout>
  );
}
