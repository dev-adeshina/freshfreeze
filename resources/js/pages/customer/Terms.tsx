import { Head } from '@inertiajs/react';
import PublicLayout from '../../layouts/PublicLayout';
import { Card } from '../../components/ui-system';

export default function Terms() {
  return (
    <PublicLayout>
      <Head title="FRESH FREEZE | Terms & conditions" />
      <section className="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Legal</p>
        <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)]">Terms &amp; Conditions</h1>
        <p className="mt-2 text-sm text-[var(--color-text-muted)]">Last updated: December 2026 (placeholder)</p>
        <Card padding="lg" className="mt-8 space-y-6">
          <div><h2 className="text-base font-semibold text-[var(--color-text-primary)]">1. Orders</h2><p className="mt-2 text-sm leading-7 text-[var(--color-text-secondary)]">Orders are subject to availability and confirmation. Prices are shown in Naira and may change before an order is placed. (Placeholder copy.)</p></div>
          <div><h2 className="text-base font-semibold text-[var(--color-text-primary)]">2. Pricing and payment</h2><p className="mt-2 text-sm leading-7 text-[var(--color-text-secondary)]">Displayed prices are per kilogram unless stated otherwise. Delivery fees may apply based on location. (Placeholder copy.)</p></div>
          <div><h2 className="text-base font-semibold text-[var(--color-text-primary)]">3. Delivery</h2><p className="mt-2 text-sm leading-7 text-[var(--color-text-secondary)]">Delivery times are estimates and depend on location, product availability, and confirmation. (Placeholder copy.)</p></div>
          <div><h2 className="text-base font-semibold text-[var(--color-text-primary)]">4. Contact</h2><p className="mt-2 text-sm leading-7 text-[var(--color-text-secondary)]">Questions about these terms can be sent to hello@freshfreeze.ng.</p></div>
        </Card>
      </section>
    </PublicLayout>
  );
}
