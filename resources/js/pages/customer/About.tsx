import { Head, Link } from '@inertiajs/react';
import PublicLayout from '../../layouts/PublicLayout';
import { Button, Card } from '../../components/ui-system';

export default function About() {
  return (
    <PublicLayout>
      <Head title="FRESH FREEZE | About" />
      <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div className="max-w-3xl">
          <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">About</p>
          <h1 className="mt-2 font-[family-name:var(--font-heading)] text-4xl font-bold tracking-tight text-[var(--color-text-primary)]">Freshness, handled with care</h1>
          <p className="mt-4 text-base leading-7 text-[var(--color-text-secondary)]">FRESH FREEZE is an Ibadan-based frozen protein brand focused on quality, hygiene, and exact quantity.</p>
        </div>
        <div className="mt-8 overflow-hidden rounded-[24px] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)]">
          <img src="https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=1400&q=80" alt="Premium protein cuts" className="h-72 w-full object-cover" />
          <div className="grid gap-8 p-6 sm:p-8 lg:grid-cols-2">
            <div>
              <h2 className="text-xl font-semibold text-[var(--color-text-primary)]">Our story</h2>
              <p className="mt-3 text-sm leading-7 text-[var(--color-text-secondary)]">We started FRESH FREEZE to solve a simple problem: buying frozen proteins shouldn&apos;t feel uncertain. Customers deserve clean cuts, honest weight, and clear prices.</p>
              <p className="mt-3 text-sm leading-7 text-[var(--color-text-secondary)]">From everyday meals to parties and food businesses, we make it easy to order quality proteins and get them delivered cold across Ibadan.</p>
              <Link href="/shop" className="mt-5 inline-block"><Button>Shop products</Button></Link>
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
              {[
                { title: 'Quality', text: 'Carefully sourced proteins handled with hygiene.' },
                { title: 'Exact quantity', text: 'What you order is what you get — weighed accurately.' },
                { title: 'Cold-chain', text: 'Frozen handling that protects freshness and taste.' },
                { title: 'Ibadan-focused', text: 'Reliable local delivery and friendly support.' },
              ].map((v) => (
                <Card key={v.title} padding="sm" className="bg-[var(--color-surface-soft)]">
                  <p className="font-semibold text-[var(--color-text-primary)]">{v.title}</p>
                  <p className="mt-1 text-sm leading-6 text-[var(--color-text-secondary)]">{v.text}</p>
                </Card>
              ))}
            </div>
          </div>
        </div>
      </section>
    </PublicLayout>
  );
}
