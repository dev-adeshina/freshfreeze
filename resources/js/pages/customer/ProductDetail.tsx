import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import * as apiCatalogActions from '@/actions/App/Http/Controllers/Api/V1/Catalog/ProductController';
import * as catalogActions from '@/actions/App/Http/Controllers/Customer/CatalogController';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Badge, Button, Card, EmptyState } from '../../components/ui-system';
import type { CatalogProduct, CatalogVariation } from '../../types';

interface ProductDetailProps {
  product?: CatalogProduct | null;
  catalogError?: string | null;
}

function formatQty(value: string): string {
  return value.replace(/\.00$/, '').replace(/(\.\d*[1-9])0+$/, '$1');
}

function availabilityFor(product: CatalogProduct, variation: CatalogVariation | null): { label: string; tone: 'success' | 'danger' | 'warning' | 'neutral'; detail: string } {
  if (!variation) {
    return { label: 'Unavailable', tone: 'danger', detail: 'This product has no active variation to select.' };
  }
  if (variation.in_stock === true) {
    return { label: 'In stock', tone: 'success', detail: 'Available now based on current stock records.' };
  }
  if (product.is_pre_order_eligible) {
    return {
      label: 'Pre-order available',
      tone: 'warning',
      detail: variation.in_stock === false ? 'Currently out of stock. You can place a pre-order for this item.' : 'This item can be pre-ordered.',
    };
  }
  if (variation.in_stock === false) {
    return { label: 'Unavailable', tone: 'danger', detail: 'Currently out of stock and not available for pre-order.' };
  }
  return { label: 'Availability unavailable', tone: 'neutral', detail: 'Availability is not available right now.' };
}

function recommendationPrice(product: CatalogProduct): string {
  if (product.lowest_price) {
    return product.lowest_price.formatted;
  }
  const firstPrice = product.variations?.find((v) => v.price)?.price?.formatted;
  return firstPrice ?? 'Price unavailable';
}

function RecommendationCard({ product }: { product: CatalogProduct }) {
  const { props } = usePage<{ auth?: { user?: { id: number } | null } }>();
  const variations = product.variations ?? [];
  const [selectedId, setSelectedId] = useState<number | null>(variations[0]?.id ?? null);
  const [quantity, setQuantity] = useState<string>(variations[0]?.min_quantity ?? '1');
  const [adding, setAdding] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const selected = useMemo(() => variations.find((v) => v.id === selectedId) ?? variations[0] ?? null, [selectedId, variations]);
  const isLoggedIn = Boolean(props.auth?.user);

  const selectVariation = (variation: CatalogVariation) => {
    setSelectedId(variation.id);
    setQuantity(variation.min_quantity);
  };

  const handleAdd = () => {
    if (!selected || adding) return;
    if (!isLoggedIn) {
      setError('Sign in to add items to your cart.');
      return;
    }
    if (!selected.in_stock) {
      setError('This item is currently unavailable.');
      return;
    }
    setAdding(true);
    setError(null);
    router.post('/cart/items', { product_variation_id: selected.id, quantity }, {
      preserveScroll: true,
      onFinish: () => setAdding(false),
      onError: (validationErrors) => {
        const first = Object.values(validationErrors)[0];
        setError(typeof first === 'string' ? first : 'Could not add this item.');
      },
    });
  };

  const availability = availabilityFor(product, selected);

  return (
    <Card interactive className="flex flex-col overflow-hidden p-0">
      <Link href={`/products/${product.slug}`} className="flex h-40 items-center justify-center overflow-hidden bg-[var(--color-surface-soft)]">
        {product.image_url ? (
          <img src={product.image_url} alt={product.name} className="h-full w-full object-cover" />
        ) : (
          <span className="text-4xl text-[var(--color-text-muted)]" aria-hidden="true">▤</span>
        )}
      </Link>
      <div className="flex flex-1 flex-col gap-3 p-4">
        <div>
          <Link href={`/products/${product.slug}`} className="font-semibold text-[var(--color-text-primary)] hover:text-[var(--color-brand-700)]">{product.name}</Link>
          <p className="mt-1 text-sm font-bold text-[var(--color-text-price)]">{recommendationPrice(product)}</p>
          <Badge tone={availability.tone} className="mt-2">{availability.label}</Badge>
        </div>

        {variations.length > 1 ? (
          <div>
            <p className="text-xs font-medium text-[var(--color-text-muted)]">Choose a cut</p>
            <div className="mt-1 flex flex-wrap gap-1.5">
              {variations.map((variation) => (
                <button
                  key={variation.id}
                  type="button"
                  onClick={() => selectVariation(variation)}
                  className={`rounded-full px-3 py-1.5 text-xs font-medium ${selected?.id === variation.id ? 'bg-[var(--color-brand-600)] text-white' : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)]'}`}
                >
                  {variation.name}
                </button>
              ))}
            </div>
          </div>
        ) : selected && variations.length === 1 ? (
          <p className="text-xs text-[var(--color-text-secondary)]">{selected.name}</p>
        ) : (
          <p className="text-xs text-[var(--color-text-danger)]">No active variation to select.</p>
        )}

        {selected && (
          <div className="mt-auto space-y-3">
            <label className="text-xs font-medium text-[var(--color-text-primary)]" htmlFor={`rec-qty-${product.id}`}>Quantity ({selected.sale_unit})</label>
            <input
              id={`rec-qty-${product.id}`}
              type="number"
              min={selected.min_quantity}
              max={selected.max_quantity ?? undefined}
              step={selected.step_quantity}
              value={quantity}
              onChange={(e) => setQuantity(e.target.value)}
              className="h-10 w-full rounded-[10px] border border-[var(--color-border)] bg-white px-3 text-sm text-[var(--color-text-primary)]"
            />
            <Button
              type="button"
              fullWidth
              disabled={!selected.in_stock}
              loading={adding}
              onClick={handleAdd}
            >
              {adding ? 'Adding...' : isLoggedIn ? (selected.in_stock ? 'Add to cart' : 'Unavailable') : 'Sign in to add'}
            </Button>
            {error && <p className="text-xs font-medium text-[var(--color-danger)]">{error}</p>}
          </div>
        )}
      </div>
    </Card>
  );
}

export default function ProductDetail({ product = null, catalogError = null }: ProductDetailProps) {
  const { props } = usePage<{ auth?: { user?: { id: number } | null }; flash?: { status?: string | null } }>();
  const variations = product?.variations ?? [];
  const [selectedId, setSelectedId] = useState<number | null>(variations[0]?.id ?? null);
  const selected = useMemo(() => variations.find((v) => v.id === selectedId) ?? variations[0] ?? null, [selectedId, variations]);
  const [quantity, setQuantity] = useState<string>(variations[0]?.min_quantity ?? '1');
  const [adding, setAdding] = useState(false);
  const [recommendations, setRecommendations] = useState<CatalogProduct[]>([]);
  const [recLoading, setRecLoading] = useState(false);
  const [recError, setRecError] = useState<string | null>(null);
  const isLoggedIn = Boolean(props.auth?.user);

  useEffect(() => {
    if (!product?.id) {
      setRecommendations([]);
      return;
    }

    let cancelled = false;
    setRecLoading(true);
    setRecError(null);

    fetch(apiCatalogActions.recommendations.url(product.id))
      .then((response) => {
        if (!response.ok) throw new Error('recommendations request failed');
        return response.json() as Promise<{ recommendations?: CatalogProduct[] }>;
      })
      .then((data) => {
        if (cancelled) return;
        setRecommendations(data.recommendations ?? []);
      })
      .catch(() => {
        if (!cancelled) setRecError('Recommendations could not be loaded right now.');
      })
      .finally(() => {
        if (!cancelled) setRecLoading(false);
      });

    return () => {
      cancelled = true;
    };
  }, [product?.id]);

  const selectVariation = (variation: CatalogVariation) => {
    setSelectedId(variation.id);
    setQuantity(variation.min_quantity);
  };

  const addToCart = () => {
    if (!selected) return;
    if (!isLoggedIn) {
      router.visit('/customer/login');
      return;
    }
    router.post('/cart/items', { product_variation_id: selected.id, quantity }, {
      preserveScroll: true,
      onStart: () => setAdding(true),
      onFinish: () => setAdding(false),
    });
  };

  if (catalogError) {
    return (
      <PublicLayout>
        <Head title="FRESH FREEZE | Product" />
        <section className="mx-auto max-w-3xl px-4 py-14 sm:px-6 lg:px-8">
          <Alert tone="danger" title="Could not load product">{catalogError}</Alert>
          <div className="mt-6"><Link href={catalogActions.index.url()} className="text-sm font-semibold text-[var(--color-brand-700)]">Back to shop</Link></div>
        </section>
      </PublicLayout>
    );
  }

  if (!product) {
    return (
      <PublicLayout>
        <Head title="FRESH FREEZE | Product not found" />
        <section className="mx-auto max-w-3xl px-4 py-14 sm:px-6 lg:px-8">
          <EmptyState
            icon="?"
            title="Product not found"
            description="This product may be unavailable or no longer published."
            action={<Link href={catalogActions.index.url()} className="inline-flex rounded-[10px] bg-[var(--color-brand-600)] px-5 py-2.5 text-sm font-semibold text-white">Back to shop</Link>}
          />
        </section>
      </PublicLayout>
    );
  }

  const availability = availabilityFor(product, selected);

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
              <Badge tone={availability.tone}>{availability.label}</Badge>
              {product.category && <Badge tone="neutral">{product.category.name}</Badge>}
            </div>
            <h1 className="mt-4 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-4xl">{product.name}</h1>
            <p className="mt-4 text-base leading-7 text-[var(--color-text-secondary)]">{product.description || 'No description provided.'}</p>

            <div className="mt-5 rounded-[20px] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
              <div className="flex items-baseline gap-2">
                <span className="text-3xl font-extrabold text-[var(--color-text-price)]">{selected?.price?.formatted ?? 'Price unavailable'}</span>
                {selected?.price && <span className="text-sm text-[var(--color-text-muted)]">/ {selected.sale_unit}</span>}
              </div>
              <p className="mt-2 text-sm text-[var(--color-text-secondary)]">{availability.detail}</p>

              <div className="mt-6">
                <p className="text-sm font-medium text-[var(--color-text-primary)]">Cut / variation</p>
                {variations.length === 0 ? (
                  <p className="mt-2 text-sm text-[var(--color-text-muted)]">No active variations are available for this product.</p>
                ) : (
                  <div className="mt-2 flex flex-wrap gap-2">
                    {variations.map((variation) => (
                      <button
                        key={variation.id}
                        type="button"
                        onClick={() => selectVariation(variation)}
                        className={`rounded-full px-4 py-2 text-sm font-medium ${selected?.id === variation.id ? 'bg-[var(--color-brand-600)] text-white' : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]'}`}
                      >
                        {variation.name}
                      </button>
                    ))}
                  </div>
                )}
              </div>

              {selected && (
                <div className="mt-5 space-y-4">
                  <div>
                    <label className="text-sm font-medium text-[var(--color-text-primary)]" htmlFor="quantity">Quantity ({selected.sale_unit})</label>
                    <div className="mt-2 flex items-center gap-3">
                      <input
                        id="quantity"
                        type="number"
                        min={selected.min_quantity}
                        max={selected.max_quantity ?? undefined}
                        step={selected.step_quantity}
                        value={quantity}
                        onChange={(e) => setQuantity(e.target.value)}
                        className="h-11 w-36 rounded-[12px] border border-[var(--color-border)] bg-white px-3 text-sm text-[var(--color-text-primary)]"
                      />
                      <p className="text-xs text-[var(--color-text-muted)]">
                        Min {formatQty(selected.min_quantity)} · step {formatQty(selected.step_quantity)}{selected.max_quantity ? ` · max ${formatQty(selected.max_quantity)}` : ''}
                      </p>
                    </div>
                  </div>
                  <div className="grid gap-3 sm:grid-cols-2">
                    <div className="rounded-[12px] border border-[var(--color-border)] bg-[var(--color-surface-soft)] p-3">
                      <p className="text-xs font-medium text-[var(--color-text-muted)] uppercase tracking-[0.08em]">Selected option</p>
                      <p className="mt-1 text-sm text-[var(--color-text-primary)]">{selected.name} · {selected.sale_unit_label}</p>
                      <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Price: {selected.price?.formatted ?? 'Price unavailable'}</p>
                    </div>
                    <div className="rounded-[12px] border border-[var(--color-border)] bg-[var(--color-surface-soft)] p-3">
                      <p className="text-xs font-medium text-[var(--color-text-muted)] uppercase tracking-[0.08em]">Current availability</p>
                      <p className="mt-1 text-sm text-[var(--color-text-primary)]">
                        {typeof selected.available_quantity === 'string' ? `${formatQty(selected.available_quantity)} ${selected.sale_unit} available` : 'Not available'}
                      </p>
                      <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Status: {availability.label}</p>
                    </div>
                  </div>
                </div>
              )}

              <div className="mt-5">
                <button
                  type="button"
                  disabled={!selected || adding || (!selected?.in_stock && !product.is_pre_order_eligible)}
                  onClick={addToCart}
                  className="inline-flex w-full items-center justify-center rounded-[12px] bg-[var(--color-brand-600)] px-6 py-3 text-sm font-semibold text-white hover:bg-[var(--color-brand-700)] disabled:cursor-not-allowed disabled:bg-[var(--color-neutral-bg)] disabled:text-[var(--color-text-disabled)]"
                >
                  {adding ? 'Adding...' : !isLoggedIn ? 'Sign in to add to cart' : selected?.in_stock ? 'Add to cart' : product.is_pre_order_eligible ? 'Add pre-order to cart' : 'Currently unavailable'}
                </button>
                <p className="mt-2 text-xs text-[var(--color-text-muted)]">Price and stock are revalidated by the server when you add or update cart items.</p>
              </div>
            </div>

            <div className="mt-4">
              <Alert tone="info" title="Storage & handling">
                {product.storage_condition_label} describes storage/handling only. No freshness, slaughter-date or verified-temperature claim is shown unless supplied by verified product data.
              </Alert>
            </div>
          </div>
        </div>

        <section className="mt-12" aria-labelledby="recommendations-heading">
          <h2 id="recommendations-heading" className="font-[family-name:var(--font-heading)] text-2xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-3xl">Complete Your Meal</h2>
          <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Handpicked alongside this product. Choose a cut and quantity, then add it to your cart. Nothing is added automatically.</p>

          {recLoading && recommendations.length === 0 ? (
            <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-busy="true" aria-live="polite">
              {Array.from({ length: 4 }).map((_, index) => (
                <Card key={index} className="overflow-hidden p-0">
                  <div className="h-40 animate-pulse bg-[var(--color-surface-soft)]" />
                  <div className="space-y-2 p-4">
                    <div className="h-4 w-2/3 animate-pulse rounded-[8px] bg-[var(--color-surface-soft)]" />
                    <div className="h-4 w-1/3 animate-pulse rounded-[8px] bg-[var(--color-surface-soft)]" />
                    <div className="h-10 w-full animate-pulse rounded-[10px] bg-[var(--color-surface-soft)]" />
                  </div>
                </Card>
              ))}
            </div>
          ) : recError ? (
            <div className="mt-6"><Alert tone="info" title="Recommendations unavailable">{recError} The product above is fully available.</Alert></div>
          ) : recommendations.length === 0 ? (
            <div className="mt-6"><EmptyState icon="✓" title="No recommendations yet" description="There are no suggestions for this product right now." /></div>
          ) : (
            <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              {recommendations.map((recommendation) => (
                <RecommendationCard key={recommendation.id} product={recommendation} />
              ))}
            </div>
          )}
        </section>
      </section>
    </PublicLayout>
  );
}
