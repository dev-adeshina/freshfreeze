import { Head, Link, usePage } from '@inertiajs/react';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Badge, Button, Card } from '../../components/ui-system';

interface OrderSummary {
  order_number: string;
  status: string;
  status_label: string;
  customer: { name: string; phone: string; email: string | null };
  delivery: {
    zone: string;
    window: string | null;
    street: string;
    city: string;
    state: string;
    landmark: string | null;
    notes: string | null;
  };
  subtotal_formatted: string;
  discount_formatted: string;
  delivery_fee_formatted: string;
  total_formatted: string;
  currency: string;
  is_pre_order: boolean;
  next_payment_state: string;
  payment_methods: Array<{ value: string; label: string }>;
  items: Array<{
    id: number;
    product_name: string;
    variation_name: string;
    sale_unit: string;
    requested_quantity: string;
    unit_price_formatted: string;
    line_total_formatted: string;
    is_pre_order: boolean;
  }>;
}

type PageProps = {
  order: OrderSummary | null;
  [key: string]: unknown;
};

export default function OrderConfirmation() {
  const { order } = usePage<PageProps>().props;

  return (
    <PublicLayout cartCount={0}>
      <Head title="FRESH FREEZE | Order placed" />
      <section className="mx-auto max-w-3xl px-4 py-14 sm:px-6 lg:px-8">
        {order ? (
          <Card padding="lg">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <div>
                <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-processing)] uppercase">Awaiting payment</p>
                <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold text-[var(--color-text-primary)]">Order placed</h1>
              </div>
              <Badge tone="warning" dot>{order.status_label}</Badge>
            </div>
            <p className="mt-3 text-sm leading-7 text-[var(--color-text-secondary)]">
              Your order and itemized price/delivery snapshots are saved. Complete payment to confirm it for fulfilment; no payment has been taken yet.
            </p>

            <div className="mt-6 rounded-[16px] bg-[var(--color-surface-soft)] p-5 text-sm">
              <div className="flex justify-between"><span className="text-[var(--color-text-muted)]">Order number</span><span className="font-semibold">{order.order_number}</span></div>
              <div className="mt-2 flex justify-between"><span className="text-[var(--color-text-muted)]">Customer</span><span className="font-medium">{order.customer.name} · {order.customer.phone}</span></div>
              <div className="mt-2 flex justify-between"><span className="text-[var(--color-text-muted)]">Delivery</span><span className="font-medium text-right">{order.delivery.zone} · {order.delivery.window ?? 'Standard'}</span></div>
              <div className="mt-2 flex justify-between gap-4"><span className="text-[var(--color-text-muted)]">Address</span><span className="font-medium text-right">{order.delivery.street}, {order.delivery.city}, {order.delivery.state}</span></div>
            </div>

            <h2 className="mt-7 text-base font-semibold text-[var(--color-text-primary)]">Items</h2>
            <ul className="mt-3 divide-y divide-[var(--color-border)] text-sm">
              {order.items.map((item) => (
                <li key={item.id} className="flex justify-between gap-4 py-3">
                  <div>
                    <p className="font-medium text-[var(--color-text-primary)]">{item.product_name} · {item.variation_name}</p>
                    <p className="text-xs text-[var(--color-text-muted)]">
                      {item.requested_quantity} {item.sale_unit} × {item.unit_price_formatted}
                      {item.is_pre_order && ' · Pre-order candidate (awaiting payment & manual release)'}
                    </p>
                  </div>
                  <span className="font-medium">{item.line_total_formatted}</span>
                </li>
              ))}
            </ul>

            <dl className="mt-4 space-y-2 border-t border-[var(--color-border)] pt-4 text-sm">
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Subtotal</dt><dd>{order.subtotal_formatted}</dd></div>
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Discount</dt><dd>{order.discount_formatted}</dd></div>
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Delivery fee</dt><dd>{order.delivery_fee_formatted}</dd></div>
              <div className="flex justify-between pt-2 text-base font-semibold text-[var(--color-text-primary)]"><dt>Total due</dt><dd className="text-[var(--color-text-price)]">{order.total_formatted}</dd></div>
            </dl>

            <div className="mt-6">
              <Alert tone="info" title="Next step: payment">
                Payment methods: {order.payment_methods.map((method) => method.label).join(', ')}. Provider calls and payment verification are handled in the payment units.
              </Alert>
            </div>

            <div className="mt-7 flex flex-wrap justify-center gap-3">
              <Link href="/track-order"><Button>Track this order</Button></Link>
              <Link href="/shop"><Button variant="secondary">Continue shopping</Button></Link>
            </div>
          </Card>
        ) : (
          <Card padding="lg" className="text-center">
            <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[var(--color-success-bg)] text-3xl text-[var(--color-success)]">✓</div>
            <p className="mt-5 text-xs font-semibold tracking-[0.18em] text-[var(--color-success)] uppercase">Mock order placed</p>
            <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold text-[var(--color-text-primary)]">Thank you for your order!</h1>
            <p className="mx-auto mt-3 max-w-md text-sm leading-7 text-[var(--color-text-secondary)]">This confirms the prototype checkout flow. No real order, payment, or delivery was created.</p>
            <div className="mx-auto mt-6 max-w-md rounded-[16px] bg-[var(--color-surface-soft)] p-5 text-left text-sm">
              <div className="flex justify-between"><span className="text-[var(--color-text-muted)]">Order ID</span><span className="font-semibold">FF-2044 (mock)</span></div>
              <div className="mt-2 flex justify-between"><span className="text-[var(--color-text-muted)]">Status</span><span className="font-medium text-[var(--color-processing)]">Payment confirmed (mock)</span></div>
              <div className="mt-2 flex justify-between"><span className="text-[var(--color-text-muted)]">Delivery zone</span><span className="font-medium">Bodija, Ibadan</span></div>
            </div>
            <div className="mt-6"><Alert tone="info" title="Foundation placeholder">No backend, payment, or notification integration is connected in this unit.</Alert></div>
            <div className="mt-7 flex flex-wrap justify-center gap-3">
              <Link href="/track-order"><Button>Track this order</Button></Link>
              <Link href="/shop"><Button variant="secondary">Continue shopping</Button></Link>
            </div>
          </Card>
        )}
      </section>
    </PublicLayout>
  );
}
