import CustomerLayout from '../../layouts/CustomerLayout';
import { Card } from '../../components/ui-system';

export default function Terms() {
  return (
    <CustomerLayout title="Terms & conditions" description="Placeholder terms for the customer web foundation.">
      <Card padding="lg" className="max-w-3xl">
        <div className="space-y-5 text-sm leading-7 text-[var(--color-text-secondary)]">
          <p><span className="font-semibold text-[var(--color-text-primary)]">Summary (placeholder):</span> These terms govern use of the FRESH FREEZE website and ordering services. Final legal text will be approved before launch.</p>
          <section><h2 className="text-base font-semibold text-[var(--color-text-primary)]">Orders</h2><p className="mt-2">Orders are subject to availability and confirmation. Prices are shown before checkout (placeholder).</p></section>
          <section><h2 className="text-base font-semibold text-[var(--color-text-primary)]">Delivery</h2><p className="mt-2">Delivery times are estimates and may vary by area and product availability (placeholder).</p></section>
          <section><h2 className="text-base font-semibold text-[var(--color-text-primary)]">Contact</h2><p className="mt-2">Questions about these terms can be sent through the Contact page.</p></section>
        </div>
      </Card>
    </CustomerLayout>
  );
}
