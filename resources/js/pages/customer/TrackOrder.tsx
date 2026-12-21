import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import AccountLayout from '../../layouts/AccountLayout';
import { Badge, Card, TextInput, Button, Alert } from '../../components/ui-system';
import { formatNaira, sampleOrders, type OrderStatus } from '../../data/customer/catalog';

const steps: OrderStatus[] = ['Placed', 'Confirmed', 'Processing', 'Packed', 'Out for delivery', 'Delivered'];

export default function TrackOrder() {
  const [orderId, setOrderId] = useState('FF-2041');
  const [query, setQuery] = useState('FF-2041');
  const order = sampleOrders.find((o) => o.id.toLowerCase() === query.trim().toLowerCase()) ?? sampleOrders[0];
  const statusIndex = steps.indexOf(order.status);
  const currentIndex = statusIndex >= 0 ? statusIndex : 4;

  return (
    <AccountLayout title="Track your order" description="Follow a mock order from confirmation to delivery.">
      <Head title="FRESH FREEZE | Track order" />
      <div className="grid gap-6 xl:grid-cols-[1fr_320px]">
        <Card>
          <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div className="max-w-sm flex-1">
              <TextInput label="Order ID" value={orderId} onChange={(e) => setOrderId(e.target.value)} placeholder="e.g. FF-2041" />
            </div>
            <Button onClick={() => setQuery(orderId)}>Track</Button>
          </div>
          {!sampleOrders.some((o) => o.id.toLowerCase() === query.trim().toLowerCase()) && query.trim() !== '' && (
            <div className="mt-4"><Alert tone="info">Showing sample order (mock). Try FF-2041, FF-2035, or FF-2028.</Alert></div>
          )}
          <div className="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--color-border)] pt-5">
            <div>
              <p className="text-sm text-[var(--color-text-muted)]">Order</p>
              <p className="text-xl font-bold text-[var(--color-text-primary)]">{order.id}</p>
            </div>
            <Badge tone={order.status === 'Delivered' ? 'success' : 'info'}>{order.status}</Badge>
          </div>
          <div className="mt-8 space-y-6">
            {steps.map((step, idx) => {
              const done = idx <= currentIndex;
              const current = idx === currentIndex;
              return (
                <div key={step} className="flex gap-4">
                  <div className="flex flex-col items-center">
                    <div className={`flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold ${done ? 'bg-[var(--color-brand-600)] text-white' : 'border border-[var(--color-border)] bg-[var(--color-surface-soft)] text-[var(--color-text-muted)]'}`}>{done ? '✓' : idx + 1}</div>
                    {idx < steps.length - 1 && <div className={`mt-1 h-8 w-px ${idx < currentIndex ? 'bg-[var(--color-brand-400)]' : 'bg-[var(--color-border)]'}`} />}
                  </div>
                  <div className="pb-2">
                    <p className={`text-sm font-semibold ${current ? 'text-[var(--color-brand-700)]' : done ? 'text-[var(--color-text-primary)]' : 'text-[var(--color-text-muted)]'}`}>{step}</p>
                    <p className="text-xs text-[var(--color-text-muted)]">{current ? 'Current status (mock).' : done ? 'Completed (mock timestamp)' : 'Pending'}</p>
                  </div>
                </div>
              );
            })}
          </div>
        </Card>

        <div className="space-y-4">
          <Card>
            <h3 className="font-semibold text-[var(--color-text-primary)]">Delivery details</h3>
            <p className="mt-3 text-sm text-[var(--color-text-secondary)]">Amina Ogunleye</p>
            <p className="text-sm text-[var(--color-text-secondary)]">12, Awolowo Avenue, Bodija</p>
            <p className="mt-2 text-sm text-[var(--color-text-muted)]">Window: Same-day (2-4 hrs)</p>
          </Card>
          <Card>
            <h3 className="font-semibold text-[var(--color-text-primary)]">Items</h3>
            <ul className="mt-3 space-y-2 text-sm text-[var(--color-text-secondary)]">
              {order.items.map((item) => (
                <li key={item} className="flex justify-between gap-3"><span>{item}</span></li>
              ))}
            </ul>
            <div className="mt-3 flex justify-between border-t border-[var(--color-border)] pt-3 text-sm font-semibold"><span>Total</span><span className="text-[var(--color-text-price)]">{formatNaira(order.total)}</span></div>
          </Card>
          <Link href="/orders" className="block"><Button variant="secondary" fullWidth>Back to orders</Button></Link>
        </div>
      </div>
    </AccountLayout>
  );
}
