import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import * as catalogActions from '@/actions/App/Http/Controllers/Customer/CatalogController';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Badge, Button } from '../../components/ui-system';
import { formatNaira, getProductById, products } from '../../data/customer/catalog';
import { addCartLine } from '../../data/customer/cart';
import type { CatalogProduct } from '../../types';

type MockPageProps = { id?: string };

interface LiveProductDetailProps {
  product: CatalogProduct;
}

function MockProductDetail() {
  const { url, props } = usePage<MockPageProps>();
  const id = props.id ?? (url.match(/\/products\/([^/?]+)/)?.[1] || 'p1');
  const product = getProductById(id);
  const [selectedCut, setSelectedCut] = useState(product?.cuts[0] ?? '');
  const [qtyKg, setQtyKg] = useState(1);
  const [notice, setNotice] = useState<string | null>(null);
  const related = product ? products.filter((p) => p.category === product.category && p.id !== product.id).slice(0, 4) : [];

  if (!product) {
    return (
      <PublicLayout>
        <Head title="FRESH FREEZE | Product not found" />
        <section className="mx-auto max-w-3xl px-4 py-14 sm:px-6 lg:px-8">
          <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-8 text-center shadow-[var(--shadow-sm)]">
            <h1 className="font-[family-name:var(--font-heading)] text-2xl font-bold text-[var(--color-text-primary)]">Product not found</h1>
            <p className="mt-2 text-sm text-[var(--color-text-secondary)]">This product is not in the mock catalogue.</p>
            <Link href="/shop" className="mt-5 inline-block"><span className="inline-flex rounded-[10px] bg-[var(--color-brand-600)] px-5 py-2.5 text-sm font-semibold text-white">Back to shop</span></Link>
          </div>
        </section>
      </PublicLayout>
    );
  }

  return (
    <PublicLayout notice={notice}>
      <Head title={`FRESH FREEZE | ${product.name}`} />
      <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div className="mb-5 flex items-center gap-2 text-sm text-[var(--color-text-muted)]">
          <Link href="/" className="hover:text-[var(--color-brand-700)]">Home</Link><span>/</span>
          <Link href="/shop" className="hover:text-[var(--color-brand-700)]">Shop</Link><span>/</span>
          <span className="text-[var(--color-text-secondary)]">{product.name}</span>
        </div>
        <div className="grid gap-8 lg:grid-cols-2">
          <div className="overflow-hidden rounded-[24px] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)]">
            <img src={product.image} alt={product.name} className="h-[360px] w-full object-cover sm:h-[480px]" />
          </div>
          <div>
            <div className="flex flex-wrap items-center gap-2">
              <Badge tone="ice">{product.frozen ? '❄ Frozen' : 'Fresh'}</Badge>
              <Badge tone={product.inStock ? 'success' : 'danger'}>{product.inStock ? 'In stock' : 'Out of stock'}</Badge>
              <span className="text-sm text-[var(--color-text-muted)]">★ {product.rating} ({product.reviews} reviews)</span>
            </div>
            <h1 className="mt-4 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-4xl">{product.name}</h1>
            <p className="mt-4 text-base leading-7 text-[var(--color-text-secondary)]">{product.description}</p>
            <div className="mt-5 flex items-baseline gap-2">
              <span className="text-3xl font-extrabold text-[var(--color-text-price)]">{formatNaira(product.pricePerKg)}</span>
              <span className="text-sm text-[var(--color-text-muted)]">/ {product.unitLabel}</span>
              {product.originalPrice && <span className="ml-2 text-sm text-[var(--color-price-original)] line-through">{formatNaira(product.originalPrice)}</span>}
            </div>
            {product.freshnessNote && <p className="mt-3 inline-flex rounded-full bg-[var(--color-surface-blue)] px-3 py-1 text-xs font-medium text-[var(--color-brand-700)]">✓ {product.freshnessNote}</p>}

            <div className="mt-7 space-y-5 rounded-[20px] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
              <div>
                <p className="text-sm font-medium text-[var(--color-text-primary)]">Cut / option</p>
                <div className="mt-2 flex flex-wrap gap-2">
                  {product.cuts.map((cut) => (
                    <button key={cut} onClick={() => setSelectedCut(cut)} className={`rounded-full px-4 py-2 text-sm font-medium ${selectedCut === cut ? 'bg-[var(--color-brand-600)] text-white' : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)]'}`}>{cut}</button>
                  ))}
                </div>
              </div>
              <div>
                <p className="text-sm font-medium text-[var(--color-text-primary)]">Quantity (kg)</p>
                <div className="mt-2 flex items-center gap-3">
                  <div className="inline-flex items-center rounded-[12px] border border-[var(--color-border)] bg-white">
                    <button type="button" onClick={() => setQtyKg((q) => Math.max(0.5, +(q - 0.5).toFixed(1)))} className="h-11 w-11 rounded-l-[12px] text-lg text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]">−</button>
                    <span className="w-14 text-center text-sm font-semibold">{qtyKg} kg</span>
                    <button type="button" onClick={() => setQtyKg((q) => +(q + 0.5).toFixed(1))} className="h-11 w-11 rounded-r-[12px] text-lg text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]">+</button>
                  </div>
                  <p className="text-sm text-[var(--color-text-muted)]">Subtotal: <span className="font-semibold text-[var(--color-text-price)]">{formatNaira(product.pricePerKg * qtyKg)}</span></p>
                </div>
              </div>
              <div className="flex flex-col gap-3 sm:flex-row">
                <Button size="lg" fullWidth disabled={!product.inStock} onClick={() => { addCartLine({ productId: product.id, name: product.name, pricePerKg: product.pricePerKg, kg: qtyKg, image: product.image, cut: selectedCut || product.cuts[0] }); setNotice(`${product.name} (${qtyKg}kg, ${selectedCut || product.cuts[0]}) added to cart (mock).`); window.setTimeout(() => setNotice(null), 2200); }}>{product.inStock ? 'Add to cart' : 'Currently unavailable'}</Button>
                <Link href="/cart" className="inline-flex items-center justify-center rounded-[12px] border border-[var(--color-border-strong)] bg-white px-6 py-3 text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Go to cart</Link>
              </div>
              <p className="text-xs text-[var(--color-text-muted)]">Mock action only. Cart items are stored locally in this browser.</p>
            </div>
          </div>
        </div>

        {related.length > 0 && (
          <div className="mt-14">
            <h2 className="font-[family-name:var(--font-heading)] text-2xl font-bold text-[var(--color-text-primary)]">You may also like</h2>
            <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
              {related.map((p) => (
                <Link key={p.id} href={`/products/${p.id}`} className="overflow-hidden rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)] transition hover:shadow-[var(--shadow-md)]">
                  <img src={p.image} alt={p.name} className="h-44 w-full object-cover" loading="lazy" />
                  <div className="p-4">
                    <p className="font-semibold text-[var(--color-text-primary)]">{p.name}</p>
                    <p className="mt-1 text-sm font-bold text-[var(--color-text-price)]">{formatNaira(p.pricePerKg)} <span className="font-normal text-[var(--color-text-muted)]">/ {p.unitLabel}</span></p>
                  </div>
                </Link>
              ))}
            </div>
          </div>
        )}
      </section>
    </PublicLayout>
  );
}

function LiveProductDetail({ product }: LiveProductDetailProps) {
  const variations = product.variations ?? [];

  return (
    <PublicLayout>
      <Head title={`FRESH FREEZE | ${product.name}`} />
      <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div className="mb-5 flex items-center gap-2 text-sm text-[var(--color-text-muted)]">
          <Link href="/" className="hover:text-[var(--color-brand-700)]">Home</Link><span>/</span>
          <Link href={catalogActions.index.url()} className="hover:text-[var(--color-brand-700)]">Shop</Link><span>/</span>
          <span className="text-[var(--color-text-secondary)]">{product.name}</span>
        </div>
        <div className="grid gap-8 lg:grid-cols-2">
          <div className="flex h-[360px] items-center justify-center overflow-hidden rounded-[24px] border border-[var(--color-border)] bg-[var(--color-surface-soft)] shadow-[var(--shadow-sm)] sm:h-[480px]">
            {product.image_url ? (
              <img src={product.image_url} alt={product.name} className="h-full w-full object-cover" />
            ) : (
              <span className="text-5xl text-[var(--color-text-muted)]" aria-hidden="true">▤</span>
            )}
          </div>
          <div>
            <div className="flex flex-wrap items-center gap-2">
              <Badge tone="ice">{product.storage_condition_label}</Badge>
              {product.is_pre_order_eligible && <Badge tone="warning">Pre-order eligible</Badge>}
              {product.category && <Badge tone="neutral">{product.category.name}</Badge>}
            </div>
            <h1 className="mt-4 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-4xl">{product.name}</h1>
            <p className="mt-4 text-base leading-7 text-[var(--color-text-secondary)]">{product.description || 'No description provided.'}</p>
            <div className="mt-4"><Alert tone="info" title="Storage condition">{product.storage_condition_label} describes handling requirements only and is not proof of freshness or verified temperature history.</Alert></div>

            <div className="mt-7 rounded-[20px] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Available cuts &amp; quantity rules</h2>
              {variations.length === 0 ? (
                <p className="mt-3 text-sm text-[var(--color-text-muted)]">No variations are configured for this product.</p>
              ) : (
                <div className="mt-3 space-y-3">
                  {variations.map((variation) => (
                    <div key={variation.id} className="rounded-[12px] border border-[var(--color-border)] p-3">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="font-semibold text-[var(--color-text-primary)]">{variation.name}</p>
                        <Badge tone="brand">{variation.sale_unit_label}</Badge>
                      </div>
                      <p className="mt-1 text-xs text-[var(--color-text-secondary)]">
                        Minimum {variation.min_quantity} {variation.sale_unit}
                        {variation.max_quantity ? ` · Maximum ${variation.max_quantity} ${variation.sale_unit}` : ''}
                        {' '}· Step {variation.step_quantity} {variation.sale_unit}
                      </p>
                      <p className="mt-2 text-base font-bold text-[var(--color-text-price)]">
                        {variation.price ? `${variation.price.formatted} / ${variation.sale_unit}` : 'Price not set'}
                      </p>
                    </div>
                  ))}
                </div>
              )}
              <p className="mt-4 text-xs text-[var(--color-text-muted)]">Prices are set by administrators; live stock availability is not part of the catalogue preview.</p>
            </div>
          </div>
        </div>
      </section>
    </PublicLayout>
  );
}

export default function ProductDetail({ product }: { product?: CatalogProduct | null }) {
  if (product) {
    return <LiveProductDetail product={product} />;
  }

  return <MockProductDetail />;
}
