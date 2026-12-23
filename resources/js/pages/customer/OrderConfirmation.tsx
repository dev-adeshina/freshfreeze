import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { initiateBankTransfer, initiateFlutterwave, initiatePaystack, verify } from '../../actions/App/Http/Controllers/Customer/PaymentController';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Badge, Button, Card, TextInput } from '../../components/ui-system';

interface OrderSummary {
  id: number;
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

interface PaymentSummary {
  id: number;
  order_id: number;
  provider: string;
  provider_label: string;
  provider_reference: string;
  amount_formatted: string;
  currency: string;
  status: string;
  status_label: string;
  customer_reference: string | null;
  instructions?: { bank_name?: string; account_name?: string; account_number?: string; instruction?: string; authorization_url?: string } | null;
  failure_reason?: string | null;
  verified_at?: string | null;
}

type PageProps = {
  order: OrderSummary | null;
  payment: PaymentSummary | null;
  activeGateway: string;
  activeGatewayConfigured: boolean;
  flash?: { status?: string | null };
  errors?: Record<string, string>;
  [key: string]: unknown;
};

function newIdempotencyKey(): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') return crypto.randomUUID();
  return `payment-${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

export default function OrderConfirmation() {
  const { order, payment, activeGateway, activeGatewayConfigured, flash, errors } = usePage<PageProps>().props;
  const [idempotencyKey] = useState(newIdempotencyKey());
  const [customerReference, setCustomerReference] = useState(payment?.customer_reference ?? '');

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

            <div className="mt-6 space-y-4">
              {flash?.status && <Alert tone="success" title="Payment update">{flash.status}</Alert>}
              {errors?.payment && <Alert tone="danger" title="Payment issue">{errors.payment}</Alert>}

              {payment && payment.provider !== 'bank_transfer' ? (
                <Card>
                  <h2 className="text-base font-semibold text-[var(--color-text-primary)]">{payment.provider_label}</h2>
                  <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Complete checkout on {payment.provider_label}. Payment success is verified server-to-server before fulfilment.</p>
                  <div className="mt-4 space-y-2 text-sm">
                    <div className="flex justify-between gap-4"><span className="text-[var(--color-text-muted)]">Status</span><Badge tone={payment.status === 'success' ? 'success' : payment.status === 'failed' ? 'danger' : 'warning'} dot>{payment.status_label}</Badge></div>
                    <div className="flex justify-between gap-4"><span className="text-[var(--color-text-muted)]">Amount</span><span className="font-medium">{payment.amount_formatted} {payment.currency}</span></div>
                    <div className="flex justify-between gap-4"><span className="text-[var(--color-text-muted)]">Reference</span><span className="font-mono text-xs">{payment.provider_reference}</span></div>
                  </div>
                  {payment.status === 'pending' && (
                    <div className="mt-4 flex flex-wrap gap-3">
                      {payment.instructions?.authorization_url && (
                        <a href={payment.instructions.authorization_url} className="inline-flex h-11 items-center justify-center rounded-[12px] bg-[var(--color-brand-600)] px-5 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)]">
                          Continue to {payment.provider_label}
                        </a>
                      )}
                      <Button variant="secondary" onClick={() => router.post(verify(payment.id), {}, { preserveScroll: true })}>
                        Refresh payment status
                      </Button>
                    </div>
                  )}
                  {payment.status === 'success' && <div className="mt-4"><Alert tone="success" title="Payment verified">{payment.provider_label} confirmed your payment. Order fulfilment will continue separately.</Alert></div>}
                  {payment.status === 'failed' && (
                    <div className="mt-4 space-y-3">
                      <Alert tone="danger" title="Payment failed">{payment.failure_reason ?? `${payment.provider_label} could not verify this payment.`}</Alert>
                      <Button variant="secondary" onClick={() => router.post(
                        activeGateway === 'paystack' ? initiatePaystack(order.id) : activeGateway === 'flutterwave' ? initiateFlutterwave(order.id) : initiateBankTransfer(order.id),
                        { idempotency_key: newIdempotencyKey() },
                        { preserveScroll: true },
                      )}>
                        Try {activeGateway === 'paystack' ? 'Paystack' : activeGateway === 'flutterwave' ? 'Flutterwave' : 'bank transfer'} again
                      </Button>
                    </div>
                  )}
                </Card>
              ) : payment ? (
                <Card>
                  <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Bank transfer</h2>
                  <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Transfer the exact amount using this reference. A staff member will manually verify it before fulfilment.</p>
                  <div className="mt-4">
                  <div className="space-y-2 text-sm">
                    <div className="flex justify-between gap-4"><span className="text-[var(--color-text-muted)]">Status</span><Badge tone={payment.status === 'success' ? 'success' : payment.status === 'failed' ? 'danger' : 'warning'} dot>{payment.status_label}</Badge></div>
                    <div className="flex justify-between gap-4"><span className="text-[var(--color-text-muted)]">Amount</span><span className="font-medium">{payment.amount_formatted} {payment.currency}</span></div>
                    <div className="flex justify-between gap-4"><span className="text-[var(--color-text-muted)]">Reference</span><span className="font-mono text-xs">{payment.provider_reference}</span></div>
                    <div className="flex justify-between gap-4"><span className="text-[var(--color-text-muted)]">Bank</span><span className="font-medium text-right">{payment.instructions?.bank_name ?? 'Configured bank'}</span></div>
                    <div className="flex justify-between gap-4"><span className="text-[var(--color-text-muted)]">Account name</span><span className="font-medium text-right">{payment.instructions?.account_name ?? '—'}</span></div>
                    <div className="flex justify-between gap-4"><span className="text-[var(--color-text-muted)]">Account number</span><span className="font-medium">{payment.instructions?.account_number ?? '—'}</span></div>
                  </div>
                  {payment.instructions?.instruction && <p className="mt-4 text-sm leading-6 text-[var(--color-text-secondary)]">{payment.instructions.instruction}</p>}

                  {payment.status === 'pending' && (
                    <form className="mt-4 space-y-3" onSubmit={(event) => { event.preventDefault(); router.post(`/payments/${payment.id}/reference`, { customer_reference: customerReference }, { preserveScroll: true }); }}>
                      <TextInput label="Your transfer reference / narration" value={customerReference} onChange={(event) => setCustomerReference(event.target.value)} error={errors?.customer_reference} placeholder="Reference shown in your banking app" />
                      <Button type="submit">Save transfer reference</Button>
                    </form>
                  )}
                  {payment.status === 'success' && <div className="mt-4"><Alert tone="success" title="Payment verified">Your payment was verified. Order fulfilment will continue separately.</Alert></div>}
                  {payment.status === 'failed' && (
                    <div className="mt-4 space-y-3">
                      <Alert tone="danger" title="Payment not verified">{payment.failure_reason ?? 'This transfer could not be verified. You can request new transfer instructions.'}</Alert>
                      <div className="flex flex-wrap gap-3">
                        <Button variant="secondary" onClick={() => router.post(`/orders/${order.id}/payments/bank-transfer`, { idempotency_key: newIdempotencyKey() }, { preserveScroll: true })}>
                          Request new transfer instructions
                        </Button>
                        <Button variant="ghost" onClick={() => router.post(`/orders/${order.id}/payments/paystack`, { idempotency_key: newIdempotencyKey() }, { preserveScroll: true })}>
                          Pay with Paystack instead
                        </Button>
                        <Button variant="ghost" onClick={() => router.post(initiateFlutterwave(order.id), { idempotency_key: newIdempotencyKey() }, { preserveScroll: true })}>
                          Pay with Flutterwave instead
                        </Button>
                      </div>
                    </div>
                  )}
                  </div>
                </Card>
              ) : (
                <Alert tone="info" title="Next step: payment">
                  <p>{activeGatewayConfigured
                    ? `Complete payment using ${activeGateway === 'paystack' ? 'Paystack' : activeGateway === 'flutterwave' ? 'Flutterwave' : 'bank transfer'}.`
                    : 'The active payment gateway is not fully configured. Please contact support before attempting payment.'}</p>
                  <div className="mt-3 flex flex-wrap gap-3">
                    <Button disabled={!activeGatewayConfigured} onClick={() => router.post(
                      activeGateway === 'paystack' ? initiatePaystack(order.id) : activeGateway === 'flutterwave' ? initiateFlutterwave(order.id) : initiateBankTransfer(order.id),
                      { idempotency_key: idempotencyKey },
                      { preserveScroll: true },
                    )}>
                      {activeGateway === 'paystack' ? 'Pay with Paystack' : activeGateway === 'flutterwave' ? 'Pay with Flutterwave' : 'Get bank transfer details'}
                    </Button>
                  </div>
                </Alert>
              )}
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
