import { Head, Link, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import PublicLayout from '../../layouts/PublicLayout';
import { Badge, Button, EmptyState, TextInput, Select } from '../../components/ui-system';
import { categories, formatNaira, getProductsByCategory, products } from '../../data/customer/catalog';
import { addCartLine } from '../../data/customer/cart';

type PageProps = { category?: string; q?: string };

export default function Catalogue() {
  const { url, props } = usePage<PageProps>();
  const params = new URLSearchParams(url.includes('?') ? url.split('?')[1] : '');
  const [search, setSearch] = useState((props.q ?? params.get('q') ?? '').toString());
  const [activeCategory, setActiveCategory] = useState((props.category ?? params.get('category') ?? 'all').toString());
  const [notice, setNotice] = useState<string | null>(null);

  const filtered = useMemo(() => {
    const q = search.toLowerCase().trim();
    return getProductsByCategory(activeCategory).filter((p) => !q || p.name.toLowerCase().includes(q) || p.category.toLowerCase().includes(q));
  }, [activeCategory, search]);

  return (
    <PublicLayout notice={notice}>
      <Head title="FRESH FREEZE | Shop" />
      <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div className="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
          <div>
            <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Shop</p>
            <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-4xl">Frozen proteins, ready when you are</h1>
            <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">Browse mock products. Filters and search use local state only.</p>
          </div>
          <div className="grid w-full max-w-xl gap-2 sm:grid-cols-[1fr_180px]">
            <TextInput label="Search" placeholder="Search beef, chicken..." value={search} onChange={(e) => setSearch(e.target.value)} />
            <Select label="Category" value={activeCategory} onChange={(e) => setActiveCategory(e.target.value)} options={[{ label: 'All categories', value: 'all' }, ...categories.map((c) => ({ label: c.name, value: c.id }))]} />
          </div>
        </div>

        <div className="mt-6 flex flex-wrap gap-2">
          {[{ id: 'all', name: 'All' }, ...categories.map((c) => ({ id: c.id, name: c.name }))].map((c) => (
            <button key={c.id} onClick={() => setActiveCategory(c.id)} className={`rounded-full px-4 py-2 text-sm font-medium transition ${activeCategory === c.id ? 'bg-[var(--color-brand-600)] text-white shadow-[var(--shadow-brand)]' : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]'}`}>
              {c.name}
            </button>
          ))}
        </div>

        <div className="mt-6 flex items-center justify-between text-sm text-[var(--color-text-muted)]">
          <p>Showing {filtered.length} of {products.length} products</p>
          <p>Prices in Naira (₦)</p>
        </div>

        {filtered.length === 0 ? (
          <div className="mt-8"><EmptyState icon="🔎" title="No products found" description="Try a different search or category." action={<Button variant="secondary" onClick={() => { setSearch(''); setActiveCategory('all'); }}>Clear filters</Button>} /></div>
        ) : (
          <div className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            {filtered.map((p) => (
              <div key={p.id} className="group overflow-hidden rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)] transition hover:shadow-[var(--shadow-md)]">
                <Link href={`/products/${p.id}`} className="block">
                  <div className="relative">
                    <img src={p.image} alt={p.name} className="h-48 w-full object-cover transition duration-300 group-hover:scale-[1.02]" loading="lazy" />
                    <div className="absolute top-3 left-3 flex gap-2">
                      {p.frozen && <Badge tone="ice">❄ Frozen</Badge>}
                      {!p.inStock && <Badge tone="danger">Out of stock</Badge>}
                    </div>
                  </div>
                </Link>
                <div className="p-4">
                  <div className="flex items-start justify-between gap-3">
                    <div>
                      <p className="text-xs capitalize text-[var(--color-text-muted)]">{p.category}</p>
                      <Link href={`/products/${p.id}`} className="mt-1 block font-semibold text-[var(--color-text-primary)] hover:text-[var(--color-brand-700)]">{p.name}</Link>
                    </div>
                    <p className="text-xs text-[var(--color-text-muted)]">★ {p.rating}</p>
                  </div>
                  <p className="mt-2 line-clamp-2 text-sm text-[var(--color-text-secondary)]">{p.description}</p>
                  <div className="mt-3 flex items-baseline gap-2">
                    <span className="text-lg font-bold text-[var(--color-text-price)]">{formatNaira(p.pricePerKg)}</span>
                    <span className="text-xs text-[var(--color-text-muted)]">/{p.unitLabel}</span>
                  </div>
                  <div className="mt-4 flex gap-2">
                    <Button fullWidth disabled={!p.inStock} onClick={() => { addCartLine({ productId: p.id, name: p.name, pricePerKg: p.pricePerKg, kg: 1, image: p.image, cut: p.cuts[0] }); setNotice(`${p.name} added to cart (mock).`); window.setTimeout(() => setNotice(null), 2000); }}>{p.inStock ? 'Add to cart' : 'Unavailable'}</Button>
                    <Link href={`/products/${p.id}`} className="inline-flex items-center justify-center rounded-[10px] border border-[var(--color-border)] px-3 py-2.5 text-sm font-medium text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">View</Link>
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}
      </section>
    </PublicLayout>
  );
}
