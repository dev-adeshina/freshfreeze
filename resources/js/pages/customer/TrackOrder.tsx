import { useState } from 'react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Alert, Badge, Button, Card, TextInput } from '../../components/ui-system';
import { formatNaira, sampleOrders, statusLabel, statusTone } from '../../data/customer/mockCatalog';

const steps = ['Pending', 'Processing', 'Out for delivery', 'Delivered'] as const;

function stepIndex(status: string): number {
  const map: Record<string, number> = { pending: 0, processing: 1, out_for_delivery: 2, delivered: 3, cancelled: -1 };
  return map[status] ?? 0;
}

export default function TrackOrder() {
  const [orderId, setOrderId] = useState('FF-2043');
  const [query, setQuery] = useState('FF-2043');
  const order = sampleOrders.find((o) => o.id.toLowerCase() === query.trim().toLowerCase());
  const current = order ? stepIndex(order.status) : -1;

  return (
    <CustomerLayout title="Track order" description="Enter an order ID to see a mock status timeline." variant="account">
      <div className="grid gap-6 lg:grid-cols-[360px_1fr]">
        <Card>
          <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Find your order</h2>
          <div className="mt-4 space-y-4">
            <TextInput label="Order ID" value={orderId} onChange={(e) => setOrderId(e.target.value)} placeholder="e.g. FF-2043" hint="Try FF-2043, FF-2035, or FF-2028" />
            <Button fullWidth onClick={() => setQuery(orderId)}>Track</Button>
          </div>
        </Card>

        <Card>
          {!order ? (
            <Alert tone="warning" title="Order not found">No mock order matches <span className="font-medium">{query}</span>. Try one of the sample IDs.</Alert>
          ) : (
            <div>
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <p className="text-sm text-[var(--color-text-muted)]">Order ID</p>
                  <p className="text-xl font-semibold text-[var(--color-text-primary)]">{order.id}</p>
                  <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Placed {order.date} • {formatNaira(order.total)}</p>
                </div>
                <Badge tone={statusTone(order.status)} dot>{statusLabel(order.status)}</Badge>
              </div>

              {order.status === 'cancelled' ? (
                <div className="mt-6"><Alert tone="danger" title="Order cancelled">This order was cancelled (mock state).</Alert></div>
              ) : (
                <ol className="mt-8 space-y-5">
                  {steps.map((step, idx) => {
                    const done = idx <= current;
                    const active = idx === current;
                    return (
                      <li key={step} className="flex gap-4">
                        <div className="flex flex-col items-center">
                          <span className={`flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold ${done ? 'bg-[var(--color-brand-600)] text-white' : 'bg-[var(--color-surface-muted)] text-[var(--color-text-muted)]'}`}>{done ? '✓' : idx + 1}</span>
                          {idx < steps.length - 1 && <span className={`mt-1 h-8 w-px ${idx < current ? 'bg-[var(--color-brand-400)]' : 'bg-[var(--color-border)]'}`} />}
                        </div>
                        <div className="pt-1">
                          <p className={`text-sm font-medium ${active ? 'text-[var(--color-brand-700)]' : done ? 'text-[var(--color-text-primary)]' : 'text-[var(--color-text-muted)]'}`}>{step}</p>
                          <p className="text-xs text-[var(--color-text-muted)]">{active ? 'Current status' : done ? 'Completed' : 'Pending'}</p>
                        </div>
                      </li>
                    );
                  })}
                </ol>
              )}
            </div>
          )}
        </Card>
      </div>
    </CustomerLayout>
  );
}
