import { Head, Link } from '@inertiajs/react';
import PublicLayout from '../../layouts/PublicLayout';
import { Button, Card } from '../../components/ui-system';

export default function NotFound() {
  return (
    <PublicLayout cartCount={0}>
      <Head title="FRESH FREEZE | Page not found" />
      <section className="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8">
        <Card padding="lg" className="text-center">
          <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">404</p>
          <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold text-[var(--color-text-primary)]">Page not found</h1>
          <p className="mx-auto mt-3 max-w-md text-sm leading-7 text-[var(--color-text-secondary)]">The page you requested doesn&apos;t exist or may have been moved.</p>
          <div className="mt-6 flex flex-wrap justify-center gap-3">
            <Link href="/"><Button>Go home</Button></Link>
            <Link href="/shop"><Button variant="secondary">Browse shop</Button></Link>
          </div>
        </Card>
      </section>
    </PublicLayout>
  );
}
