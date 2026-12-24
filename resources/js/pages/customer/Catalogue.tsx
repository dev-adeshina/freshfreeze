import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useMemo, useState } from 'react';
import * as catalogActions from '@/actions/App/Http/Controllers/Customer/CatalogController';
import { store as addPackageToCart } from '@/actions/App/Http/Controllers/Customer/CartPackageItemController';
import { index as quotationsIndex } from '@/actions/App/Http/Controllers/Customer/QuotationRequestController';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Badge, Button, EmptyState, Select, TextInput } from '../../components/ui-system';
import type { CatalogCategory, CatalogProduct, CatalogVariation, PromotionalPackage } from '../../types';

interface CatalogueProps {
  products: CatalogProduct[];
  categories: CatalogCategory[];
  packages?: PromotionalPackage[];
  filters: { q: string | null; category: string | null };
  catalogError?: string | null;
}

function formatMoney(value: { formatted: string } | null | undefined): string | null {
  return value?.formatted ?? null;
}

function productPriceLabel(product: CatalogProduct): string {
  const price = formatMoney(product.lowest_price);
  return price ? `From ${price}` : 'Price unavailable';
}

function productAvailability(product: CatalogProduct): {
  label: string;
  tone: 'success' | 'danger' | 'warning' | 'neutral';
  detail: string;
} {
  const variations = product.variations ?? [];
  const anyInStock = variations.some((variation) => variation.in_stock === true);
  const anyKnown = variations.some((variation) => typeof variation.in_stock === 'boolean');

  if (anyInStock) {
    return { label: 'In stock', tone: 'success', detail: 'Available for order based on current stock records.' };
  }

  if (product.is_pre_order_eligible) {
    return {
      label: 'Pre-order available',
      tone: 'warning',
      detail: anyKnown ? 'Currently out of stock. This product can be pre-ordered.' : 'This product can be pre-ordered.',
    };
  }

  if (anyKnown) {
    return { label: 'Unavailable', tone: 'danger', detail: 'Currently out of stock and not available for pre-order.' };
  }

  return { label: 'Availability unavailable', tone: 'neutral', detail: 'Availability is not available right now.' };
}

export default function Catalogue({ products = [], categories = [], packages = [], filters, catalogError = null }: CatalogueProps) {
  const [search, setSearch] = useState(filters?.q ?? '');
  const [category, setCategory] = useState(filters?.category ?? '');
  const [loading, setLoading] = useState(false);
  const [addingPackageId, setAddingPackageId] = useState<number | null>(null);

  const hasFilters = Boolean((filters?.q ?? '') !== '' || (filters?.category ?? '') !== '');
  const activeCategory = filters?.category ?? '';

  const categoryOptions = useMemo(
    () => [{ label: 'All categories', value: '' }, ...categories.map((item) => ({ label: item.name, value: item.slug }))],
    [categories],
  );

  const submit = (event: FormEvent) => {
    event.preventDefault();
    router.get(
      catalogActions.index.url(),
      { q: search.trim() || undefined, category: category || undefined },
      {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => setLoading(true),
        onFinish: () => setLoading(false),
      },
    );
  };

  const addPackage = (packageId: number) => {
    setAddingPackageId(packageId);
    router.post(addPackageToCart.url(), { package_id: packageId, package_quantity: 1 }, {
      preserveScroll: true,
      onFinish: () => setAddingPackageId(null),
    });
  };

  return (
    <PublicLayout>
      <Head title="FRESH FREEZE | Shop" />
      <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div className="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
          <div>
            <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Shop</p>
            <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-4xl">Frozen proteins, ready when you are</h1>
            <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">Browse published products, prices and current availability.</p>
          </div>
          <form onSubmit={submit} className="grid w-full max-w-xl gap-2 sm:grid-cols-[1fr_180px_auto] sm:items-end">
            <TextInput label="Search" name="q" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search products" />
            <Select label="Category" name="category" value={category} onChange={(e) => setCategory(e.target.value)} options={categoryOptions} />
            <div className="flex gap-2">
              <Button type="submit" variant="secondary" loading={loading}>Apply</Button>
              {hasFilters && (
                <Link href={catalogActions.index.url()} className="inline-flex items-center rounded-[10px] px-3 py-2.5 text-sm font-medium text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)]">
                  Clear
                </Link>
              )}
            </div>
          </form>
        </div>

        <div className="mt-6 flex flex-wrap gap-2">
          <Link
            href={catalogActions.index.url({ query: filters?.q ? { q: filters.q } : {} })}
            className={`rounded-full px-4 py-2 text-sm font-medium transition ${!activeCategory ? 'bg-[var(--color-brand-600)] text-white shadow-[var(--shadow-brand)]' : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]'}`}
          >
            All
          </Link>
          {categories.map((item) => (
            <Link
              key={item.id}
              href={catalogActions.index.url({ query: { category: item.slug, ...(filters?.q ? { q: filters.q } : {}) } })}
              className={`rounded-full px-4 py-2 text-sm font-medium transition ${activeCategory === item.slug ? 'bg-[var(--color-brand-600)] text-white shadow-[var(--shadow-brand)]' : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]'}`}
            >
              {item.name}
            </Link>
          ))}
        </div>

        {catalogError && (
          <div className="mt-6">
            <Alert tone="danger" title="Could not load products">{catalogError}</Alert>
          </div>
        )}

        <div className="mt-6 flex items-center justify-between text-sm text-[var(--color-text-muted)]">
          <p>{loading ? 'Loading products…' : `Showing ${products.length} published ${products.length === 1 ? 'product' : 'products'}`}</p>
          <p>Prices in Naira (₦)</p>
        </div>

        {!catalogError && products.length === 0 ? (
          <div className="mt-8">
            <EmptyState
              icon="🔎"
              title={hasFilters ? 'No products found' : 'No published products yet'}
              description={hasFilters ? 'Try a different search or category.' : 'Published products will appear here when they are available.'}
              action={hasFilters ? <Link href={catalogActions.index.url()} className="inline-flex items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-4 py-2.5 text-sm font-semibold text-[var(--color-text-primary)]">Clear filters</Link> : undefined}
            />
          </div>
        ) : (
          <div className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            {products.map((product) => {
              const availability = productAvailability(product);
              return (
                <div key={product.id} className="group overflow-hidden rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)] transition hover:shadow-[var(--shadow-md)]">
                  <Link href={catalogActions.show.url(product.slug)} className="block">
                    <div className="relative flex h-48 items-center justify-center bg-[var(--color-surface-soft)]">
                      {product.image_url ? (
                        <img src={product.image_url} alt={product.name} className="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]" loading="lazy" />
                      ) : (
                        <span className="text-3xl text-[var(--color-text-muted)]" aria-hidden="true">▤</span>
                      )}
                      <div className="absolute top-3 left-3 flex flex-wrap gap-2">
                        <Badge tone="ice">{product.storage_condition_label}</Badge>
                        <Badge tone={availability.tone}>{availability.label}</Badge>
                      </div>
                    </div>
                  </Link>
                  <div className="p-4">
                    <p className="text-xs text-[var(--color-text-muted)]">{product.category?.name ?? 'Catalogue'}</p>
                    <Link href={catalogActions.show.url(product.slug)} className="mt-1 block font-semibold text-[var(--color-text-primary)] hover:text-[var(--color-brand-700)]">{product.name}</Link>
                    <p className="mt-2 line-clamp-2 text-sm text-[var(--color-text-secondary)]">{product.description || 'No description provided.'}</p>
                    {product.variations && product.variations.length > 0 && (
                      <div className="mt-3 flex flex-wrap gap-1.5">
                        {product.variations.slice(0, 3).map((variation: CatalogVariation) => (
                          <Badge key={variation.id} tone="neutral">{variation.name}</Badge>
                        ))}
                      </div>
                    )}
                    <p className="mt-3 text-sm font-bold text-[var(--color-text-price)]">{productPriceLabel(product)}</p>
                    <p className="mt-1 text-xs text-[var(--color-text-muted)]">{availability.detail}</p>
                    <Link
                      href={catalogActions.show.url(product.slug)}
                      className="mt-4 inline-flex w-full items-center justify-center rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2.5 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)]"
                    >
                      View options
                    </Link>
                  </div>
                </div>
              );
            })}
          </div>
        )}

        <div id="packages" className="mt-14 border-t border-[var(--color-border)] pt-10">
          <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
              <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Bulk &amp; party packages</p>
              <h2 className="mt-2 font-[family-name:var(--font-heading)] text-2xl font-bold tracking-tight text-[var(--color-text-primary)]">Configured value bundles</h2>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Package discounts are calculated on the server from current prices. Full stock is required for every item.</p>
            </div>
            <Link href={quotationsIndex.url()} className="text-sm font-semibold text-[var(--color-brand-600)] hover:underline">Need a custom bulk quote? →</Link>
          </div>

          {packages.length === 0 ? (
            <div className="mt-6"><EmptyState icon="📦" title="No packages published yet" description="Published promotional bundles will appear here." /></div>
          ) : (
            <div className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
              {packages.map((pkg) => (
                <div key={pkg.id} className="flex flex-col rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <h3 className="text-lg font-semibold text-[var(--color-text-primary)]">{pkg.name}</h3>
                    <Badge tone={pkg.is_available ? 'success' : 'warning'}>{pkg.is_available ? 'Available' : 'Unavailable'}</Badge>
                  </div>
                  {pkg.description && <p className="mt-2 text-sm text-[var(--color-text-secondary)]">{pkg.description}</p>}
                  <ul className="mt-4 space-y-1.5 text-sm text-[var(--color-text-secondary)]">
                    {pkg.contents.map((content) => (
                      <li key={content.product_variation_id} className="flex justify-between gap-3">
                        <span>{content.product_name} · {content.variation_name}</span>
                        <span className="font-medium text-[var(--color-text-primary)]">{content.quantity_per_package} {content.sale_unit}</span>
                      </li>
                    ))}
                  </ul>
                  <div className="mt-4 flex items-baseline gap-2 border-t border-[var(--color-border-light)] pt-4">
                    <span className="text-xl font-bold text-[var(--color-text-price)]">{pkg.unit_price_formatted ?? 'Price unavailable'}</span>
                    {pkg.discount_per_unit_kobo > 0 && (
                      <>
                        <span className="text-sm text-[var(--color-text-muted)] line-through">{pkg.regular_unit_price_formatted}</span>
                        <Badge tone="success">Save {pkg.discount_per_unit_formatted}</Badge>
                      </>
                    )}
                  </div>
                  {pkg.issues.length > 0 && (
                    <div className="mt-3 space-y-1">{pkg.issues.map((issue) => <p key={issue} className="text-xs font-medium text-[var(--color-danger)]">{issue}</p>)}</div>
                  )}
                  <Button
                    className="mt-4"
                    fullWidth
                    loading={addingPackageId === pkg.id}
                    disabled={!pkg.is_available}
                    onClick={() => addPackage(pkg.id)}
                  >
                    Add package to cart
                  </Button>
                </div>
              ))}
            </div>
          )}
        </div>
      </section>
    </PublicLayout>
  );
}
