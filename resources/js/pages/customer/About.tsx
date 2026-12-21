import { Link } from '@inertiajs/react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Button, Card } from '../../components/ui-system';

export default function About() {
  return (
    <CustomerLayout title="About FRESH FREEZE" description="We provide quality frozen foods with care, hygiene, and reliable service in Ibadan.">
      <div className="grid gap-6 lg:grid-cols-2">
        <Card padding="lg">
          <h2 className="font-[family-name:var(--font-heading)] text-xl font-bold text-[var(--color-text-primary)]">Our promise</h2>
          <p className="mt-3 text-sm leading-7 text-[var(--color-text-secondary)]">FRESH FREEZE was built to make it easy for homes and businesses to buy clean, properly handled frozen proteins. We focus on quality sourcing, cold-chain handling, and clear communication from order to delivery.</p>
          <p className="mt-3 text-sm leading-7 text-[var(--color-text-secondary)]">This customer web foundation is a placeholder experience using mock data while the product and backend are being built.</p>
          <div className="mt-6"><Link href="/shop"><Button>Browse products</Button></Link></div>
        </Card>
        <div className="grid gap-4 sm:grid-cols-2">
          {[
            { title: 'Quality first', body: 'Carefully selected products handled with hygiene in mind.' },
            { title: 'Cold-chain care', body: 'Frozen items are stored and prepared to maintain freshness.' },
            { title: 'Transparent pricing', body: 'Clear pricing and order summaries before checkout.' },
            { title: 'Local service', body: 'Built for Ibadan customers with practical delivery options.' },
          ].map((item) => (
            <Card key={item.title}>
              <h3 className="text-base font-semibold text-[var(--color-text-primary)]">{item.title}</h3>
              <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">{item.body}</p>
            </Card>
          ))}
        </div>
      </div>
    </CustomerLayout>
  );
}
