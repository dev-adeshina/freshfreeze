import { Link } from '@inertiajs/react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Button, Card } from '../../components/ui-system';

export default function NotFound() {
  return (
    <CustomerLayout title="Page not found" description="The page you requested does not exist.">
      <Card padding="lg" className="max-w-xl">
        <p className="text-sm leading-6 text-[var(--color-text-secondary)]">Check the address or use the navigation to continue shopping.</p>
        <div className="mt-6 flex flex-wrap gap-3">
          <Link href="/"><Button>Go home</Button></Link>
          <Link href="/shop"><Button variant="secondary">Browse shop</Button></Link>
        </div>
      </Card>
    </CustomerLayout>
  );
}
