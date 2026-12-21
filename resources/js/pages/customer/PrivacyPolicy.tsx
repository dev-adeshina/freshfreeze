import { Head } from '@inertiajs/react';
import PublicLayout from '../../layouts/PublicLayout';
import { Card } from '../../components/ui-system';

export default function PrivacyPolicy() {
  return (
    <PublicLayout>
      <Head title="FRESH FREEZE | Privacy policy" />
      <section className="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Legal</p>
        <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)]">Privacy Policy</h1>
        <p className="mt-2 text-sm text-[var(--color-text-muted)]">Last updated: December 2026 (placeholder)</p>
        <Card padding="lg" className="mt-8 space-y-6">
          <div><h2 className="text-base font-semibold text-[var(--color-text-primary)]">1. Information we collect</h2><p className="mt-2 text-sm leading-7 text-[var(--color-text-secondary)]">We may collect contact information (name, phone number, email), delivery addresses, and order details needed to process and deliver your orders. (Placeholder copy.)</p></div>
          <div><h2 className="text-base font-semibold text-[var(--color-text-primary)]">2. How we use your information</h2><p className="mt-2 text-sm leading-7 text-[var(--color-text-secondary)]">We use your information to fulfill orders, communicate delivery updates, provide support, and improve our services. (Placeholder copy.)</p></div>
          <div><h2 className="text-base font-semibold text-[var(--color-text-primary)]">3. Data sharing</h2><p className="mt-2 text-sm leading-7 text-[var(--color-text-secondary)]">We do not sell personal data. We may share necessary information with delivery and payment partners when required to complete your order. (Placeholder copy.)</p></div>
          <div><h2 className="text-base font-semibold text-[var(--color-text-primary)]">4. Contact</h2><p className="mt-2 text-sm leading-7 text-[var(--color-text-secondary)]">For privacy questions, contact hello@freshfreeze.ng.</p></div>
        </Card>
      </section>
    </PublicLayout>
  );
}
