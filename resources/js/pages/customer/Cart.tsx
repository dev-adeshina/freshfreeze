import { Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Button, Card, EmptyState, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow } from '../../components/ui-system';
import { formatNaira, getCartLines, sampleCart } from '../../data/customer/mockCatalog';

export default function Cart() {
  const [items, setItems] = useState(sampleCart);
  const lines = useMemo(() => getCartLines(items), [items]);
  const subtotal = lines.reduce((sum, l) => sum + l.lineTotal, 0);
  const delivery = lines.length > 0 ? 1500 : 0;
  const total = subtotal + delivery;

  const updateQty = (productId: string, delta: number) => {
    setItems((prev) => prev.map((i) => i.productId === productId ? { ...i, quantity: Math.max(1, i.quantity + delta) } : i));
  };
  const remove = (productId: string) => setItems((prev) => prev.filter((i) => i.productId !== productId));

  return (
    <CustomerLayout title="Your cart" description="Review items before checkout. This cart uses local mock state only.">
      {lines.length === 0 ? (
        <EmptyState icon="🛒" title="Your cart is empty" description="Add some fresh items from the catalogue." action={<Link href="/shop"><Button>Browse shop</Button></Link>} />
      ) : (
        <div className="grid gap-6 lg:grid-cols-[1fr_360px]">
          <Card padding="none">
            <div className="border-b border-[var(--color-border)] px-5 py-4">
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Cart items</h2>
            </div>
            <Table>
              <TableHead>
                <TableRow>
                  <TableHeaderCell>Product</TableHeaderCell>
                  <TableHeaderCell>Price</TableHeaderCell>
                  <TableHeaderCell>Qty</TableHeaderCell>
                  <TableHeaderCell>Total</TableHeaderCell>
                  <TableHeaderCell><span className="sr-only">Action</span></TableHeaderCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {lines.map((line) => (
                  <TableRow key={line.productId}>
                    <TableCell>
                      <div className="flex items-center gap-3">
                        <img src={line.product.image} alt={line.product.name} className="h-12 w-12 rounded-[10px] object-cover" />
                        <div>
                          <p className="font-medium text-[var(--color-text-primary)]">{line.product.name}</p>
                          <p className="text-xs text-[var(--color-text-muted)]">{line.product.category}</p>
                        </div>
                      </div>
                    </TableCell>
                    <TableCell>{formatNaira(line.product.price)}</TableCell>
                    <TableCell>
                      <div className="inline-flex items-center rounded-[10px] border border-[var(--color-border)]">
                        <button type="button" className="h-8 w-8 text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]" onClick={() => updateQty(line.productId, -1)} aria-label={`Decrease ${line.product.name}`}>−</button>
                        <span className="w-8 text-center text-sm">{line.quantity}</span>
                        <button type="button" className="h-8 w-8 text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]" onClick={() => updateQty(line.productId, 1)} aria-label={`Increase ${line.product.name}`}>+</button>
                      </div>
                    </TableCell>
                    <TableCell className="font-medium text-[var(--color-text-primary)]">{formatNaira(line.lineTotal)}</TableCell>
                    <TableCell><button type="button" onClick={() => remove(line.productId)} className="text-sm text-[var(--color-danger)] hover:underline">Remove</button></TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>

          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Order summary</h2>
            <dl className="mt-4 space-y-3 text-sm">
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Subtotal</dt><dd className="font-medium">{formatNaira(subtotal)}</dd></div>
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Delivery (mock)</dt><dd className="font-medium">{formatNaira(delivery)}</dd></div>
              <div className="flex justify-between border-t border-[var(--color-border)] pt-3 text-base"><dt className="font-semibold text-[var(--color-text-primary)]">Total</dt><dd className="font-bold text-[var(--color-text-primary)]">{formatNaira(total)}</dd></div>
            </dl>
            <div className="mt-6 space-y-3">
              <Link href="/checkout" className="block"><Button fullWidth>Proceed to checkout</Button></Link>
              <Link href="/shop" className="block"><Button variant="secondary" fullWidth>Continue shopping</Button></Link>
            </div>
          </Card>
        </div>
      )}
    </CustomerLayout>
  );
}
