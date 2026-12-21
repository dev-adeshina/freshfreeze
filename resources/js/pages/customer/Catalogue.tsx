import { Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Badge, Button, Card, EmptyState, Select, TextInput } from '../../components/ui-system';
import { categories, formatNaira, products } from '../../data/customer/mockCatalog';

export default function Catalogue() {
  const [query, setQuery] = useState('');
  const [category, setCategory] = useState('All');
  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    return products.filter((p) => (category === 'All' || p.category === category) && (!q || p.name.toLowerCase().includes(q) || p.category.toLowerCase().includes(q)));
  }, [query, category]);

  return (
    <CustomerLayout title="Shop catalogue" description="Browse available frozen products. Filters are local/mock only.">
      <div className="mb-6 grid gap-4 rounded-[20px] border border-[var(--color-border)] bg-white p-4 shadow-[var(--shadow-xs)] sm:grid-cols-3">
        <div className="sm:col-span-2">
          <TextInput label="Search products" placeholder="Search by name or category" value={query} onChange={(e) => setQuery(e.target.value)} />
        </div>
        <Select label="Category" value={category} onChange={(e) => setCategory(e.target.value)} options={categories.map((c) => ({ label: c, value: c }))} />
      </div>

      {filtered.length === 0 ? (
        <EmptyState icon="🔎" title="No products found" description="Try a different search or category." action={<Button variant="secondary" onClick={() => { setQuery(''); setCategory('All'); }}>Clear filters</Button>} />
      ) : (
        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {filtered.map((product) => (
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
                <p className="mt-2 line-clamp-2 text-sm text-[var(--color-text-secondary)]">{product.description}</p>
                <div className="mt-4 flex items-center justify-between gap-3">
                  <p className="text-lg font-semibold text-[var(--color-text-primary)]">{formatNaira(product.price)} <span className="text-sm font-normal text-[var(--color-text-muted)]">/ {product.unit}</span></p>
                  <Link href={`/products/${product.id}`}><Button size="sm" variant="secondary">View</Button></Link>
                </div>
              </div>
            </Card>
          ))}
        </div>
      )}
    </CustomerLayout>
  );
}
