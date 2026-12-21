import CustomerLayout from '../../layouts/CustomerLayout';
import { Card } from '../../components/ui-system';

export default function PrivacyPolicy() {
  return (
    <CustomerLayout title="Privacy policy" description="Placeholder policy for the customer web foundation.">
      <Card padding="lg" className="max-w-3xl">
        <div className="space-y-5 text-sm leading-7 text-[var(--color-text-secondary)]">
          <p><span className="font-semibold text-[var(--color-text-primary)]">Summary (placeholder):</span> FRESH FREEZE respects customer privacy. This page will be replaced with approved legal copy before launch.</p>
          <section><h2 className="text-base font-semibold text-[var(--color-text-primary)]">Information we collect</h2><p className="mt-2">Contact details, delivery details, and order information needed to fulfill orders (placeholder).</p></section>
          <section><h2 className="text-base font-semibold text-[var(--color-text-primary)]">How we use information</h2><p className="mt-2">To process orders, communicate updates, and improve service quality (placeholder).</p></section>
          <section><h2 className="text-base font-semibold text-[var(--color-text-primary)]">Contact</h2><p className="mt-2">For privacy questions, contact FRESH FREEZE through the Contact page.</p></section>
        </div>
      </Card>
    </CustomerLayout>
  );
}
