import { Link } from '@inertiajs/react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Badge, Button, Card } from '../../components/ui-system';
import { formatNaira, products } from '../../data/customer/mockCatalog';

export default function Home() {
  const featured = products.filter((p) => p.featured).slice(0, 3);
  return (
    <CustomerLayout title="Fresh frozen foods, delivered with care" description="Shop quality proteins and frozen essentials from FRESH FREEZE. This is a foundation page with mock data (no live API).">
      <section className="overflow-hidden rounded-[28px] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)]">
        <div className="grid gap-0 lg:grid-cols-2">
          <div className="p-8 sm:p-10 lg:p-12">
            <Badge tone="ice">Ibadan delivery</Badge>
            <h2 className="mt-4 font-[family-name:var(--font-heading)] text-4xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-5xl">
              Freshness you can <span className="text-[var(--color-brand-600)]">trust</span>.
            </h2>
            <p className="mt-4 max-w-lg text-base leading-7 text-[var(--color-text-secondary)]">Order beef, chicken, fish and more. Clean handling, clear pricing, and reliable local delivery.</p>
            <div className="mt-8 flex flex-wrap gap-3">
              <Link href="/shop"><Button size="lg">Browse catalogue</Button></Link>
              <Link href="/about"><Button variant="secondary" size="lg">Learn about us</Button></Link>
            </div>
            <div className="mt-8 flex flex-wrap gap-6 text-sm text-[var(--color-text-secondary)]">
              <span className="flex items-center gap-2"><span className="h-2 w-2 rounded-full bg-[var(--color-success)]" />Quality-checked</span>
              <span className="flex items-center gap-2"><span className="h-2 w-2 rounded-full bg-[var(--color-ice-500)]" />Properly frozen</span>
              <span className="flex items-center gap-2"><span className="h-2 w-2 rounded-full bg-[var(--color-brand-500)]" />Ibadan focused</span>
            </div>
          </div>
          <div className="min-h-[280px] bg-[linear-gradient(135deg,var(--color-brand-50),var(--color-ice-50))] p-8 lg:p-10">
            <div className="grid h-full content-center gap-4 sm:grid-cols-2">
              {[
                { label: 'Categories', value: '6+' },
                { label: 'Order tracking', value: 'Live-ready' },
                { label: 'Pickup & delivery', value: 'Flexible' },
                { label: 'Support', value: 'Mon–Sat' },
              ].map((s) => (
                <div key={s.label} className="rounded-[18px] border border-white/70 bg-white/80 p-5 shadow-[var(--shadow-xs)]">
                  <p className="text-sm text-[var(--color-text-muted)]">{s.label}</p>
                  <p className="mt-1 text-xl font-semibold text-[var(--color-text-primary)]">{s.value}</p>
                </div>
              ))}
            </div>
          </div>
        </div>
      </section>

      <section className="mt-10">
        <div className="flex items-end justify-between gap-4">
          <div>
            <h2 className="font-[family-name:var(--font-heading)] text-2xl font-bold text-[var(--color-text-primary)]">Featured products</h2>
            <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Popular picks from our catalogue (mock data).</p>
          </div>
          <Link href="/shop" className="text-sm font-medium text-[var(--color-brand-700)] hover:underline">View all</Link>
        </div>
        <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {featured.map((product) => (
            <Card key={product.id} padding="none" interactive className="overflow-hidden">
              <img src={product.image} alt={product.name} className="h-48 w-full object-cover" loading="lazy" />
              <div className="p-5">
                <div className="flex items-start justify-between gap-3">
                  <div>
                    <p className="text-xs font-medium uppercase tracking-wide text-[var(--color-text-muted)]">{product.category}</p>
                    <h3 className="mt-1 text-base font-semibold text-[var(--color-text-primary)]">{product.name}</h3>
                  </div>
                  <Badge tone={product.stock === 'in_stock' ? 'success' : product.stock === 'low_stock' ? 'warning' : 'neutral'} dot>
                    {product.stock === 'in_stock' ? 'In stock' : product.stock === 'low_stock' ? 'Low stock' : 'Out of stock'}
                  </Badge>
                </div>
                <p className="mt-3 text-lg font-semibold text-[var(--color-text-primary)]">{formatNaira(product.price)} <span className="text-sm font-normal text-[var(--color-text-muted)]">/ {product.unit}</span></p>
                <div className="mt-4">
                  <Link href={`/products/${product.id}`}><Button variant="secondary" fullWidth>View product</Button></Link>
                </div>
              </div>
            </Card>
          ))}
        </div>
      </section>
    </CustomerLayout>
  );
}
