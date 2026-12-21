import { Head, Link } from '@inertiajs/react';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Button, Card } from '../../components/ui-system';

export default function OrderConfirmation() {
  return (
    <PublicLayout cartCount={0}>
      <Head title="FRESH FREEZE | Order confirmed" />
      <section className="mx-auto max-w-3xl px-4 py-14 sm:px-6 lg:px-8">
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
      </section>
    </PublicLayout>
  );
}
