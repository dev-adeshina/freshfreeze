import { Link } from '@inertiajs/react';
import { useState } from 'react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Alert, Badge, Button, Card } from '../../components/ui-system';
import { formatNaira, getProductById, products } from '../../data/customer/mockCatalog';

export default function ProductDetail({ id }: { id?: string }) {
  const product = getProductById(id ?? '');
  const [qty, setQty] = useState(1);
  const [added, setAdded] = useState(false);

  if (!product) {
    return (
      <CustomerLayout title="Product not found" description="The product you're looking for doesn't exist in this mock catalogue.">
        <Card>
          <p className="text-sm text-[var(--color-text-secondary)]">Please return to the catalogue and choose an available product.</p>
          <div className="mt-4"><Link href="/shop"><Button>Back to shop</Button></Link></div>
        </Card>
      </CustomerLayout>
    );
  }

  const related = products.filter((p) => p.category === product.category && p.id !== product.id).slice(0, 3);

  return (
    <CustomerLayout title={product.name} description={product.description}>
      <div className="grid gap-8 lg:grid-cols-2">
        <div className="overflow-hidden rounded-[24px] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)]">
          <img src={product.image} alt={product.name} className="h-full min-h-[320px] w-full object-cover" />
        </div>
        <Card padding="lg">
          <div className="flex flex-wrap items-center gap-2">
            <Badge tone="brand">{product.category}</Badge>
            <Badge tone={product.stock === 'in_stock' ? 'success' : product.stock === 'low_stock' ? 'warning' : 'neutral'} dot>
              {product.stock === 'in_stock' ? 'In stock' : product.stock === 'low_stock' ? 'Low stock' : 'Out of stock'}
            </Badge>
          </div>
          <p className="mt-5 text-3xl font-bold text-[var(--color-text-primary)]">{formatNaira(product.price)} <span className="text-base font-normal text-[var(--color-text-muted)]">/ {product.unit}</span></p>
          <p className="mt-4 text-sm leading-7 text-[var(--color-text-secondary)]">{product.description} Handled under proper cold-chain conditions and prepared for pickup or delivery.</p>

          <div className="mt-6">
            <label className="block text-sm font-medium text-[var(--color-text-primary)]">Quantity ({product.unit})</label>
            <div className="mt-2 inline-flex items-center rounded-[12px] border border-[var(--color-border)] bg-white">
              <button type="button" className="h-11 w-11 rounded-l-[12px] text-lg text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]" onClick={() => setQty((q) => Math.max(1, q - 1))} aria-label="Decrease quantity">−</button>
              <span className="w-12 text-center text-sm font-semibold">{qty}</span>
              <button type="button" className="h-11 w-11 rounded-r-[12px] text-lg text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]" onClick={() => setQty((q) => q + 1)} aria-label="Increase quantity">+</button>
            </div>
          </div>

          {added && <div className="mt-5"><Alert tone="success" title="Added to cart (mock)">This is a foundation placeholder. Cart is not persisted.</Alert></div>}

          <div className="mt-6 flex flex-wrap gap-3">
            <Button onClick={() => setAdded(true)} disabled={product.stock === 'out_of_stock'}>Add to cart</Button>
            <Link href="/cart"><Button variant="secondary">Go to cart</Button></Link>
          </div>
          <p className="mt-4 text-xs text-[var(--color-text-muted)]">No live API / no real checkout. Mock foundation only.</p>
        </Card>
      </div>

      {related.length > 0 && (
        <section className="mt-10">
          <h2 className="font-[family-name:var(--font-heading)] text-xl font-bold text-[var(--color-text-primary)]">Related products</h2>
          <div className="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {related.map((p) => (
              <Card key={p.id} padding="none" interactive className="overflow-hidden">
                <img src={p.image} alt={p.name} className="h-40 w-full object-cover" loading="lazy" />
                <div className="p-4">
                  <p className="text-sm font-semibold text-[var(--color-text-primary)]">{p.name}</p>
                  <p className="mt-1 text-sm text-[var(--color-text-secondary)]">{formatNaira(p.price)} / {p.unit}</p>
                  <div className="mt-3"><Link href={`/products/${p.id}`} className="text-sm font-medium text-[var(--color-brand-700)] hover:underline">View product</Link></div>
                </div>
              </Card>
            ))}
          </div>
        </section>
      )}
    </CustomerLayout>
  );
}
