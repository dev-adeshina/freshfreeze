import { Link } from '@inertiajs/react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Badge, Button, Card, EmptyState, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow } from '../../components/ui-system';
import { formatNaira, sampleOrders, statusLabel, statusTone } from '../../data/customer/mockCatalog';

export default function Orders() {
  const orders = sampleOrders;
  return (
    <CustomerLayout title="My orders" description="Track your recent orders. Data shown is mock/local." variant="account" actions={<Link href="/shop"><Button variant="secondary">Shop again</Button></Link>}>
      {orders.length === 0 ? (
        <EmptyState icon="📦" title="No orders yet" description="Your placed orders will appear here." action={<Link href="/shop"><Button>Start shopping</Button></Link>} />
      ) : (
        <Card padding="none">
          <Table>
            <TableHead>
              <TableRow>
                <TableHeaderCell>Order</TableHeaderCell>
                <TableHeaderCell>Date</TableHeaderCell>
                <TableHeaderCell>Status</TableHeaderCell>
                <TableHeaderCell>Total</TableHeaderCell>
                <TableHeaderCell>Items</TableHeaderCell>
              </TableRow>
            </TableHead>
            <TableBody>
              {orders.map((order) => (
                <TableRow key={order.id}>
                  <TableCell className="font-medium text-[var(--color-text-primary)]">{order.id}</TableCell>
                  <TableCell>{order.date}</TableCell>
                  <TableCell><Badge tone={statusTone(order.status)} dot>{statusLabel(order.status)}</Badge></TableCell>
                  <TableCell>{formatNaira(order.total)}</TableCell>
                  <TableCell className="text-[var(--color-text-secondary)]">{order.items.map((i) => `${i.name} x${i.quantity}`).join(', ')}</TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </Card>
      )}
    </CustomerLayout>
  );
}
