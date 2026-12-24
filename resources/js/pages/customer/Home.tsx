import { Head, Link } from '@inertiajs/react';
import * as catalogActions from '@/actions/App/Http/Controllers/Customer/CatalogController';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Badge, EmptyState } from '../../components/ui-system';
const testimonials = [
  { name: 'Amina O.', area: 'Bodija, Ibadan', quote: 'The chicken was clean, properly cut, and still cold when it arrived. Ordering was straightforward.', rating: 5 },
  { name: 'Tunde A.', area: 'Akobo, Ibadan', quote: 'I like that I can pick the exact cut and quantity. Delivery was faster than I expected.', rating: 5 },
  { name: 'Chidinma E.', area: 'Ring Road, Ibadan', quote: 'Good packaging and the meat quality is consistent. Fresh Freeze is now my go-to.', rating: 4 },
];

function formatNairaFallback(kobo: number): string {
  return `₦${(kobo / 100).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}
import type { CatalogCategory, CatalogProduct, PromotionalPackage } from '../../types';

interface HomeProps {
  featuredProducts?: CatalogProduct[];
  categories?: CatalogCategory[];
  packages?: PromotionalPackage[];
  catalogError?: string | null;
}

function SectionTitle({ eyebrow, title, text, center }: { eyebrow?: string; title: string; text?: string; center?: boolean }) {
  return (
    <div className={center ? 'mx-auto max-w-2xl text-center' : ''}>
      {eyebrow && <p className="mb-2 text-[12px] font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">{eyebrow}</p>}
      <h2 className="font-[family-name:var(--font-heading)] text-2xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-3xl">{title}</h2>
      {text && <p className="mt-3 text-sm leading-6 text-[var(--color-text-secondary)] sm:text-base">{text}</p>}
    </div>
  );
}

function availabilityFor(product: CatalogProduct): { label: string; tone: 'success' | 'danger' | 'warning' | 'neutral' } {
  const variations = product.variations ?? [];
  if (variations.some((v) => v.in_stock === true)) return { label: 'In stock', tone: 'success' };
  if (product.is_pre_order_eligible) return { label: 'Pre-order', tone: 'warning' };
  if (variations.some((v) => v.in_stock === false)) return { label: 'Unavailable', tone: 'danger' };
  return { label: 'Availability unavailable', tone: 'neutral' };
}

export default function Home({ featuredProducts = [], categories = [], packages = [], catalogError = null }: HomeProps) {
  const featured = featuredProducts[0];
  const featuredPrice = featured?.lowest_price?.formatted ?? formatNairaFallback(650000);

  return (
    <PublicLayout>
      <Head title="FRESH FREEZE | Fresh frozen proteins in Ibadan" />
      <section className="relative overflow-hidden bg-[linear-gradient(135deg,#F0F7FF_0%,#F4F7FB_45%,#EAF9FF_100%)]">
        <div className="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-2 lg:items-center lg:px-8 lg:py-20">
          <div className="animate-fade-up">
            <div className="inline-flex items-center gap-2 rounded-full border border-[var(--color-border-brand)] bg-white/80 px-3 py-1.5 text-xs font-medium text-[var(--color-brand-700)] shadow-[var(--shadow-xs)]">
              <span className="h-2 w-2 rounded-full bg-[var(--color-ice-500)]" /> Cold-chain handled • Ibadan delivery
            </div>
            <h1 className="mt-5 font-[family-name:var(--font-heading)] text-4xl font-extrabold leading-[1.1] tracking-tight text-[var(--color-text-primary)] sm:text-5xl lg:text-6xl">
              Freshly frozen proteins, <span className="text-[var(--color-brand-600)]">delivered right.</span>
            </h1>
            <p className="mt-5 max-w-xl text-base leading-7 text-[var(--color-text-secondary)] sm:text-lg">
              Order premium beef, chicken, turkey, and fish in exact quantities. Clean cuts, transparent pricing in Naira, and reliable delivery across Ibadan.
            </p>
            <div className="mt-7 flex flex-wrap items-center gap-3">
              <Link href={catalogActions.index.url()} className="inline-flex items-center rounded-[12px] bg-[var(--color-brand-600)] px-6 py-3 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)]">Shop proteins</Link>
              <Link href="/track-order" className="inline-flex items-center rounded-[12px] border border-[var(--color-border-strong)] bg-white px-6 py-3 text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Track an order</Link>
            </div>
            <div className="mt-8 flex flex-wrap gap-6 text-sm text-[var(--color-text-secondary)]">
              <div className="flex items-center gap-2"><span className="flex h-8 w-8 items-center justify-center rounded-full bg-[var(--color-surface-blue)] text-[var(--color-brand-600)]">✓</span>Exact weighing</div>
              <div className="flex items-center gap-2"><span className="flex h-8 w-8 items-center justify-center rounded-full bg-[var(--color-ice-50)] text-[var(--color-ice-700)]">❄</span>Cold-chain care</div>
              <div className="flex items-center gap-2"><span className="flex h-8 w-8 items-center justify-center rounded-full bg-[var(--color-success-bg)] text-[var(--color-success)]">₦</span>Clear Naira pricing</div>
            </div>
          </div>
          <div className="relative animate-fade-up">
            <div className="absolute -top-4 -left-4 h-24 w-24 rounded-full bg-[var(--color-ice-100)] blur-2xl" />
            <div className="absolute -right-2 -bottom-6 h-32 w-32 rounded-full bg-[var(--color-brand-100)] blur-2xl" />
            <div className="relative rounded-[28px] border border-white/70 bg-white/70 p-3 shadow-[var(--shadow-xl)] backdrop-blur">
              <img src="https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=1200&q=80" alt="Premium frozen beef cuts prepared for delivery" className="h-[320px] w-full rounded-[22px] object-cover sm:h-[420px]" />
              <div className="absolute top-8 left-8 rounded-[16px] border border-[var(--color-border)] bg-white/95 px-4 py-3 shadow-[var(--shadow-md)] animate-floaty">
                <p className="text-xs text-[var(--color-text-muted)]">Today&apos;s pick</p>
                <p className="font-semibold text-[var(--color-text-primary)]">{featured?.name ?? 'Beef Boneless'}</p>
                <p className="text-sm font-bold text-[var(--color-text-price)]">{featuredPrice}{featured?.lowest_price ? ' / unit' : '/kg'}</p>
              </div>
              <div className="absolute right-8 bottom-8 rounded-[16px] bg-[var(--color-brand-950)] px-4 py-3 text-white shadow-[var(--shadow-lg)]">
                <p className="text-xs text-white/70">Delivery ETA</p>
                <p className="font-semibold">Same day in Ibadan</p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div className="flex items-end justify-between gap-4">
          <SectionTitle eyebrow="Shop by category" title="Quality proteins for every meal" text="Browse our core categories. Every item is handled with cold-chain care." />
          <Link href={catalogActions.index.url()} className="hidden text-sm font-semibold text-[var(--color-brand-600)] hover:text-[var(--color-brand-700)] sm:inline-flex">View all →</Link>
        </div>
        {catalogError && <div className="mt-6"><Alert tone="danger" title="Could not load catalogue">{catalogError}</Alert></div>}
        {categories.length === 0 && !catalogError ? (
          <div className="mt-8"><EmptyState icon="▤" title="Categories coming soon" description="Published categories will appear here when they are available." /></div>
        ) : (
          <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {categories.map((c) => (
              <Link key={c.id} href={catalogActions.index.url({ query: { category: c.slug } })} className="group rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)] transition hover:-translate-y-0.5 hover:shadow-[var(--shadow-md)]">
                <div className="flex items-start justify-between">
                  <div className="flex h-12 w-12 items-center justify-center rounded-[14px] bg-[var(--color-brand-50)] text-xl text-[var(--color-brand-700)]">▣</div>
                  <span className="rounded-full bg-[var(--color-surface-soft)] px-2.5 py-1 text-[11px] font-medium text-[var(--color-text-muted)]">{c.published_products_count ?? 0} items</span>
                </div>
                <h3 className="mt-4 text-lg font-semibold text-[var(--color-text-primary)]">{c.name}</h3>
                <p className="mt-1 text-sm text-[var(--color-text-secondary)]">{c.description || 'Browse available products in this category.'}</p>
                <p className="mt-4 text-sm font-medium text-[var(--color-brand-600)]">Browse {c.name.toLowerCase()} →</p>
              </Link>
            ))}
          </div>
        )}
      </section>

      <section className="bg-[var(--color-background-soft)] py-14">
        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <div className="flex items-end justify-between gap-4">
            <SectionTitle eyebrow="Popular picks" title="Customer favourites" text="Published products with current prices and availability." />
            <Link href={catalogActions.index.url()} className="hidden text-sm font-semibold text-[var(--color-brand-600)] sm:inline-flex">Shop all →</Link>
          </div>
          {featuredProducts.length === 0 && !catalogError ? (
            <div className="mt-8"><EmptyState icon="🧊" title="Products coming soon" description="Published products will appear here when they are available." action={<Link href={catalogActions.index.url()} className="inline-flex items-center rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2.5 text-sm font-semibold text-white">Browse shop</Link>} /></div>
          ) : (
            <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
              {featuredProducts.slice(0, 4).map((p) => {
                const availability = availabilityFor(p);
                return (
                  <div key={p.id} className="group overflow-hidden rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)] transition hover:shadow-[var(--shadow-md)]">
                    <Link href={catalogActions.show.url(p.slug)} className="block">
                      <div className="relative flex h-48 items-center justify-center bg-[var(--color-surface-soft)]">
                        {p.image_url ? <img src={p.image_url} alt={p.name} className="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]" loading="lazy" /> : <span className="text-3xl text-[var(--color-text-muted)]">▤</span>}
                        <div className="absolute top-3 left-3 flex gap-2">
                          <Badge tone="ice">{p.storage_condition_label}</Badge>
                          <Badge tone={availability.tone}>{availability.label}</Badge>
                        </div>
                      </div>
                    </Link>
                    <div className="p-4">
                      <p className="text-xs text-[var(--color-text-muted)]">{p.category?.name ?? 'Catalogue'}</p>
                      <Link href={catalogActions.show.url(p.slug)} className="mt-1 block font-semibold text-[var(--color-text-primary)] hover:text-[var(--color-brand-700)]">{p.name}</Link>
                      <div className="mt-3 flex items-baseline gap-2">
                        <span className="text-lg font-bold text-[var(--color-text-price)]">{p.lowest_price?.formatted ?? 'Price unavailable'}</span>
                        {p.lowest_price && <span className="text-xs text-[var(--color-text-muted)]">/ unit</span>}
                      </div>
                      <div className="mt-4 flex gap-2">
                        <Link href={catalogActions.show.url(p.slug)} className="inline-flex flex-1 items-center justify-center rounded-[10px] bg-[var(--color-brand-600)] px-3 py-2.5 text-sm font-semibold text-white hover:bg-[var(--color-brand-700)]">View product</Link>
                      </div>
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </div>
      </section>

      {packages.length > 0 && (
        <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
          <div className="flex items-end justify-between gap-4">
            <SectionTitle eyebrow="Bulk & party packages" title="Save on configured bundles" text="Server-priced bundles with full-stock guarantees." />
            <Link href={`${catalogActions.index.url()}#packages`} className="hidden text-sm font-semibold text-[var(--color-brand-600)] sm:inline-flex">View packages →</Link>
          </div>
          <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            {packages.map((pkg) => (
              <div key={pkg.id} className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                <div className="flex items-start justify-between gap-2">
                  <h3 className="font-semibold text-[var(--color-text-primary)]">{pkg.name}</h3>
                  <Badge tone={pkg.is_available ? 'success' : 'warning'}>{pkg.is_available ? 'Available' : 'Unavailable'}</Badge>
                </div>
                <p className="mt-2 text-2xl font-bold text-[var(--color-text-price)]">{pkg.unit_price_formatted ?? 'Price unavailable'}</p>
                {pkg.discount_per_unit_kobo > 0 && <p className="mt-1 text-xs font-medium text-[var(--color-brand-600)]">Save {pkg.discount_per_unit_formatted} per package</p>}
                <p className="mt-3 line-clamp-2 text-xs text-[var(--color-text-secondary)]">{pkg.contents.map((c) => `${c.quantity_per_package} ${c.sale_unit} ${c.product_name}`).join(' · ')}</p>
              </div>
            ))}
          </div>
        </section>
      )}

      <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <SectionTitle eyebrow="How it works" title="From freezer to your doorstep" text="A simple, trustworthy flow built for busy homes and food businesses in Ibadan." center />
        <div className="mt-10 grid gap-5 md:grid-cols-3">
          {[
            { step: '01', title: 'Choose your protein', text: 'Browse categories, pick your cut, and select the exact quantity you need.', icon: '🛒' },
            { step: '02', title: 'We weigh & pack', text: 'Our team portions accurately, packs hygienically, and keeps your order cold-chain safe.', icon: '⚖️' },
            { step: '03', title: 'Fast Ibadan delivery', text: 'Track your order status and receive your proteins at your doorstep, fresh-frozen.', icon: '🚚' },
          ].map((s) => (
            <div key={s.step} className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)]">
              <div className="flex items-center justify-between">
                <span className="flex h-12 w-12 items-center justify-center rounded-[14px] bg-[var(--color-surface-blue)] text-2xl">{s.icon}</span>
                <span className="font-[family-name:var(--font-heading)] text-3xl font-extrabold text-[var(--color-brand-100)]">{s.step}</span>
              </div>
              <h3 className="mt-5 text-lg font-semibold text-[var(--color-text-primary)]">{s.title}</h3>
              <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">{s.text}</p>
            </div>
          ))}
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-4 pb-6 sm:px-6 lg:px-8">
        <div className="grid gap-6 overflow-hidden rounded-[28px] bg-[linear-gradient(135deg,#0B264B_0%,#104DA0_100%)] p-8 text-white shadow-[var(--shadow-xl)] lg:grid-cols-2 lg:items-center lg:p-10">
          <div>
            <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-brand-200)] uppercase">Built for trust</p>
            <h2 className="mt-3 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight sm:text-4xl">Quality you can see. Quantity you can trust.</h2>
            <p className="mt-4 max-w-xl text-sm leading-7 text-white/80 sm:text-base">FRESH FREEZE serves Ibadan households and food businesses with transparent pricing, hygienic handling, and dependable delivery. No guesswork — just the exact protein you ordered.</p>
            <div className="mt-6 flex flex-wrap gap-3">
              <Link href={catalogActions.index.url()} className="rounded-[12px] bg-white px-5 py-3 text-sm font-semibold text-[var(--color-brand-800)] hover:bg-[var(--color-brand-50)]">Start shopping</Link>
              <Link href="/about" className="rounded-[12px] border border-white/30 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10">Learn about us</Link>
            </div>
          </div>
          <div className="grid grid-cols-2 gap-4">
            {[
              { value: '100%', label: 'Exact-weight promise' },
              { value: 'Same day', label: 'Ibadan delivery options' },
              { value: 'Cold-chain', label: 'Handled with care' },
              { value: '₦', label: 'Transparent pricing' },
            ].map((s) => (
              <div key={s.label} className="rounded-[18px] border border-white/15 bg-white/10 p-4 backdrop-blur">
                <p className="text-2xl font-bold">{s.value}</p>
                <p className="mt-1 text-sm text-white/75">{s.label}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <SectionTitle eyebrow="Testimonials" title="Loved by homes across Ibadan" text="Mock testimonials representing the experience we aim to deliver." center />
        <div className="mt-8 grid gap-5 md:grid-cols-3">
          {testimonials.map((t) => (
            <div key={t.name} className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)]">
              <div className="flex gap-1 text-[var(--color-rating)]">{'★'.repeat(t.rating)}<span className="text-[var(--color-border-strong)]">{'★'.repeat(5 - t.rating)}</span></div>
              <p className="mt-4 text-sm leading-7 text-[var(--color-text-secondary)]">“{t.quote}”</p>
              <div className="mt-5 flex items-center gap-3">
                <div className="flex h-10 w-10 items-center justify-center rounded-full bg-[var(--color-brand-100)] font-semibold text-[var(--color-brand-700)]">{t.name.charAt(0)}</div>
                <div>
                  <p className="text-sm font-semibold text-[var(--color-text-primary)]">{t.name}</p>
                  <p className="text-xs text-[var(--color-text-muted)]">{t.area}</p>
                </div>
              </div>
            </div>
          ))}
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
        <div className="grid gap-8 rounded-[28px] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)] lg:grid-cols-2 lg:items-center lg:p-8">
          <img src="https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=1200&q=80" alt="Fresh protein cuts prepared hygienically" className="h-72 w-full rounded-[20px] object-cover lg:h-full" loading="lazy" />
          <div>
            <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">About Fresh Freeze</p>
            <h2 className="mt-3 font-[family-name:var(--font-heading)] text-3xl font-bold text-[var(--color-text-primary)]">Built to make premium proteins easy to buy.</h2>
            <p className="mt-4 text-sm leading-7 text-[var(--color-text-secondary)] sm:text-base">We&apos;re an Ibadan-focused frozen protein brand committed to quality, hygiene, and honest quantity. From everyday meals to parties, we help you buy confidently and get it delivered cold.</p>
            <ul className="mt-5 space-y-3 text-sm text-[var(--color-text-secondary)]">
              {['Hygienic handling and clean cuts', 'Transparent Naira pricing per kg', 'Delivery across major Ibadan areas'].map((x) => (
                <li key={x} className="flex items-center gap-3"><span className="flex h-6 w-6 items-center justify-center rounded-full bg-[var(--color-success-bg)] text-[var(--color-success)]">✓</span>{x}</li>
              ))}
            </ul>
            <Link href="/about" className="mt-6 inline-flex rounded-[12px] bg-[var(--color-brand-600)] px-5 py-3 text-sm font-semibold text-white hover:bg-[var(--color-brand-700)]">Read our story</Link>
          </div>
        </div>
      </section>
    </PublicLayout>
  );
}
