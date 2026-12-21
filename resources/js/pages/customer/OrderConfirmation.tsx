import { Link } from '@inertiajs/react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Alert, Button, Card } from '../../components/ui-system';

export default function OrderConfirmation() {
  return (
    <CustomerLayout title="Order placed" description="This is a mock confirmation screen. No real order was created.">
      <Card padding="lg" className="max-w-2xl">
        <div className="flex items-start gap-4">
          <div className="flex h-12 w-12 items-center justify-center rounded-full bg-[var(--color-success-bg)] text-xl text-[var(--color-success)]">✓</div>
          <div>
            <h2 className="text-xl font-semibold text-[var(--color-text-primary)]">Thank you for your order</h2>
            <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">Your mock order <span className="font-semibold text-[var(--color-text-primary)]">FF-2044</span> has been received. In a live system, you would receive updates by SMS/WhatsApp.</p>
          </div>
        </div>
        <div className="mt-6"><Alert tone="info" title="Foundation placeholder">No backend, payment, or notification integration is connected in this unit.</Alert></div>
        <div className="mt-6 flex flex-wrap gap-3">
          <Link href="/orders"><Button>View orders</Button></Link>
          <Link href="/track-order"><Button variant="secondary">Track order</Button></Link>
          <Link href="/shop"><Button variant="ghost">Continue shopping</Button></Link>
        </div>
      </Card>
    </CustomerLayout>
  );
}
