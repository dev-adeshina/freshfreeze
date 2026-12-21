import { Head, Link } from '@inertiajs/react';
import AccountLayout from '../../layouts/AccountLayout';
import { Badge, Card, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow } from '../../components/ui-system';
import { formatNaira, sampleOrders } from '../../data/customer/catalog';

function tone(status: string) {
  if (status === 'Delivered') return 'success' as const;
  if (status === 'Out for delivery') return 'info' as const;
  if (status === 'Cancelled') return 'danger' as const;
  return 'warning' as const;
}

export default function Orders() {
  return (
    <AccountLayout title="Order history" description="Mock past orders with statuses and totals.">
      <Head title="FRESH FREEZE | Orders" />
      <Card padding="none">
        <Table>
          <TableHead>
            <TableRow>
              <TableHeaderCell>Order</TableHeaderCell>
              <TableHeaderCell>Date</TableHeaderCell>
              <TableHeaderCell>Status</TableHeaderCell>
              <TableHeaderCell>Total</TableHeaderCell>
              <TableHeaderCell>Action</TableHeaderCell>
            </TableRow>
          </TableHead>
          <TableBody>
            {sampleOrders.map((o) => (
              <TableRow key={o.id}>
                <TableCell>
                  <p className="font-medium text-[var(--color-text-primary)]">{o.id}</p>
                  <p className="text-xs text-[var(--color-text-muted)]">{o.items.join(', ')}</p>
                </TableCell>
                <TableCell>{o.date}</TableCell>
                <TableCell><Badge tone={tone(o.status)} dot>{o.status}</Badge></TableCell>
                <TableCell className="font-medium text-[var(--color-text-primary)]">{formatNaira(o.total)}</TableCell>
                <TableCell><Link href="/track-order" className="text-sm font-medium text-[var(--color-brand-700)] hover:underline">Track</Link></TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </Card>
    </AccountLayout>
  );
}
