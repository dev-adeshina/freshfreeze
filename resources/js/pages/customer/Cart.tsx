import { Head, Link, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { destroy as removeCartPackage, update as updateCartPackage } from '@/actions/App/Http/Controllers/Customer/CartPackageItemController';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Badge, Button, Card, EmptyState } from '../../components/ui-system';
import type { CatalogProduct, CatalogVariation, PromotionalPackageContent } from '../../types';

interface CartPackageLine {
  id: number | null;
  package_id: number;
  name: string;
  slug: string;
  description: string | null;
  package_quantity: number;
  regular_total_kobo: number;
  regular_total_formatted: string;
  discount_kobo: number;
  discount_formatted: string;
  line_total_kobo: number;
  line_total_formatted: string;
  unit_price_kobo: number;
  unit_price_formatted: string | null;
  currency: string;
  contents: PromotionalPackageContent[];
  issues: string[];
  is_available: boolean;
}

interface CartSummary {
  id: number;
  items: Array<{
    id: number;
    product_variation_id: number;
    quantity: string;
    unit_price_kobo: number | null;
    unit_price_formatted: string | null;
    line_total_kobo: number | null;
    line_total_formatted: string | null;
    currency: string;
    is_pre_order: boolean;
    in_stock: boolean;
    availability: { available_quantity: string; in_stock: boolean };
    issues: string[];
    product: { id: number; name: string; slug: string; image_url: string | null; is_pre_order_eligible: boolean } | null;
    variation: { id: number; name: string; sale_unit: string; sale_unit_label: string; min_quantity: string; max_quantity: string | null; step_quantity: string; is_active: boolean } | null;
  }>;
  packages: CartPackageLine[];
  item_count: number;
  subtotal_kobo: number;
  subtotal_formatted: string;
  discount_kobo: number;
  discount_formatted: string;
  total_kobo: number;
  total_formatted: string;
  currency: string;
  has_issues: boolean;
  can_checkout: boolean;
}

type PageProps = {
  cart: CartSummary | null;
  recommendations?: CatalogProduct[];
  canManageCart: boolean;
  flash?: { status?: string | null };
  errors?: Record<string, string>;
  [key: string]: unknown;
};

function formatQty(value: string): string {
  return value.replace(/\.00$/, '').replace(/(\.\d*[1-9])0+$/, '$1');
}

function recommendationPrice(product: CatalogProduct): string {
  if (product.lowest_price) {
    return product.lowest_price.formatted;
  }
  const firstPrice = product.variations?.find((v) => v.price)?.price?.formatted;
  return firstPrice ?? 'Price unavailable';
}

function recommendationAvailability(product: CatalogProduct, variation: CatalogVariation | null): { label: string; tone: 'success' | 'danger' | 'warning' | 'neutral' } {
  if (!variation) {
    return { label: 'Unavailable', tone: 'danger' };
  }
  if (variation.in_stock === true) {
    return { label: 'In stock', tone: 'success' };
  }
  if (product.is_pre_order_eligible) {
    return { label: 'Pre-order available', tone: 'warning' };
  }
  if (variation.in_stock === false) {
    return { label: 'Unavailable', tone: 'danger' };
  }
  return { label: 'Availability unavailable', tone: 'neutral' };
}

function CartRecommendationCard({ product }: { product: CatalogProduct }) {
  const { props } = usePage<{ auth?: { user?: { id: number } | null } }>();
  const variations = product.variations ?? [];
  const [selectedId, setSelectedId] = useState<number | null>(variations[0]?.id ?? null);
  const [quantity, setQuantity] = useState<string>(variations[0]?.min_quantity ?? '1');
  const [adding, setAdding] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const selected = useMemo(() => variations.find((v) => v.id === selectedId) ?? variations[0] ?? null, [selectedId, variations]);
  const isLoggedIn = Boolean(props.auth?.user);
  const availability = recommendationAvailability(product, selected);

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

  return (
    <Card interactive className="flex flex-col overflow-hidden p-0">
      <Link href={`/products/${product.slug}`} className="flex h-32 items-center justify-center overflow-hidden bg-[var(--color-surface-soft)]">
        {product.image_url ? (
          <img src={product.image_url} alt={product.name} className="h-full w-full object-cover" />
        ) : (
          <span className="text-3xl text-[var(--color-text-muted)]" aria-hidden="true">▤</span>
        )}
      </Link>
      <div className="flex flex-1 flex-col gap-2 p-3">
        <Link href={`/products/${product.slug}`} className="font-semibold text-[var(--color-text-primary)] hover:text-[var(--color-brand-700)]">{product.name}</Link>
        <p className="text-sm font-bold text-[var(--color-text-price)]">{recommendationPrice(product)}</p>
        <Badge tone={availability.tone}>{availability.label}</Badge>

        {variations.length > 1 ? (
          <div className="flex flex-wrap gap-1">
            {variations.map((variation) => (
              <button
                key={variation.id}
                type="button"
                onClick={() => selectVariation(variation)}
                className={`rounded-full px-2.5 py-1 text-xs font-medium ${selected?.id === variation.id ? 'bg-[var(--color-brand-600)] text-white' : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)]'}`}
              >
                {variation.name}
              </button>
            ))}
          </div>
        ) : selected && variations.length === 1 ? (
          <p className="text-xs text-[var(--color-text-secondary)]">{selected.name}</p>
        ) : (
          <p className="text-xs text-[var(--color-text-danger)]">No active variation to select.</p>
        )}

        {selected && (
          <div className="mt-auto space-y-2">
            <label className="text-xs font-medium text-[var(--color-text-primary)]" htmlFor={`cart-rec-qty-${product.id}`}>Quantity ({selected.sale_unit})</label>
            <input
              id={`cart-rec-qty-${product.id}`}
              type="number"
              min={selected.min_quantity}
              max={selected.max_quantity ?? undefined}
              step={selected.step_quantity}
              value={quantity}
              onChange={(e) => setQuantity(e.target.value)}
              className="h-9 w-full rounded-[10px] border border-[var(--color-border)] bg-white px-3 text-sm text-[var(--color-text-primary)]"
            />
            <Button type="button" fullWidth size="sm" disabled={!selected.in_stock} loading={adding} onClick={handleAdd}>
              {adding ? 'Adding...' : isLoggedIn ? (selected.in_stock ? 'Add to cart' : 'Unavailable') : 'Sign in to add'}
            </Button>
            {error && <p className="text-xs font-medium text-[var(--color-danger)]">{error}</p>}
          </div>
        )}
      </div>
    </Card>
  );
}

export default function Cart() {
  const { props } = usePage<PageProps>();
  const cart = props.cart;
  const recommendations = props.recommendations ?? [];
  const items = cart?.items ?? [];
  const packages = cart?.packages ?? [];
  const status = props.flash?.status;
  const cartError = props.errors?.cart;

  const updateQty = (itemId: number, quantity: string) => {
    router.put(`/cart/items/${itemId}`, { quantity }, { preserveScroll: true });
  };

  const remove = (itemId: number) => {
    router.delete(`/cart/items/${itemId}`, { preserveScroll: true });
  };

  return (
    <PublicLayout cartCount={cart?.item_count ?? 0}>
      <Head title="FRESH FREEZE | Cart" />
      <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Cart</p>
        <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)]">Your cart</h1>
        <p className="mt-2 text-sm text-[var(--color-text-secondary)]">Review items before checkout. Totals are calculated from current server prices.</p>

        {status && <div className="mt-4"><Alert tone="success">{status}</Alert></div>}
        {cartError && <div className="mt-4"><Alert tone="danger" title="Checkout blocked">{cartError}</Alert></div>}

        {!props.canManageCart || !cart ? (
          <div className="mt-8">
            <EmptyState
              icon="🛒"
              title="Sign in to use your cart"
              description="Your cart is saved to your customer account so it stays available across sessions."
              action={<Link href="/customer/login"><Button>Sign in</Button></Link>}
            />
          </div>
        ) : items.length === 0 && packages.length === 0 ? (
          <div className="mt-8"><EmptyState icon="🛒" title="Your cart is empty" description="Add some fresh proteins from the shop." action={<Link href="/shop"><Button>Browse shop</Button></Link>} /></div>
        ) : (<>
          <div className="mt-8 grid gap-6 lg:grid-cols-[1fr_360px]">
            <div className="space-y-4">
              {cart.has_issues && (
                <Alert tone="warning" title="Some items need attention">
                  Review unavailable items, quantity rules, or stock changes before checkout.
                </Alert>
              )}
              {items.map((item) => {
                const variation = item.variation;
                const product = item.product;
                const qty = Number(item.quantity);
                const step = Number(variation?.step_quantity ?? '1');
                const min = Number(variation?.min_quantity ?? '0');
                const max = variation?.max_quantity ? Number(variation.max_quantity) : null;
                const canDecrease = qty - step >= min;
                const canIncrease = max === null ? true : qty + step <= max;

                return (
                  <div key={item.id} className="flex flex-col gap-4 rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-4 shadow-[var(--shadow-sm)] sm:flex-row sm:items-center">
                    <div className="flex h-28 w-full items-center justify-center overflow-hidden rounded-[14px] bg-[var(--color-surface-soft)] sm:w-28">
                      {product?.image_url ? (
                        <img src={product.image_url} alt={product.name} className="h-full w-full object-cover" />
                      ) : (
                        <span className="text-2xl text-[var(--color-text-muted)]">▤</span>
                      )}
                    </div>
                    <div className="flex-1">
                      <div className="flex flex-wrap items-center gap-2">
                        <Link href={product ? `/products/${product.slug}` : '/shop'} className="font-semibold text-[var(--color-text-primary)] hover:text-[var(--color-brand-700)]">
                          {product?.name ?? 'Unavailable product'}
                        </Link>
                        {item.is_pre_order ? <Badge tone="warning">Pre-order</Badge> : item.in_stock ? <Badge tone="success">In stock</Badge> : <Badge tone="danger">Unavailable</Badge>}
                      </div>
                      <p className="text-sm text-[var(--color-text-muted)]">
                        {variation ? `${variation.name} • ${item.unit_price_formatted ?? 'Price unavailable'} / ${variation.sale_unit}` : 'Variation unavailable'}
                      </p>
                      {variation && (
                        <p className="mt-1 text-xs text-[var(--color-text-muted)]">
                          Min {formatQty(variation.min_quantity)} · step {formatQty(variation.step_quantity)}{variation.max_quantity ? ` · max ${formatQty(variation.max_quantity)}` : ''} {variation.sale_unit}
                        </p>
                      )}
                      {item.issues.length > 0 && (
                        <div className="mt-2 space-y-1">
                          {item.issues.map((issue) => (
                            <p key={issue} className="text-xs font-medium text-[var(--color-danger)]">{issue}</p>
                          ))}
                        </div>
                      )}
                      <div className="mt-3 flex flex-wrap items-center gap-3">
                        <div className="inline-flex items-center rounded-[10px] border border-[var(--color-border)]">
                          <button type="button" disabled={!canDecrease} onClick={() => updateQty(item.id, (qty - step).toFixed(2))} className="h-9 w-9 rounded-l-[10px] text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] disabled:opacity-40">−</button>
                          <span className="w-20 text-center text-sm font-medium">{formatQty(item.quantity)} {variation?.sale_unit ?? ''}</span>
                          <button type="button" disabled={!canIncrease} onClick={() => updateQty(item.id, (qty + step).toFixed(2))} className="h-9 w-9 rounded-r-[10px] text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] disabled:opacity-40">+</button>
                        </div>
                        <button type="button" onClick={() => remove(item.id)} className="text-sm font-medium text-[var(--color-danger)] hover:underline">Remove</button>
                      </div>
                    </div>
                    <p className="text-lg font-bold text-[var(--color-text-price)]">{item.line_total_formatted ?? '—'}</p>
                  </div>
                );
              })}
              {packages.map((pkg) => (
                <div key={pkg.id ?? pkg.package_id} className="rounded-[var(--radius-xl)] border border-[var(--color-border-brand)] bg-white p-4 shadow-[var(--shadow-sm)]">
                  <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                      <div className="flex flex-wrap items-center gap-2">
                        <h3 className="font-semibold text-[var(--color-text-primary)]">{pkg.name}</h3>
                        <Badge tone="ice">Package</Badge>
                        <Badge tone={pkg.is_available ? 'success' : 'danger'}>{pkg.is_available ? 'In stock' : 'Unavailable'}</Badge>
                      </div>
                      <ul className="mt-2 list-disc pl-5 text-xs text-[var(--color-text-secondary)]">
                        {pkg.contents.map((content) => (
                          <li key={content.product_variation_id}>
                            {content.product_name} · {content.variation_name} — {formatQty(content.quantity)} {content.sale_unit}
                          </li>
                        ))}
                      </ul>
                      {pkg.issues.length > 0 && (
                        <div className="mt-2 space-y-1">{pkg.issues.map((issue) => <p key={issue} className="text-xs font-medium text-[var(--color-danger)]">{issue}</p>)}</div>
                      )}
                    </div>
                    <div className="text-right">
                      <p className="text-lg font-bold text-[var(--color-text-price)]">{pkg.line_total_formatted}</p>
                      {pkg.discount_kobo > 0 && <p className="text-xs font-medium text-[var(--color-brand-600)]">Saved {pkg.discount_formatted}</p>}
                    </div>
                  </div>
                  {pkg.id !== null && (
                    <div className="mt-3 flex flex-wrap items-center gap-3">
                      <div className="inline-flex items-center rounded-[10px] border border-[var(--color-border)]">
                        <button type="button" disabled={pkg.package_quantity <= 1} onClick={() => router.put(updateCartPackage.url(pkg.id as number), { package_quantity: pkg.package_quantity - 1 }, { preserveScroll: true })} className="h-9 w-9 rounded-l-[10px] text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] disabled:opacity-40">−</button>
                        <span className="w-16 text-center text-sm font-medium">{pkg.package_quantity}</span>
                        <button type="button" onClick={() => router.put(updateCartPackage.url(pkg.id as number), { package_quantity: pkg.package_quantity + 1 }, { preserveScroll: true })} className="h-9 w-9 rounded-r-[10px] text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]">+</button>
                      </div>
                      <button type="button" onClick={() => router.delete(removeCartPackage.url(pkg.id as number), { preserveScroll: true })} className="text-sm font-medium text-[var(--color-danger)] hover:underline">Remove</button>
                    </div>
                  )}
                </div>
              ))}
            </div>
            <Card className="h-fit" padding="md">
              <h2 className="text-lg font-semibold">Order summary</h2>
              <div className="mt-4 space-y-3 text-sm">
                <div className="flex justify-between"><span className="text-[var(--color-text-secondary)]">Subtotal</span><span className="font-medium">{cart.subtotal_formatted}</span></div>
                {cart.discount_kobo > 0 && <div className="flex justify-between"><span className="text-[var(--color-text-secondary)]">Package discount</span><span className="font-medium text-[var(--color-brand-600)]">−{cart.discount_formatted}</span></div>}
                <div className="flex justify-between"><span className="text-[var(--color-text-secondary)]">Delivery</span><span className="font-medium">Calculated at checkout</span></div>
                <div className="border-t border-[var(--color-border)] pt-3 flex justify-between text-base font-bold"><span>Total</span><span className="text-[var(--color-text-price)]">{cart.total_formatted}</span></div>
              </div>
              <p className="mt-3 text-xs text-[var(--color-text-muted)]">Server-calculated from current prices. Delivery fee is added at checkout.</p>
              <div className="mt-5 space-y-3">
                <Button fullWidth disabled={!cart.can_checkout} onClick={() => router.post('/cart/validate')}>Proceed to checkout</Button>
                <Link href="/shop" className="block"><Button variant="secondary" fullWidth>Continue shopping</Button></Link>
              </div>
            </Card>
          </div>

          {recommendations.length > 0 && (
            <section className="mt-8" aria-labelledby="cart-recommendations-heading">
              <h2 id="cart-recommendations-heading" className="font-[family-name:var(--font-heading)] text-xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-2xl">Complete Your Meal</h2>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Add a little more to your meal. These pair well with your cart. Nothing is added automatically.</p>
              <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {recommendations.map((recommendation) => (
                  <CartRecommendationCard key={recommendation.id} product={recommendation} />
                ))}
              </div>
            </section>
          )}
          </>
        )}
      </section>
    </PublicLayout>
  );
}
