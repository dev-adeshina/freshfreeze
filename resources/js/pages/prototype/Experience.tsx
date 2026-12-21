import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import {
  adminInventory,
  adminOrders,
  adminStats,
  categories,
  deliveryZones,
  formatNaira,
  products,
  sampleOrders,
  testimonials,
  type OrderStatus,
  type Product,
} from '../../components/prototype/data';

type Screen =
  | 'home' | 'about' | 'contact' | 'privacy' | 'terms'
  | 'shop' | 'product' | 'cart' | 'checkout' | 'confirmation'
  | 'account' | 'orders' | 'track-order'
  | 'admin-dashboard' | 'admin-catalogue' | 'admin-inventory' | 'admin-orders'
  | 'admin-fulfilment' | 'admin-delivery' | 'admin-payments' | 'admin-staff' | 'admin-reporting'
  | 'mobile';

type CartItem = { productId: string; name: string; pricePerKg: number; kg: number; image: string; cut: string };

const navItems = [
  { label: 'Home', href: '/', screen: 'home' },
  { label: 'Shop', href: '/shop', screen: 'shop' },
  { label: 'About', href: '/about', screen: 'about' },
  { label: 'Contact', href: '/contact', screen: 'contact' },
  { label: 'Admin', href: '/admin', screen: 'admin-dashboard' },
];

const adminNav = [
  { label: 'Dashboard', href: '/admin', key: 'admin-dashboard' },
  { label: 'Catalogue', href: '/admin/catalogue', key: 'admin-catalogue' },
  { label: 'Inventory', href: '/admin/inventory', key: 'admin-inventory' },
  { label: 'Orders', href: '/admin/orders', key: 'admin-orders' },
  { label: 'Fulfilment', href: '/admin/fulfilment', key: 'admin-fulfilment' },
  { label: 'Delivery', href: '/admin/delivery', key: 'admin-delivery' },
  { label: 'Payments', href: '/admin/payments', key: 'admin-payments' },
  { label: 'Staff', href: '/admin/staff', key: 'admin-staff' },
  { label: 'Reporting', href: '/admin/reporting', key: 'admin-reporting' },
];

function Badge({ children, tone = 'info' }: { children: React.ReactNode; tone?: 'info' | 'success' | 'warning' | 'danger' | 'neutral' | 'ice' }) {
  const tones: Record<string, string> = {
    info: 'bg-[var(--color-info-bg)] text-[var(--color-info)]',
    success: 'bg-[var(--color-success-bg)] text-[var(--color-success)]',
    warning: 'bg-[var(--color-warning-bg)] text-[var(--color-warning)]',
    danger: 'bg-[var(--color-danger-bg)] text-[var(--color-danger)]',
    neutral: 'bg-[var(--color-neutral-bg)] text-[var(--color-neutral)]',
    ice: 'bg-[var(--color-ice-100)] text-[var(--color-ice-700)]',
  };
  return <span className={`inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-medium ${tones[tone]}`}>{children}</span>;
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

function StatCard({ label, value, change, tone }: { label: string; value: string; change: string; tone: string }) {
  const toneMap: Record<string, string> = { brand: 'text-[var(--color-brand-600)]', success: 'text-[var(--color-success)]', warning: 'text-[var(--color-warning)]', info: 'text-[var(--color-info)]' };
  return (
    <div className="rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
      <p className="text-sm text-[var(--color-text-secondary)]">{label}</p>
      <p className="mt-2 text-2xl font-bold text-[var(--color-text-primary)]">{value}</p>
      <p className={`mt-2 text-xs font-medium ${toneMap[tone] ?? 'text-[var(--color-text-muted)]'}`}>{change}</p>
    </div>
  );
}

export default function Experience() {
  const page = usePage<{ screen: Screen }>();
  const screen = (page.props.screen ?? 'home') as Screen;
  const url = page.url;
  const params = new URLSearchParams(url.includes('?') ? url.split('?')[1] : '');
  const productId = url.match(/\/products\/([^/?]+)/)?.[1] || params.get('id') || 'p1';
  const selectedProduct = products.find((p) => p.id === productId) ?? products[0];

  const [search, setSearch] = useState(params.get('q') ?? '');
  const [activeCategory, setActiveCategory] = useState<string>(params.get('category') ?? 'all');
  const defaultCart: CartItem[] = [
    { productId: 'p1', name: 'Premium Beef Boneless', pricePerKg: 6500, kg: 2, image: products[0].image, cut: 'Boneless' },
    { productId: 'p2', name: 'Chicken Wings (Party Pack)', pricePerKg: 5200, kg: 1, image: products[1].image, cut: 'Wings' },
  ];
  const [cart, setCart] = useState<CartItem[]>(() => {
    if (typeof window === 'undefined') return defaultCart;
    try {
      const raw = window.localStorage.getItem('ff_cart');
      if (!raw) return defaultCart;
      const parsed = JSON.parse(raw) as unknown;
      return Array.isArray(parsed) ? (parsed as CartItem[]) : defaultCart;
    } catch {
      return defaultCart;
    }
  });
  useEffect(() => {
    try {
      window.localStorage.setItem('ff_cart', JSON.stringify(cart));
    } catch {
      // ignore prototype storage errors
    }
  }, [cart]);
  const [selectedCut, setSelectedCut] = useState(selectedProduct.cuts[0]);
  const [qtyKg, setQtyKg] = useState(1);
  const [checkoutStep, setCheckoutStep] = useState(0);
  const [deliveryZone, setDeliveryZone] = useState('Bodija');
  const [deliveryWindow, setDeliveryWindow] = useState('Same-day (2-4 hrs)');
  const [paymentMethod, setPaymentMethod] = useState('Card (Paystack - mock)');
  const [orderPlaced, setOrderPlaced] = useState(false);
  const [notice, setNotice] = useState<string | null>(null);
  const [adminTab, setAdminTab] = useState('All');
  const [mobileTab, setMobileTab] = useState<'home' | 'shop' | 'cart' | 'orders' | 'profile'>('home');
  const [catalogueView, setCatalogueView] = useState<'grid' | 'list'>('grid');
  const [loadingDemo, setLoadingDemo] = useState(false);

  const filteredProducts = useMemo(() => {
    return products.filter((p) => {
      const matchCat = activeCategory === 'all' || p.category === activeCategory;
      const q = search.toLowerCase().trim();
      const matchQ = !q || p.name.toLowerCase().includes(q) || p.category.toLowerCase().includes(q);
      return matchCat && matchQ;
    });
  }, [activeCategory, search]);

  const subtotal = cart.reduce((s, i) => s + i.pricePerKg * i.kg, 0);
  const deliveryFee = deliveryZone === 'Bodija' ? 1500 : deliveryZone === 'Akobo' ? 2000 : 1800;
  const total = subtotal + deliveryFee;
  const confirmationTotal = cart.length > 0 ? total : 19700;

  const addToCart = (p: Product, kg = 1, cut?: string) => {
    setCart((prev) => {
      const found = prev.find((i) => i.productId === p.id && i.cut === (cut ?? p.cuts[0]));
      if (found) return prev.map((i) => i.productId === p.id && i.cut === (cut ?? p.cuts[0]) ? { ...i, kg: i.kg + kg } : i);
      return [...prev, { productId: p.id, name: p.name, pricePerKg: p.pricePerKg, kg, image: p.image, cut: cut ?? p.cuts[0] }];
    });
    setNotice(`${p.name} added to cart (mock).`);
    setTimeout(() => setNotice(null), 2000);
  };

  const updateKg = (productId: string, cut: string, delta: number) => {
    setCart((prev) => prev.map((i) => i.productId === productId && i.cut === cut ? { ...i, kg: Math.max(0.5, +(i.kg + delta).toFixed(1)) } : i));
  };
  const removeItem = (productId: string, cut: string) => setCart((prev) => prev.filter((i) => !(i.productId === productId && i.cut === cut)));

  const placeOrder = () => {
    setLoadingDemo(true);
    setTimeout(() => {
      setLoadingDemo(false);
      setOrderPlaced(true);
      router.visit('/order-confirmation');
    }, 900);
  };

  const isAdmin = screen.startsWith('admin-') || screen === 'admin-dashboard';

  return (
    <>
      <Head title={`FRESH FREEZE | ${screen.replace(/-/g, ' ')}`} />
      <div className="min-h-screen bg-[var(--color-background)] text-[var(--color-text-primary)]">
        {/* Top bar */}
        <div className="border-b border-[var(--color-border)] bg-white/90 backdrop-blur">
          <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <Link href="/" className="flex items-center gap-2">
              <div className="flex h-9 w-9 items-center justify-center rounded-[12px] bg-[linear-gradient(135deg,#0D5FC7_0%,#2687EF_100%)] text-white shadow-[var(--shadow-brand)]">
                <span className="text-sm font-bold">FF</span>
              </div>
              <div>
                <p className="font-[family-name:var(--font-heading)] text-base font-extrabold tracking-tight text-[var(--color-brand-900)]">FRESH FREEZE</p>
                <p className="-mt-0.5 text-[10px] tracking-wide text-[var(--color-text-muted)]">Premium frozen proteins • Ibadan</p>
              </div>
            </Link>
            <nav className="hidden items-center gap-1 md:flex">
              {navItems.map((item) => {
                const active = screen === item.screen || (item.screen === 'admin-dashboard' && isAdmin);
                return (
                  <Link key={item.href} href={item.href} className={`rounded-full px-3 py-2 text-sm font-medium transition ${active ? 'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]' : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] hover:text-[var(--color-text-primary)]'}`}>
                    {item.label}
                  </Link>
                );
              })}
            </nav>
            <div className="flex items-center gap-2">
              <Link href="/track-order" className="hidden rounded-full border border-[var(--color-border)] px-3 py-2 text-sm font-medium text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)] sm:inline-flex">Track order</Link>
              <Link href="/cart" className="relative inline-flex items-center gap-2 rounded-full bg-[var(--color-brand-600)] px-4 py-2 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)]">
                <span>Cart</span>
                <span className="flex h-5 min-w-5 items-center justify-center rounded-full bg-white/20 px-1 text-[11px]">{cart.length}</span>
              </Link>
            </div>
          </div>
          {/* mobile nav */}
          <div className="flex gap-1 overflow-x-auto border-t border-[var(--color-border-light)] px-4 py-2 md:hidden">
            {[...navItems, { label: 'Mobile', href: '/mobile', screen: 'mobile' as Screen }, { label: 'Track', href: '/track-order', screen: 'track-order' as Screen }].map((item) => {
              const active = screen === item.screen;
              return <Link key={item.href} href={item.href} className={`whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-medium ${active ? 'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]' : 'text-[var(--color-text-secondary)]'}`}>{item.label}</Link>;
            })}
          </div>
        </div>

        {notice && (
          <div className="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
            <div className="rounded-[var(--radius-md)] border border-[#bfe7d2] bg-[var(--color-success-bg)] px-4 py-3 text-sm text-[var(--color-success)] shadow-[var(--shadow-xs)]">
              {notice} <span className="ml-2 text-xs opacity-80">(Prototype state only)</span>
            </div>
          </div>
        )}

        {/* CONTENT */}
        {!isAdmin && screen !== 'mobile' && (
          <main>
            {screen === 'home' && (
              <>
                {/* Hero */}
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
                        <Link href="/shop" className="inline-flex items-center rounded-[12px] bg-[var(--color-brand-600)] px-6 py-3 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)]">Shop proteins</Link>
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
                          <p className="font-semibold text-[var(--color-text-primary)]">Beef Boneless</p>
                          <p className="text-sm font-bold text-[var(--color-text-price)]">{formatNaira(6500)}/kg</p>
                        </div>
                        <div className="absolute right-8 bottom-8 rounded-[16px] bg-[var(--color-brand-950)] px-4 py-3 text-white shadow-[var(--shadow-lg)]">
                          <p className="text-xs text-white/70">Delivery ETA</p>
                          <p className="font-semibold">Same day in Ibadan</p>
                        </div>
                      </div>
                    </div>
                  </div>
                </section>

                {/* Categories */}
                <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                  <div className="flex items-end justify-between gap-4">
                    <SectionTitle eyebrow="Shop by category" title="Quality proteins for every meal" text="Browse our core categories. Every item is handled with cold-chain care." />
                    <Link href="/shop" className="hidden text-sm font-semibold text-[var(--color-brand-600)] hover:text-[var(--color-brand-700)] sm:inline-flex">View all →</Link>
                  </div>
                  <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {categories.map((c) => (
                      <Link key={c.id} href={`/shop?category=${c.id}`} className="group rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)] transition hover:-translate-y-0.5 hover:shadow-[var(--shadow-md)]">
                        <div className="flex items-start justify-between">
                          <div className="flex h-12 w-12 items-center justify-center rounded-[14px] bg-[var(--color-brand-50)] text-2xl">{c.icon}</div>
                          <span className="rounded-full bg-[var(--color-surface-soft)] px-2.5 py-1 text-[11px] font-medium text-[var(--color-text-muted)]">{c.count} items</span>
                        </div>
                        <h3 className="mt-4 text-lg font-semibold text-[var(--color-text-primary)]">{c.name}</h3>
                        <p className="mt-1 text-sm text-[var(--color-text-secondary)]">{c.description}</p>
                        <p className="mt-4 text-sm font-medium text-[var(--color-brand-600)]">Browse {c.name.toLowerCase()} →</p>
                      </Link>
                    ))}
                  </div>
                </section>
                {/* Featured products */}
                <section className="bg-[var(--color-background-soft)] py-14">
                  <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex items-end justify-between gap-4">
                      <SectionTitle eyebrow="Popular picks" title="Customer favourites" text="Realistic mock products with Naira pricing and Ibadan-ready delivery." />
                      <Link href="/shop" className="hidden text-sm font-semibold text-[var(--color-brand-600)] sm:inline-flex">Shop all →</Link>
                    </div>
                    <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                      {products.slice(0, 4).map((p) => (
                        <div key={p.id} className="group overflow-hidden rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)] transition hover:shadow-[var(--shadow-md)]">
                          <Link href={`/products/${p.id}`} className="block">
                            <div className="relative">
                              <img src={p.image} alt={p.name} className="h-48 w-full object-cover transition duration-300 group-hover:scale-[1.02]" />
                              <div className="absolute top-3 left-3 flex gap-2">
                                {p.frozen && <Badge tone="ice">❄ Frozen</Badge>}
                                {!p.inStock && <Badge tone="danger">Out of stock</Badge>}
                              </div>
                            </div>
                          </Link>
                          <div className="p-4">
                            <div className="flex items-start justify-between gap-3">
                              <div>
                                <p className="text-xs text-[var(--color-text-muted)] capitalize">{p.category}</p>
                                <Link href={`/products/${p.id}`} className="mt-1 block font-semibold text-[var(--color-text-primary)] hover:text-[var(--color-brand-700)]">{p.name}</Link>
                              </div>
                              <p className="text-xs text-[var(--color-text-muted)]">★ {p.rating}</p>
                            </div>
                            <div className="mt-3 flex items-baseline gap-2">
                              <span className="text-lg font-bold text-[var(--color-text-price)]">{formatNaira(p.pricePerKg)}</span>
                              <span className="text-xs text-[var(--color-text-muted)]">/{p.unitLabel}</span>
                              {p.originalPrice && <span className="text-xs text-[var(--color-price-original)] line-through">{formatNaira(p.originalPrice)}</span>}
                            </div>
                            <div className="mt-4 flex gap-2">
                              <button onClick={() => addToCart(p, 1)} disabled={!p.inStock} className="inline-flex flex-1 items-center justify-center rounded-[10px] bg-[var(--color-brand-600)] px-3 py-2.5 text-sm font-semibold text-white hover:bg-[var(--color-brand-700)] disabled:cursor-not-allowed disabled:bg-[var(--color-neutral-bg)] disabled:text-[var(--color-text-disabled)]">
                                {p.inStock ? 'Add to cart' : 'Unavailable'}
                              </button>
                              <Link href={`/products/${p.id}`} className="inline-flex items-center justify-center rounded-[10px] border border-[var(--color-border)] px-3 py-2.5 text-sm font-medium text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">View</Link>
                            </div>
                          </div>
                        </div>
                      ))}
                    </div>
                  </div>
                </section>

                {/* How it works */}
                <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                  <SectionTitle eyebrow="How it works" title="From freezer to your doorstep" text="A simple, trustworthy flow built for busy homes and food businesses in Ibadan." center />
                  <div className="mt-10 grid gap-5 md:grid-cols-3">
                    {[
                      { step: '01', title: 'Choose your protein', text: 'Browse categories, pick your cut, and select the exact quantity you need in kilograms.', icon: '🛒' },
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

                {/* Trust / CTA */}
                <section className="mx-auto max-w-7xl px-4 pb-6 sm:px-6 lg:px-8">
                  <div className="grid gap-6 overflow-hidden rounded-[28px] bg-[linear-gradient(135deg,#0B264B_0%,#104DA0_100%)] p-8 text-white shadow-[var(--shadow-xl)] lg:grid-cols-2 lg:items-center lg:p-10">
                    <div>
                      <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-brand-200)] uppercase">Built for trust</p>
                      <h2 className="mt-3 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight sm:text-4xl">Quality you can see. Quantity you can trust.</h2>
                      <p className="mt-4 max-w-xl text-sm leading-7 text-white/80 sm:text-base">FRESH FREEZE serves Ibadan households and food businesses with transparent pricing, hygienic handling, and dependable delivery. No guesswork — just the exact protein you ordered.</p>
                      <div className="mt-6 flex flex-wrap gap-3">
                        <Link href="/shop" className="rounded-[12px] bg-white px-5 py-3 text-sm font-semibold text-[var(--color-brand-800)] hover:bg-[var(--color-brand-50)]">Start shopping</Link>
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

                {/* Testimonials */}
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

                {/* About preview + final CTA */}
                <section className="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
                  <div className="grid gap-8 rounded-[28px] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)] lg:grid-cols-2 lg:items-center lg:p-8">
                    <img src="https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=1200&q=80" alt="Fresh protein cuts prepared hygienically" className="h-72 w-full rounded-[20px] object-cover lg:h-full" />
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
              </>
            )}
            {screen === 'shop' && (
              <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div className="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                  <SectionTitle eyebrow="Shop" title="Frozen proteins, ready when you are" text="Browse mock products. Filters and search use local state only." />
                  <div className="flex w-full max-w-xl gap-2">
                    <div className="relative flex-1">
                      <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-[var(--color-text-muted)]">⌕</span>
                      <input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search beef, chicken, fish..." className="w-full rounded-[12px] border border-[var(--color-border)] bg-white py-3 pr-4 pl-9 text-sm text-[var(--color-text-primary)] outline-none placeholder:text-[var(--color-text-muted)] focus:border-[var(--color-border-focus)] focus:ring-2 focus:ring-[var(--color-brand-100)]" />
                    </div>
                    <select value={activeCategory} onChange={(e) => setActiveCategory(e.target.value)} className="rounded-[12px] border border-[var(--color-border)] bg-white px-3 py-3 text-sm text-[var(--color-text-secondary)] outline-none focus:border-[var(--color-border-focus)]">
                      <option value="all">All categories</option>
                      {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                    </select>
                  </div>
                </div>
                <div className="mt-6 flex flex-wrap gap-2">
                  {[{ id: 'all', name: 'All' }, ...categories.map((c) => ({ id: c.id, name: c.name }))].map((c) => (
                    <button key={c.id} onClick={() => setActiveCategory(c.id)} className={`rounded-full px-4 py-2 text-sm font-medium ${activeCategory === c.id ? 'bg-[var(--color-brand-600)] text-white' : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]'}`}>
                      {c.name}
                    </button>
                  ))}
                </div>

                <div className="mt-8">
                  {filteredProducts.length === 0 ? (
                    <div className="rounded-[var(--radius-xl)] border border-dashed border-[var(--color-border-strong)] bg-white p-10 text-center">
                      <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[var(--color-surface-soft)] text-2xl">🔎</div>
                      <h3 className="mt-4 font-semibold text-[var(--color-text-primary)]">No products found</h3>
                      <p className="mt-2 text-sm text-[var(--color-text-secondary)]">Try a different search or category. This is mock catalogue data.</p>
                      <button onClick={() => { setSearch(''); setActiveCategory('all'); }} className="mt-5 rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2.5 text-sm font-semibold text-white">Clear filters</button>
                    </div>
                  ) : (
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                      {filteredProducts.map((p) => (
                        <div key={p.id} className="overflow-hidden rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)]">
                          <Link href={`/products/${p.id}`} className="block relative">
                            <img src={p.image} alt={p.name} className="h-48 w-full object-cover" />
                            <div className="absolute top-3 left-3 flex gap-2">
                              {p.frozen ? <Badge tone="ice">❄ Frozen</Badge> : <Badge tone="success">Fresh-handled</Badge>}
                              {!p.inStock && <Badge tone="danger">Out of stock</Badge>}
                            </div>
                          </Link>
                          <div className="p-4">
                            <p className="text-xs text-[var(--color-text-muted)] capitalize">{p.category} • ★ {p.rating} ({p.reviews})</p>
                            <Link href={`/products/${p.id}`} className="mt-1 block font-semibold text-[var(--color-text-primary)] hover:text-[var(--color-brand-700)]">{p.name}</Link>
                            <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)] line-clamp-2">{p.description}</p>
                            <div className="mt-3 flex items-baseline gap-2">
                              <span className="text-lg font-bold text-[var(--color-text-price)]">{formatNaira(p.pricePerKg)}</span>
                              <span className="text-xs text-[var(--color-text-muted)]">/{p.unitLabel}</span>
                            </div>
                            <button onClick={() => addToCart(p, 1)} disabled={!p.inStock} className="mt-4 w-full rounded-[10px] bg-[var(--color-brand-600)] px-3 py-2.5 text-sm font-semibold text-white hover:bg-[var(--color-brand-700)] disabled:bg-[var(--color-neutral-bg)] disabled:text-[var(--color-text-disabled)]">
                              {p.inStock ? 'Add to cart' : 'Unavailable'}
                            </button>
                          </div>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              </section>
            )}

            {screen === 'product' && (
              <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div className="mb-5 flex items-center gap-2 text-sm text-[var(--color-text-muted)]">
                  <Link href="/" className="hover:text-[var(--color-brand-700)]">Home</Link><span>/</span><Link href="/shop" className="hover:text-[var(--color-brand-700)]">Shop</Link><span>/</span><span className="text-[var(--color-text-secondary)]">{selectedProduct.name}</span>
                </div>
                <div className="grid gap-8 lg:grid-cols-2">
                  <div>
                    <div className="overflow-hidden rounded-[24px] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)]">
                      <img src={selectedProduct.image} alt={selectedProduct.name} className="h-[340px] w-full object-cover sm:h-[460px]" />
                    </div>
                    <div className="mt-4 grid grid-cols-3 gap-3">
                      {[0,1,2].map((i) => (
                        <div key={i} className={`overflow-hidden rounded-[14px] border ${i===0 ? 'border-[var(--color-brand-400)] ring-2 ring-[var(--color-brand-100)]' : 'border-[var(--color-border)] opacity-70'}`}>
                          <img src={selectedProduct.image} alt="" className="h-20 w-full object-cover" />
                        </div>
                      ))}
                    </div>
                  </div>
                  <div>
                    <div className="flex flex-wrap gap-2">
                      <Badge tone="ice">{selectedProduct.frozen ? '❄ Frozen' : 'Fresh-handled'}</Badge>
                      {selectedProduct.freshnessNote && <Badge tone="success">{selectedProduct.freshnessNote}</Badge>}
                      {selectedProduct.inStock ? <Badge tone="success">In stock</Badge> : <Badge tone="danger">Out of stock</Badge>}
                    </div>
                    <h1 className="mt-4 font-[family-name:var(--font-heading)] text-3xl font-bold text-[var(--color-text-primary)] sm:text-4xl">{selectedProduct.name}</h1>
                    <p className="mt-2 text-sm text-[var(--color-text-muted)] capitalize">{selectedProduct.category} • ★ {selectedProduct.rating} ({selectedProduct.reviews} reviews)</p>
                    <div className="mt-4 flex items-baseline gap-2">
                      <span className="text-3xl font-bold text-[var(--color-text-price)]">{formatNaira(selectedProduct.pricePerKg)}</span>
                      <span className="text-sm text-[var(--color-text-muted)]">/ kg</span>
                      {selectedProduct.originalPrice && <span className="text-sm text-[var(--color-price-original)] line-through">{formatNaira(selectedProduct.originalPrice)}</span>}
                    </div>
                    <p className="mt-5 text-sm leading-7 text-[var(--color-text-secondary)] sm:text-base">{selectedProduct.description}</p>

                    <div className="mt-6 space-y-5 rounded-[20px] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                      <div>
                        <p className="text-sm font-semibold text-[var(--color-text-primary)]">Select cut / option</p>
                        <div className="mt-3 flex flex-wrap gap-2">
                          {selectedProduct.cuts.map((cut) => (
                            <button key={cut} onClick={() => setSelectedCut(cut)} className={`rounded-full px-4 py-2 text-sm font-medium ${selectedCut === cut ? 'bg-[var(--color-brand-600)] text-white' : 'border border-[var(--color-border)] bg-[var(--color-surface-soft)] text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)]'}`}>{cut}</button>
                          ))}
                        </div>
                      </div>
                      <div>
                        <p className="text-sm font-semibold text-[var(--color-text-primary)]">Quantity (kg)</p>
                        <div className="mt-3 flex items-center gap-3">
                          <button onClick={() => setQtyKg((q) => Math.max(0.5, +(q - 0.5).toFixed(1)))} className="flex h-10 w-10 items-center justify-center rounded-[10px] border border-[var(--color-border)] bg-white text-lg text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)]">−</button>
                          <span className="min-w-12 text-center text-base font-semibold">{qtyKg} kg</span>
                          <button onClick={() => setQtyKg((q) => +(q + 0.5).toFixed(1))} className="flex h-10 w-10 items-center justify-center rounded-[10px] border border-[var(--color-border)] bg-white text-lg text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)]">+</button>
                          <span className="ml-auto text-sm text-[var(--color-text-muted)]">Subtotal: <span className="font-semibold text-[var(--color-text-price)]">{formatNaira(selectedProduct.pricePerKg * qtyKg)}</span></span>
                        </div>
                      </div>
                      <div className="flex flex-col gap-3 sm:flex-row">
                        <button onClick={() => addToCart(selectedProduct, qtyKg, selectedCut)} disabled={!selectedProduct.inStock} className="inline-flex flex-1 items-center justify-center rounded-[12px] bg-[var(--color-brand-600)] px-5 py-3 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)] disabled:bg-[var(--color-neutral-bg)] disabled:text-[var(--color-text-disabled)] disabled:shadow-none">
                          {selectedProduct.inStock ? 'Add to cart' : 'Unavailable right now'}
                        </button>
                        <Link href="/cart" className="inline-flex items-center justify-center rounded-[12px] border border-[var(--color-border-strong)] bg-white px-5 py-3 text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)]">Go to cart</Link>
                      </div>
                      <p className="text-xs text-[var(--color-text-muted)]">* Prototype only. No real payment or order is created.</p>
                    </div>
                  </div>
                </div>
              </section>
            )}
            {screen === 'cart' && (
              <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <SectionTitle eyebrow="Cart" title="Your cart" text="Review items, adjust quantities, and proceed to a mock checkout." />
                <div className="mt-8 grid gap-6 lg:grid-cols-[1fr_360px]">
                  <div className="space-y-4">
                    {cart.length === 0 ? (
                      <div className="rounded-[var(--radius-xl)] border border-dashed border-[var(--color-border-strong)] bg-white p-10 text-center">
                        <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[var(--color-surface-soft)] text-2xl">🧺</div>
                        <h3 className="mt-4 font-semibold">Your cart is empty</h3>
                        <p className="mt-2 text-sm text-[var(--color-text-secondary)]">Add some premium proteins to get started.</p>
                        <Link href="/shop" className="mt-5 inline-flex rounded-[10px] bg-[var(--color-brand-600)] px-5 py-2.5 text-sm font-semibold text-white">Browse products</Link>
                      </div>
                    ) : cart.map((item) => (
                      <div key={`${item.productId}-${item.cut}`} className="flex flex-col gap-4 rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-4 shadow-[var(--shadow-sm)] sm:flex-row sm:items-center">
                        <img src={item.image} alt={item.name} className="h-28 w-full rounded-[14px] object-cover sm:w-28" />
                        <div className="flex-1">
                          <div className="flex items-start justify-between gap-3">
                            <div>
                              <p className="font-semibold text-[var(--color-text-primary)]">{item.name}</p>
                              <p className="mt-1 text-sm text-[var(--color-text-muted)]">Cut: {item.cut} • {formatNaira(item.pricePerKg)}/kg</p>
                            </div>
                            <button onClick={() => removeItem(item.productId, item.cut)} className="text-sm text-[var(--color-danger)] hover:underline">Remove</button>
                          </div>
                          <div className="mt-4 flex items-center justify-between gap-4">
                            <div className="flex items-center gap-2">
                              <button onClick={() => updateKg(item.productId, item.cut, -0.5)} className="flex h-9 w-9 items-center justify-center rounded-[10px] border border-[var(--color-border)] text-[var(--color-text-secondary)]">−</button>
                              <span className="min-w-12 text-center text-sm font-semibold">{item.kg} kg</span>
                              <button onClick={() => updateKg(item.productId, item.cut, 0.5)} className="flex h-9 w-9 items-center justify-center rounded-[10px] border border-[var(--color-border)] text-[var(--color-text-secondary)]">+</button>
                            </div>
                            <p className="font-semibold text-[var(--color-text-price)]">{formatNaira(item.pricePerKg * item.kg)}</p>
                          </div>
                        </div>
                      </div>
                    ))}
                  </div>
                  <div className="h-fit rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                    <h3 className="font-semibold text-[var(--color-text-primary)]">Order summary</h3>
                    <div className="mt-4 space-y-3 text-sm">
                      <div className="flex justify-between text-[var(--color-text-secondary)]"><span>Subtotal</span><span>{formatNaira(subtotal)}</span></div>
                      <div className="flex justify-between text-[var(--color-text-secondary)]"><span>Delivery (estimate)</span><span>{formatNaira(deliveryFee)}</span></div>
                      <div className="border-t border-[var(--color-border)] pt-3 flex justify-between font-semibold text-[var(--color-text-primary)]"><span>Total</span><span className="text-[var(--color-text-price)]">{formatNaira(total)}</span></div>
                    </div>
                    <p className="mt-3 text-xs text-[var(--color-text-muted)]">Delivery fee varies by Ibadan zone. Calculated at checkout (mock).</p>
                    <button onClick={() => router.visit('/checkout')} disabled={cart.length === 0} className="mt-5 w-full rounded-[12px] bg-[var(--color-brand-600)] px-5 py-3 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)] disabled:bg-[var(--color-neutral-bg)] disabled:text-[var(--color-text-disabled)] disabled:shadow-none">Proceed to checkout</button>
                    <Link href="/shop" className="mt-3 block text-center text-sm font-medium text-[var(--color-brand-600)] hover:text-[var(--color-brand-700)]">Continue shopping</Link>
                  </div>
                </div>
              </section>
            )}

            {screen === 'checkout' && (
              <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <SectionTitle eyebrow="Checkout" title="Secure checkout (mock)" text="A realistic checkout flow for the prototype. No real payment is processed." />
                <div className="mt-8 grid gap-6 lg:grid-cols-[1fr_360px]">
                  <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)]">
                    <div className="flex flex-wrap gap-2">
                      {['Delivery', 'Schedule', 'Payment', 'Review'].map((s, i) => (
                        <button key={s} onClick={() => setCheckoutStep(i)} className={`rounded-full px-4 py-2 text-sm font-medium ${checkoutStep === i ? 'bg-[var(--color-brand-600)] text-white' : i < checkoutStep ? 'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]' : 'bg-[var(--color-surface-soft)] text-[var(--color-text-muted)]'}`}>
                          {i + 1}. {s}
                        </button>
                      ))}
                    </div>

                    {checkoutStep === 0 && (
                      <div className="mt-6 space-y-4">
                        <h3 className="font-semibold">Delivery details</h3>
                        <div className="grid gap-4 sm:grid-cols-2">
                          <label className="block text-sm"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Full name</span><input defaultValue="Amina Ogunleye" className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5 outline-none focus:border-[var(--color-border-focus)]" /></label>
                          <label className="block text-sm"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Phone number</span><input defaultValue="+234 801 234 5678" className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5 outline-none focus:border-[var(--color-border-focus)]" /></label>
                        </div>
                        <label className="block text-sm"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Delivery address</span><input defaultValue="12, Awolowo Avenue, Bodija" className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5 outline-none focus:border-[var(--color-border-focus)]" /></label>
                        <label className="block text-sm"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Delivery zone (Ibadan)</span>
                          <select value={deliveryZone} onChange={(e) => setDeliveryZone(e.target.value)} className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5 outline-none focus:border-[var(--color-border-focus)]">
                            {deliveryZones.map((z) => <option key={z} value={z}>{z}</option>)}
                          </select>
                        </label>
                      </div>
                    )}

                    {checkoutStep === 1 && (
                      <div className="mt-6 space-y-4">
                        <h3 className="font-semibold">Delivery window</h3>
                        <div className="grid gap-3 sm:grid-cols-2">
                          {['Same-day (2-4 hrs)', 'Next-day morning (9am-12pm)', 'Next-day afternoon (12pm-4pm)', 'Scheduled (pick a day)'].map((w) => (
                            <label key={w} className={`flex cursor-pointer items-center gap-3 rounded-[14px] border p-4 ${deliveryWindow === w ? 'border-[var(--color-brand-400)] bg-[var(--color-brand-50)]' : 'border-[var(--color-border)] bg-white'}`}>
                              <input type="radio" name="window" checked={deliveryWindow === w} onChange={() => setDeliveryWindow(w)} className="accent-[var(--color-brand-600)]" />
                              <span className="text-sm text-[var(--color-text-primary)]">{w}</span>
                            </label>
                          ))}
                        </div>
                        <p className="text-xs text-[var(--color-text-muted)]">Delivery windows are illustrative for the prototype.</p>
                      </div>
                    )}

                    {checkoutStep === 2 && (
                      <div className="mt-6 space-y-4">
                        <h3 className="font-semibold">Payment method (mock)</h3>
                        <div className="space-y-3">
                          {['Card (Paystack - mock)', 'Bank transfer (mock)', 'Pay on delivery (selected zones)'].map((m) => (
                            <label key={m} className={`flex cursor-pointer items-center gap-3 rounded-[14px] border p-4 ${paymentMethod === m ? 'border-[var(--color-brand-400)] bg-[var(--color-brand-50)]' : 'border-[var(--color-border)] bg-white'}`}>
                              <input type="radio" name="pay" checked={paymentMethod === m} onChange={() => setPaymentMethod(m)} className="accent-[var(--color-brand-600)]" />
                              <div>
                                <p className="text-sm font-medium text-[var(--color-text-primary)]">{m}</p>
                                <p className="text-xs text-[var(--color-text-muted)]">No real charge. This is a prototype interaction.</p>
                              </div>
                            </label>
                          ))}
                        </div>
                        <div className="rounded-[14px] bg-[var(--color-surface-soft)] p-4 text-sm text-[var(--color-text-secondary)]">
                          <span className="font-medium text-[var(--color-text-primary)]">Safe demo:</span> no payment SDK, no API call, no card details collected.
                        </div>
                      </div>
                    )}

                    {checkoutStep === 3 && (
                      <div className="mt-6 space-y-4">
                        <h3 className="font-semibold">Review your order</h3>
                        <div className="rounded-[14px] border border-[var(--color-border)] bg-[var(--color-surface-soft)] p-4 text-sm">
                          <p><span className="text-[var(--color-text-muted)]">Deliver to:</span> <span className="font-medium">Amina Ogunleye, 12 Awolowo Avenue, {deliveryZone}</span></p>
                          <p className="mt-2"><span className="text-[var(--color-text-muted)]">Window:</span> <span className="font-medium">{deliveryWindow}</span></p>
                          <p className="mt-2"><span className="text-[var(--color-text-muted)]">Payment:</span> <span className="font-medium">{paymentMethod}</span></p>
                        </div>
                        <div className="space-y-2">
                          {cart.map((i) => (
                            <div key={`${i.productId}-${i.cut}`} className="flex justify-between text-sm">
                              <span className="text-[var(--color-text-secondary)]">{i.name} ({i.kg}kg)</span>
                              <span className="font-medium">{formatNaira(i.pricePerKg * i.kg)}</span>
                            </div>
                          ))}
                        </div>
                      </div>
                    )}

                    <div className="mt-8 flex items-center justify-between gap-3">
                      <button onClick={() => setCheckoutStep((s) => Math.max(0, s - 1))} className="rounded-[10px] border border-[var(--color-border)] px-4 py-2.5 text-sm font-medium text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)]" disabled={checkoutStep === 0}>Back</button>
                      {checkoutStep < 3 ? (
                        <button onClick={() => setCheckoutStep((s) => Math.min(3, s + 1))} className="rounded-[10px] bg-[var(--color-brand-600)] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[var(--color-brand-700)]">Continue</button>
                      ) : (
                        <button onClick={placeOrder} className="rounded-[10px] bg-[var(--color-brand-600)] px-5 py-2.5 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)]">
                          {loadingDemo ? 'Placing mock order...' : 'Place mock order'}
                        </button>
                      )}
                    </div>
                  </div>

                  <div className="h-fit rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                    <h3 className="font-semibold">Summary</h3>
                    <div className="mt-4 space-y-3 text-sm">
                      <div className="flex justify-between text-[var(--color-text-secondary)]"><span>Subtotal</span><span>{formatNaira(subtotal)}</span></div>
                      <div className="flex justify-between text-[var(--color-text-secondary)]"><span>Delivery ({deliveryZone})</span><span>{formatNaira(deliveryFee)}</span></div>
                      <div className="border-t border-[var(--color-border)] pt-3 flex justify-between font-semibold"><span>Total</span><span className="text-[var(--color-text-price)]">{formatNaira(total)}</span></div>
                    </div>
                    <div className="mt-5 rounded-[12px] bg-[var(--color-ice-50)] p-3 text-xs text-[var(--color-ice-700)]">❄ Cold-chain note: frozen items are packed to maintain temperature during Ibadan delivery.</div>
                  </div>
                </div>
              </section>
            )}
            {screen === 'confirmation' && (
              <section className="mx-auto max-w-3xl px-4 py-14 sm:px-6 lg:px-8">
                <div className="rounded-[28px] border border-[var(--color-border)] bg-white p-8 text-center shadow-[var(--shadow-md)]">
                  <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[var(--color-success-bg)] text-3xl text-[var(--color-success)]">✓</div>
                  <p className="mt-5 text-xs font-semibold tracking-[0.18em] text-[var(--color-success)] uppercase">Mock order placed</p>
                  <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold text-[var(--color-text-primary)]">Thank you for your order!</h1>
                  <p className="mx-auto mt-3 max-w-md text-sm leading-7 text-[var(--color-text-secondary)]">This confirms the prototype checkout flow. No real order, payment, or delivery was created.</p>
                  <div className="mx-auto mt-6 max-w-md rounded-[16px] bg-[var(--color-surface-soft)] p-5 text-left text-sm">
                    <div className="flex justify-between"><span className="text-[var(--color-text-muted)]">Order ID</span><span className="font-semibold">FF-2044 (mock)</span></div>
                    <div className="mt-2 flex justify-between"><span className="text-[var(--color-text-muted)]">Status</span><span className="font-medium text-[var(--color-processing)]">Payment confirmed (mock)</span></div>
                    <div className="mt-2 flex justify-between"><span className="text-[var(--color-text-muted)]">Delivery zone</span><span className="font-medium">{deliveryZone}, Ibadan</span></div>
                    <div className="mt-2 flex justify-between"><span className="text-[var(--color-text-muted)]">Total</span><span className="font-semibold text-[var(--color-text-price)]">{formatNaira(confirmationTotal)}</span></div>
                  </div>
                  <div className="mt-7 flex flex-wrap justify-center gap-3">
                    <Link href="/track-order" className="rounded-[12px] bg-[var(--color-brand-600)] px-5 py-3 text-sm font-semibold text-white hover:bg-[var(--color-brand-700)]">Track this order</Link>
                    <Link href="/shop" className="rounded-[12px] border border-[var(--color-border-strong)] px-5 py-3 text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)]">Continue shopping</Link>
                  </div>
                </div>
              </section>
            )}

            {screen === 'account' && (
              <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <SectionTitle eyebrow="Account" title="My profile" text="Mock customer account area for the prototype." />
                <div className="mt-8 grid gap-6 lg:grid-cols-[280px_1fr]">
                  <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                    <div className="flex items-center gap-3">
                      <div className="flex h-12 w-12 items-center justify-center rounded-full bg-[var(--color-brand-100)] text-lg font-bold text-[var(--color-brand-700)]">AO</div>
                      <div><p className="font-semibold">Amina Ogunleye</p><p className="text-xs text-[var(--color-text-muted)]">Ibadan, Nigeria</p></div>
                    </div>
                    <div className="mt-5 space-y-1 text-sm">
                      <Link href="/account" className="block rounded-[10px] bg-[var(--color-brand-50)] px-3 py-2 font-medium text-[var(--color-brand-700)]">Profile</Link>
                      <Link href="/orders" className="block rounded-[10px] px-3 py-2 text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]">Order history</Link>
                      <Link href="/track-order" className="block rounded-[10px] px-3 py-2 text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]">Track order</Link>
                    </div>
                  </div>
                  <div className="space-y-6">
                    <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)]">
                      <h3 className="font-semibold">Personal details</h3>
                      <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <label className="block text-sm"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Full name</span><input defaultValue="Amina Ogunleye" className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5" /></label>
                        <label className="block text-sm"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Phone</span><input defaultValue="+234 801 234 5678" className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5" /></label>
                        <label className="block text-sm sm:col-span-2"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Email</span><input defaultValue="amina@example.com" className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5" /></label>
                      </div>
                      <button onClick={() => { setNotice('Profile saved (mock).'); setTimeout(()=>setNotice(null),2000); }} className="mt-5 rounded-[10px] bg-[var(--color-brand-600)] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[var(--color-brand-700)]">Save changes</button>
                    </div>
                    <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)]">
                      <div className="flex items-center justify-between"><h3 className="font-semibold">Saved address</h3><Badge tone="info">Default</Badge></div>
                      <p className="mt-3 text-sm text-[var(--color-text-secondary)]">12, Awolowo Avenue, Bodija, Ibadan, Oyo State</p>
                      <p className="mt-1 text-sm text-[var(--color-text-muted)]">Delivery zone: Bodija</p>
                    </div>
                  </div>
                </div>
              </section>
            )}

            {screen === 'orders' && (
              <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <SectionTitle eyebrow="Account" title="Order history" text="Mock past orders with statuses and totals." />
                <div className="mt-8 space-y-4">
                  {sampleOrders.map((o) => (
                    <div key={o.id} className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                          <div className="flex flex-wrap items-center gap-2">
                            <p className="font-semibold text-[var(--color-text-primary)]">{o.id}</p>
                            <Badge tone={o.status === 'Delivered' ? 'success' : o.status === 'Out for delivery' ? 'info' : 'warning'}>{o.status}</Badge>
                          </div>
                          <p className="mt-1 text-sm text-[var(--color-text-secondary)]">{o.items.join(', ')}</p>
                          <p className="mt-1 text-xs text-[var(--color-text-muted)]">{o.date} • {o.zone}, Ibadan</p>
                        </div>
                        <div className="flex items-center gap-4">
                          <p className="text-lg font-bold text-[var(--color-text-price)]">{formatNaira(o.total)}</p>
                          <Link href="/track-order" className="rounded-[10px] border border-[var(--color-border)] px-4 py-2 text-sm font-medium text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Track</Link>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              </section>
            )}

            {screen === 'track-order' && (
              <section className="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
                <SectionTitle eyebrow="Tracking" title="Track your order" text="Follow a mock order from confirmation to delivery." />
                <div className="mt-8 grid gap-6 lg:grid-cols-[1fr_320px]">
                  <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)]">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                      <div>
                        <p className="text-sm text-[var(--color-text-muted)]">Order</p>
                        <p className="text-xl font-bold text-[var(--color-text-primary)]">FF-2041</p>
                      </div>
                      <Badge tone="info">Out for delivery</Badge>
                    </div>
                    <div className="mt-8 space-y-6">
                      {(['Placed','Confirmed','Processing','Packed','Out for delivery','Delivered'] as OrderStatus[]).map((step, idx) => {
                        const currentIndex = 4;
                        const done = idx <= currentIndex;
                        const current = idx === currentIndex;
                        return (
                          <div key={step} className="flex gap-4">
                            <div className="flex flex-col items-center">
                              <div className={`flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold ${done ? 'bg-[var(--color-brand-600)] text-white' : 'bg-[var(--color-surface-soft)] text-[var(--color-text-muted)] border border-[var(--color-border)]'}`}>{done ? '✓' : idx + 1}</div>
                              {idx < 5 && <div className={`mt-1 h-8 w-px ${idx < currentIndex ? 'bg-[var(--color-brand-400)]' : 'bg-[var(--color-border)]'}`} />}
                            </div>
                            <div className="pb-2">
                              <p className={`text-sm font-semibold ${current ? 'text-[var(--color-brand-700)]' : done ? 'text-[var(--color-text-primary)]' : 'text-[var(--color-text-muted)]'}`}>{step}</p>
                              <p className="text-xs text-[var(--color-text-muted)]">{current ? 'Your rider is on the way within Ibadan.' : done ? 'Completed (mock timestamp)' : 'Pending'}</p>
                            </div>
                          </div>
                        );
                      })}
                    </div>
                  </div>
                  <div className="space-y-4">
                    <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                      <h3 className="font-semibold">Delivery details</h3>
                      <p className="mt-3 text-sm text-[var(--color-text-secondary)]">Amina Ogunleye</p>
                      <p className="text-sm text-[var(--color-text-secondary)]">12, Awolowo Avenue, Bodija</p>
                      <p className="mt-2 text-sm text-[var(--color-text-muted)]">Window: Same-day (2-4 hrs)</p>
                    </div>
                    <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                      <h3 className="font-semibold">Items</h3>
                      <ul className="mt-3 space-y-2 text-sm text-[var(--color-text-secondary)]">
                        <li className="flex justify-between"><span>Beef Boneless (2kg)</span><span>{formatNaira(13000)}</span></li>
                        <li className="flex justify-between"><span>Chicken Wings (1kg)</span><span>{formatNaira(5200)}</span></li>
                      </ul>
                      <div className="mt-3 border-t border-[var(--color-border)] pt-3 flex justify-between text-sm font-semibold"><span>Total</span><span className="text-[var(--color-text-price)]">{formatNaira(18300)}</span></div>
                    </div>
                  </div>
                </div>
              </section>
            )}
            {(screen === 'about' || screen === 'contact' || screen === 'privacy' || screen === 'terms') && (
              <section className="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8">
                {screen === 'about' && (
                  <div className="space-y-8">
                    <SectionTitle eyebrow="About" title="Freshness, handled with care" text="FRESH FREEZE is an Ibadan-based frozen protein brand focused on quality, hygiene, and exact quantity." />
                    <div className="overflow-hidden rounded-[24px] border border-[var(--color-border)] bg-white shadow-[var(--shadow-sm)]">
                      <img src="https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=1400&q=80" alt="Premium protein cuts" className="h-72 w-full object-cover" />
                      <div className="grid gap-8 p-6 sm:p-8 lg:grid-cols-2">
                        <div>
                          <h3 className="text-xl font-semibold">Our story</h3>
                          <p className="mt-3 text-sm leading-7 text-[var(--color-text-secondary)]">We started FRESH FREEZE to solve a simple problem: buying frozen proteins shouldn't feel uncertain. Customers deserve clean cuts, honest weights, and reliable delivery. From Bodija to Akobo and beyond, we serve households and food businesses with proteins they can trust.</p>
                          <p className="mt-3 text-sm leading-7 text-[var(--color-text-secondary)]">Our team handles sourcing, hygienic processing, cold storage, and careful delivery so you can focus on cooking and serving great meals.</p>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                          {[
                            { title: 'Quality first', text: 'Carefully selected proteins handled under cold-chain conditions.' },
                            { title: 'Exact quantity', text: 'You get the kilograms you paid for — no surprises.' },
                            { title: 'Ibadan focused', text: 'Built around local delivery zones and real customer needs.' },
                            { title: 'Customer trust', text: 'Transparent pricing, clear order updates, and friendly support.' },
                          ].map((v) => (
                            <div key={v.title} className="rounded-[16px] bg-[var(--color-surface-soft)] p-4">
                              <p className="font-semibold text-[var(--color-text-primary)]">{v.title}</p>
                              <p className="mt-1 text-sm leading-6 text-[var(--color-text-secondary)]">{v.text}</p>
                            </div>
                          ))}
                        </div>
                      </div>
                    </div>
                  </div>
                )}

                {screen === 'contact' && (
                  <div className="grid gap-8 lg:grid-cols-[1fr_360px]">
                    <div>
                      <SectionTitle eyebrow="Contact" title="We'd love to hear from you" text="Questions about orders, bulk purchases, or delivery in Ibadan? Send us a message (mock form)." />
                      <form onSubmit={(e) => { e.preventDefault(); setNotice('Message sent (mock). We will respond shortly.'); setTimeout(()=>setNotice(null),2500); }} className="mt-8 space-y-4 rounded-[24px] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)]">
                        <div className="grid gap-4 sm:grid-cols-2">
                          <label className="block text-sm"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Name</span><input required className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5 outline-none focus:border-[var(--color-border-focus)]" placeholder="Your name" /></label>
                          <label className="block text-sm"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Phone</span><input required className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5 outline-none focus:border-[var(--color-border-focus)]" placeholder="+234..." /></label>
                        </div>
                        <label className="block text-sm"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Email (optional)</span><input type="email" className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5 outline-none focus:border-[var(--color-border-focus)]" placeholder="you@example.com" /></label>
                        <label className="block text-sm"><span className="mb-1.5 block text-[var(--color-text-secondary)]">Message</span><textarea required rows={5} className="w-full rounded-[10px] border border-[var(--color-border)] px-3 py-2.5 outline-none focus:border-[var(--color-border-focus)]" placeholder="How can we help?" /></label>
                        <button type="submit" className="rounded-[12px] bg-[var(--color-brand-600)] px-6 py-3 text-sm font-semibold text-white hover:bg-[var(--color-brand-700)]">Send message</button>
                      </form>
                    </div>
                    <div className="space-y-4">
                      <div className="rounded-[20px] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                        <h3 className="font-semibold">Contact details</h3>
                        <div className="mt-4 space-y-3 text-sm text-[var(--color-text-secondary)]">
                          <p><span className="text-[var(--color-text-muted)]">Phone:</span> +234 800 FRESH 00</p>
                          <p><span className="text-[var(--color-text-muted)]">WhatsApp:</span> +234 800 000 0000</p>
                          <p><span className="text-[var(--color-text-muted)]">Email:</span> hello@freshfreeze.ng</p>
                          <p><span className="text-[var(--color-text-muted)]">Location:</span> Ibadan, Oyo State, Nigeria</p>
                        </div>
                      </div>
                      <div className="rounded-[20px] bg-[var(--color-surface-blue)] p-5">
                        <h3 className="font-semibold text-[var(--color-text-primary)]">Delivery areas</h3>
                        <p className="mt-2 text-sm text-[var(--color-text-secondary)]">We currently deliver across major Ibadan zones including Bodija, Akobo, Ring Road, Mokola, Dugbe, Oluyole, Challenge, and Jericho.</p>
                      </div>
                    </div>
                  </div>
                )}

                {screen === 'privacy' && (
                  <div className="rounded-[24px] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)] sm:p-8">
                    <SectionTitle eyebrow="Legal" title="Privacy Policy" text="Placeholder policy content for prototype purposes. Final legal wording requires approval." />
                    <div className="mt-8 space-y-6 text-sm leading-7 text-[var(--color-text-secondary)]">
                      <div><h3 className="text-base font-semibold text-[var(--color-text-primary)]">1. Information we collect</h3><p className="mt-2">When you place an order or contact us, we may collect your name, phone number, email address, delivery address, and order details. This prototype does not collect or store real personal data.</p></div>
                      <div><h3 className="text-base font-semibold text-[var(--color-text-primary)]">2. How we use information</h3><p className="mt-2">We use information to process orders, deliver products, communicate updates, and improve our services. Any real implementation will document lawful bases and retention periods.</p></div>
                      <div><h3 className="text-base font-semibold text-[var(--color-text-primary)]">3. Data sharing</h3><p className="mt-2">We may share necessary details with delivery and payment partners to fulfil orders. We do not sell personal data.</p></div>
                      <div><h3 className="text-base font-semibold text-[var(--color-text-primary)]">4. Contact</h3><p className="mt-2">For privacy questions, contact hello@freshfreeze.ng. <span className="text-[var(--color-text-muted)]">(Placeholder)</span></p></div>
                    </div>
                  </div>
                )}

                {screen === 'terms' && (
                  <div className="rounded-[24px] border border-[var(--color-border)] bg-white p-6 shadow-[var(--shadow-sm)] sm:p-8">
                    <SectionTitle eyebrow="Legal" title="Terms & Conditions" text="Placeholder terms for prototype purposes. Final legal wording requires approval." />
                    <div className="mt-8 space-y-6 text-sm leading-7 text-[var(--color-text-secondary)]">
                      <div><h3 className="text-base font-semibold text-[var(--color-text-primary)]">1. Orders & pricing</h3><p className="mt-2">Prices are displayed in Nigerian Naira (₦). Product availability and prices may change. An order is confirmed when payment/confirmation is completed through the approved channel.</p></div>
                      <div><h3 className="text-base font-semibold text-[var(--color-text-primary)]">2. Delivery</h3><p className="mt-2">We deliver within selected Ibadan zones. Delivery windows are estimates and may vary due to traffic, weather, or operational factors.</p></div>
                      <div><h3 className="text-base font-semibold text-[var(--color-text-primary)]">3. Cancellations & refunds</h3><p className="mt-2">Cancellation and refund eligibility will be defined by the final business policy. This prototype does not process real transactions.</p></div>
                      <div><h3 className="text-base font-semibold text-[var(--color-text-primary)]">4. Contact</h3><p className="mt-2">Questions about these terms: hello@freshfreeze.ng. <span className="text-[var(--color-text-muted)]">(Placeholder)</span></p></div>
                    </div>
                  </div>
                )}
              </section>
            )}
          </main>
        )}
        {isAdmin && (
          <section className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <div className="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
              <div>
                <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Admin prototype</p>
                <h1 className="font-[family-name:var(--font-heading)] text-2xl font-bold text-[var(--color-text-primary)] sm:text-3xl">Operations dashboard</h1>
                <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Mock admin views for managing FRESH FREEZE. No real data or actions.</p>
              </div>
              <div className="flex items-center gap-2">
                <Badge tone="warning">Prototype / mock data</Badge>
              </div>
            </div>
            <div className="grid gap-6 lg:grid-cols-[240px_1fr]">
              <aside className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-4 shadow-[var(--shadow-sm)] h-fit">
                <p className="px-3 pb-2 text-xs font-semibold tracking-wide text-[var(--color-text-muted)] uppercase">Workspace</p>
                <nav className="space-y-1">
                  {adminNav.map((item) => {
                    const active = screen === item.key;
                    return (
                      <Link key={item.key} href={item.href} className={`block rounded-[10px] px-3 py-2.5 text-sm font-medium ${active ? 'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]' : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]'}`}>
                        {item.label}
                      </Link>
                    );
                  })}
                </nav>
                <div className="mt-6 rounded-[14px] bg-[var(--color-surface-soft)] p-3">
                  <p className="text-xs font-medium text-[var(--color-text-primary)]">Signed in as</p>
                  <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Ops Manager (mock)</p>
                </div>
              </aside>

              <div className="space-y-6">
                {screen === 'admin-dashboard' && (
                  <>
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                      {adminStats.map((s) => <StatCard key={s.label} {...s} />)}
                    </div>

                    <div className="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
                      <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                        <div className="flex items-center justify-between gap-3">
                          <div><h3 className="font-semibold">Recent orders</h3><p className="text-xs text-[var(--color-text-muted)]">Latest mock orders across Ibadan</p></div>
                          <Link href="/admin/orders" className="text-sm font-medium text-[var(--color-brand-600)]">View all</Link>
                        </div>
                        <div className="mt-4 overflow-x-auto">
                          <table className="w-full min-w-[560px] text-left text-sm">
                            <thead><tr className="border-b border-[var(--color-border)] text-[var(--color-text-muted)]"><th className="py-2 pr-3 font-medium">Order</th><th className="py-2 pr-3 font-medium">Customer</th><th className="py-2 pr-3 font-medium">Status</th><th className="py-2 pr-3 font-medium">Payment</th><th className="py-2 font-medium text-right">Total</th></tr></thead>
                            <tbody>
                              {adminOrders.map((o) => (
                                <tr key={o.id} className="border-b border-[var(--color-border-light)] last:border-0">
                                  <td className="py-3 pr-3 font-medium text-[var(--color-text-primary)]">{o.id}</td>
                                  <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{o.customer}</td>
                                  <td className="py-3 pr-3"><Badge tone={o.status === 'Out for delivery' ? 'info' : o.status === 'Packed' ? 'success' : o.status === 'Processing' ? 'warning' : 'neutral'}>{o.status}</Badge></td>
                                  <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{o.payment}</td>
                                  <td className="py-3 text-right font-medium">{formatNaira(o.total)}</td>
                                </tr>
                              ))}
                            </tbody>
                          </table>
                        </div>
                      </div>

                      <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                        <h3 className="font-semibold">Inventory alerts</h3>
                        <p className="text-xs text-[var(--color-text-muted)]">Items needing attention (mock)</p>
                        <div className="mt-4 space-y-3">
                          {adminInventory.filter((i) => i.status !== 'Healthy').map((i) => (
                            <div key={i.product} className="flex items-center justify-between rounded-[12px] bg-[var(--color-surface-soft)] p-3">
                              <div>
                                <p className="text-sm font-medium text-[var(--color-text-primary)]">{i.product}</p>
                                <p className="text-xs text-[var(--color-text-muted)]">On hand: {i.onHand}</p>
                              </div>
                              <Badge tone={i.status === 'Out' ? 'danger' : 'warning'}>{i.status}</Badge>
                            </div>
                          ))}
                        </div>
                        <Link href="/admin/inventory" className="mt-4 inline-flex text-sm font-medium text-[var(--color-brand-600)]">Manage inventory →</Link>
                      </div>
                    </div>

                    <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                      <div className="flex flex-wrap items-center justify-between gap-3">
                        <div><h3 className="font-semibold">UI states (prototype demo)</h3><p className="text-xs text-[var(--color-text-muted)]">Representative loading, empty, and error states.</p></div>
                        <div className="flex gap-2">
                          <button onClick={() => { setLoadingDemo(true); setTimeout(()=>setLoadingDemo(false), 1200); }} className="rounded-[10px] border border-[var(--color-border)] px-3 py-2 text-sm font-medium text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)]">Trigger loading</button>
                        </div>
                      </div>
                      <div className="mt-4 grid gap-4 md:grid-cols-3">
                        <div className="rounded-[14px] border border-[var(--color-border)] p-4">
                          <p className="mb-3 text-xs font-medium text-[var(--color-text-muted)] uppercase">Loading</p>
                          {loadingDemo ? (
                            <div className="space-y-3">
                              <div className="skeleton h-4 w-3/4 rounded" />
                              <div className="skeleton h-4 w-full rounded" />
                              <div className="skeleton h-4 w-2/3 rounded" />
                            </div>
                          ) : (
                            <p className="text-sm text-[var(--color-text-secondary)]">Content loaded. Click “Trigger loading” to preview skeleton state.</p>
                          )}
                        </div>
                        <div className="rounded-[14px] border border-dashed border-[var(--color-border-strong)] p-4">
                          <p className="mb-3 text-xs font-medium text-[var(--color-text-muted)] uppercase">Empty</p>
                          <p className="text-sm text-[var(--color-text-secondary)]">No pending refunds today.</p>
                          <p className="mt-2 text-xs text-[var(--color-text-muted)]">When data exists, it will appear here.</p>
                        </div>
                        <div className="rounded-[14px] border border-[var(--color-danger)]/20 bg-[var(--color-danger-bg)] p-4">
                          <p className="mb-3 text-xs font-medium text-[var(--color-danger)] uppercase">Error</p>
                          <p className="text-sm text-[var(--color-text-secondary)]">Couldn’t load live delivery feed (mock example).</p>
                          <button className="mt-3 text-sm font-medium text-[var(--color-brand-600)]">Retry</button>
                        </div>
                      </div>
                    </div>
                  </>
                )}

                {screen === 'admin-catalogue' && (
                  <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                      <div><h3 className="font-semibold">Catalogue</h3><p className="text-xs text-[var(--color-text-muted)]">Manage products and categories (mock).</p></div>
                      <div className="flex gap-2">
                        <button onClick={() => setCatalogueView('grid')} className={`rounded-[10px] px-3 py-2 text-sm font-medium ${catalogueView==='grid'?'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]':'border border-[var(--color-border)] text-[var(--color-text-secondary)]'}`}>Grid</button>
                        <button onClick={() => setCatalogueView('list')} className={`rounded-[10px] px-3 py-2 text-sm font-medium ${catalogueView==='list'?'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]':'border border-[var(--color-border)] text-[var(--color-text-secondary)]'}`}>List</button>
                        <button onClick={() => { setNotice('Add product modal is represented in prototype (mock).'); setTimeout(()=>setNotice(null),2000); }} className="rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2 text-sm font-semibold text-white">Add product</button>
                      </div>
                    </div>
                    {catalogueView === 'list' ? (
                      <div className="mt-4 overflow-x-auto">
                        <table className="w-full min-w-[640px] text-left text-sm">
                          <thead><tr className="border-b border-[var(--color-border)] text-[var(--color-text-muted)]"><th className="py-2 pr-3 font-medium">Product</th><th className="py-2 pr-3 font-medium">Category</th><th className="py-2 pr-3 font-medium">Price/kg</th><th className="py-2 pr-3 font-medium">Stock</th><th className="py-2 font-medium">Status</th></tr></thead>
                          <tbody>
                            {products.map((p) => (
                              <tr key={p.id} className="border-b border-[var(--color-border-light)]">
                                <td className="py-3 pr-3 font-medium">{p.name}</td>
                                <td className="py-3 pr-3 capitalize text-[var(--color-text-secondary)]">{p.category}</td>
                                <td className="py-3 pr-3">{formatNaira(p.pricePerKg)}</td>
                                <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{p.inStock ? 'Available' : 'Out'}</td>
                                <td className="py-3"><Badge tone={p.inStock ? 'success' : 'danger'}>{p.inStock ? 'Active' : 'Inactive'}</Badge></td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    ) : (
                      <div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {products.map((p) => (
                          <div key={p.id} className="rounded-[16px] border border-[var(--color-border)] p-4">
                            <div className="flex items-center gap-3">
                              <img src={p.image} alt={p.name} className="h-14 w-14 rounded-[10px] object-cover" />
                              <div className="min-w-0">
                                <p className="truncate text-sm font-semibold">{p.name}</p>
                                <p className="text-xs capitalize text-[var(--color-text-muted)]">{p.category} • {formatNaira(p.pricePerKg)}/kg</p>
                              </div>
                            </div>
                            <div className="mt-3 flex items-center justify-between"><Badge tone={p.inStock ? 'success' : 'danger'}>{p.inStock ? 'Active' : 'Out of stock'}</Badge><button className="text-sm font-medium text-[var(--color-brand-600)]">Edit</button></div>
                          </div>
                        ))}
                      </div>
                    )}
                  </div>
                )}
                {screen === 'admin-inventory' && (
                  <div className="space-y-6">
                    <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                      <div className="flex flex-wrap items-center justify-between gap-3">
                        <div><h3 className="font-semibold">Inventory</h3><p className="text-xs text-[var(--color-text-muted)]">Track on-hand, reserved, and low-stock items (mock).</p></div>
                        <button onClick={() => { setNotice('Stock adjustment recorded (mock).'); setTimeout(()=>setNotice(null),2000); }} className="rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2 text-sm font-semibold text-white">Record adjustment</button>
                      </div>
                      <div className="mt-4 overflow-x-auto">
                        <table className="w-full min-w-[620px] text-left text-sm">
                          <thead><tr className="border-b border-[var(--color-border)] text-[var(--color-text-muted)]"><th className="py-2 pr-3 font-medium">Product</th><th className="py-2 pr-3 font-medium">On hand</th><th className="py-2 pr-3 font-medium">Reserved</th><th className="py-2 pr-3 font-medium">Available</th><th className="py-2 font-medium">Status</th></tr></thead>
                          <tbody>
                            {adminInventory.map((i) => {
                              const on = parseInt(i.onHand);
                              const res = parseInt(i.reserved);
                              return (
                                <tr key={i.product} className="border-b border-[var(--color-border-light)]">
                                  <td className="py-3 pr-3 font-medium">{i.product}</td>
                                  <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{i.onHand}</td>
                                  <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{i.reserved}</td>
                                  <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{Math.max(0, on - res)} kg</td>
                                  <td className="py-3"><Badge tone={i.status === 'Healthy' ? 'success' : i.status === 'Low' ? 'warning' : 'danger'}>{i.status}</Badge></td>
                                </tr>
                              );
                            })}
                          </tbody>
                        </table>
                      </div>
                    </div>
                    <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                      <h3 className="font-semibold">Receiving (mock)</h3>
                      <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Recent stock receipts into the Ibadan cold room.</p>
                      <div className="mt-4 space-y-3">
                        {[{ item: 'Beef Boneless', qty: '50 kg', date: '2026-12-21', by: 'Inventory Mgr' }, { item: 'Chicken Wings', qty: '30 kg', date: '2026-12-20', by: 'Inventory Mgr' }].map((r) => (
                          <div key={r.item+r.date} className="flex items-center justify-between rounded-[12px] bg-[var(--color-surface-soft)] p-3 text-sm">
                            <div><p className="font-medium">{r.item}</p><p className="text-xs text-[var(--color-text-muted)]">{r.date} • by {r.by}</p></div>
                            <span className="font-semibold text-[var(--color-success)]">+{r.qty}</span>
                          </div>
                        ))}
                      </div>
                    </div>
                  </div>
                )}

                {screen === 'admin-orders' && (
                  <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                      <div><h3 className="font-semibold">Orders</h3><p className="text-xs text-[var(--color-text-muted)]">Monitor and manage customer orders (mock).</p></div>
                      <div className="flex gap-2">
                        {['All','Pending','Processing','Packed','Out for delivery'].map((t) => (
                          <button key={t} onClick={() => setAdminTab(t)} className={`rounded-full px-3 py-1.5 text-xs font-medium ${adminTab===t?'bg-[var(--color-brand-600)] text-white':'bg-[var(--color-surface-soft)] text-[var(--color-text-secondary)]'}`}>{t}</button>
                        ))}
                      </div>
                    </div>
                    <div className="mt-4 overflow-x-auto">
                      <table className="w-full min-w-[760px] text-left text-sm">
                        <thead><tr className="border-b border-[var(--color-border)] text-[var(--color-text-muted)]"><th className="py-2 pr-3 font-medium">Order</th><th className="py-2 pr-3 font-medium">Customer</th><th className="py-2 pr-3 font-medium">Items</th><th className="py-2 pr-3 font-medium">Zone</th><th className="py-2 pr-3 font-medium">Payment</th><th className="py-2 pr-3 font-medium">Status</th><th className="py-2 font-medium text-right">Total</th></tr></thead>
                        <tbody>
                          {adminOrders.filter((o) => adminTab === 'All' || o.status === adminTab).map((o) => (
                            <tr key={o.id} className="border-b border-[var(--color-border-light)]">
                              <td className="py-3 pr-3 font-medium">{o.id}</td>
                              <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{o.customer}</td>
                              <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{o.items}</td>
                              <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{o.zone}</td>
                              <td className="py-3 pr-3"><Badge tone={o.payment === 'Paid' ? 'success' : 'warning'}>{o.payment}</Badge></td>
                              <td className="py-3 pr-3"><Badge tone={o.status === 'Out for delivery' ? 'info' : o.status === 'Packed' ? 'success' : o.status === 'Processing' ? 'warning' : 'neutral'}>{o.status}</Badge></td>
                              <td className="py-3 text-right font-medium">{formatNaira(o.total)}</td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                      {adminOrders.filter((o) => adminTab === 'All' || o.status === adminTab).length === 0 && (
                        <div className="py-10 text-center text-sm text-[var(--color-text-muted)]">No orders in this view (mock empty state).</div>
                      )}
                    </div>
                  </div>
                )}

                {screen === 'admin-fulfilment' && (
                  <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                      <div><h3 className="font-semibold">Fulfilment & weighing</h3><p className="text-xs text-[var(--color-text-muted)]">Pick, weigh, and pack orders accurately (mock workflow).</p></div>
                      <Badge tone="info">Exact-quantity check required</Badge>
                    </div>
                    <div className="mt-4 grid gap-4 lg:grid-cols-2">
                      {[
                        { id: 'FF-2043', customer: 'Amina O.', item: 'Beef Boneless', target: '2.0 kg', weighed: '2.0 kg', status: 'Ready to pack' },
                        { id: 'FF-2040', customer: 'Seyi B.', item: 'Croaker Fish', target: '3.0 kg', weighed: '2.8 kg', status: 'Needs adjustment' },
                      ].map((f) => (
                        <div key={f.id} className="rounded-[16px] border border-[var(--color-border)] p-4">
                          <div className="flex items-center justify-between"><p className="font-semibold">{f.id} <span className="font-normal text-[var(--color-text-muted)]">• {f.customer}</span></p><Badge tone={f.status === 'Ready to pack' ? 'success' : 'warning'}>{f.status}</Badge></div>
                          <div className="mt-4 grid grid-cols-3 gap-3 text-sm">
                            <div className="rounded-[10px] bg-[var(--color-surface-soft)] p-3"><p className="text-xs text-[var(--color-text-muted)]">Item</p><p className="mt-1 font-medium">{f.item}</p></div>
                            <div className="rounded-[10px] bg-[var(--color-surface-soft)] p-3"><p className="text-xs text-[var(--color-text-muted)]">Target</p><p className="mt-1 font-medium">{f.target}</p></div>
                            <div className="rounded-[10px] bg-[var(--color-surface-soft)] p-3"><p className="text-xs text-[var(--color-text-muted)]">Weighed</p><p className="mt-1 font-medium">{f.weighed}</p></div>
                          </div>
                          <div className="mt-4 flex gap-2">
                            <button onClick={() => { setNotice(`${f.id} marked as packed (mock).`); setTimeout(()=>setNotice(null),2000); }} className="rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2 text-sm font-semibold text-white">Mark packed</button>
                            <button className="rounded-[10px] border border-[var(--color-border)] px-4 py-2 text-sm font-medium text-[var(--color-text-secondary)]">Print label</button>
                          </div>
                        </div>
                      ))}
                    </div>
                  </div>
                )}

                {screen === 'admin-delivery' && (
                  <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                    <div><h3 className="font-semibold">Delivery</h3><p className="text-xs text-[var(--color-text-muted)]">Assign riders and monitor deliveries across Ibadan zones (mock).</p></div>
                    <div className="mt-4 overflow-x-auto">
                      <table className="w-full min-w-[700px] text-left text-sm">
                        <thead><tr className="border-b border-[var(--color-border)] text-[var(--color-text-muted)]"><th className="py-2 pr-3 font-medium">Order</th><th className="py-2 pr-3 font-medium">Zone</th><th className="py-2 pr-3 font-medium">Rider</th><th className="py-2 pr-3 font-medium">Window</th><th className="py-2 pr-3 font-medium">Status</th><th className="py-2 font-medium">Action</th></tr></thead>
                        <tbody>
                          {[
                            { id:'FF-2041', zone:'Bodija', rider:'Kunle A.', window:'2-4pm', status:'Out for delivery' },
                            { id:'FF-2040', zone:'Ring Road', rider:'Sade M.', window:'4-6pm', status:'Assigned' },
                            { id:'FF-2043', zone:'Bodija', rider:'Unassigned', window:'Next morning', status:'Awaiting assignment' },
                          ].map((d) => (
                            <tr key={d.id} className="border-b border-[var(--color-border-light)]">
                              <td className="py-3 pr-3 font-medium">{d.id}</td>
                              <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{d.zone}</td>
                              <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{d.rider}</td>
                              <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{d.window}</td>
                              <td className="py-3 pr-3"><Badge tone={d.status==='Out for delivery'?'info':d.status==='Assigned'?'success':'warning'}>{d.status}</Badge></td>
                              <td className="py-3"><button onClick={() => { setNotice(`Rider assignment updated for ${d.id} (mock).`); setTimeout(()=>setNotice(null),2000); }} className="text-sm font-medium text-[var(--color-brand-600)]">{d.rider==='Unassigned'?'Assign rider':'Update'}</button></td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  </div>
                )}

                {screen === 'admin-payments' && (
                  <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                    <div><h3 className="font-semibold">Payments</h3><p className="text-xs text-[var(--color-text-muted)]">Payment records and statuses (mock; no real gateway integration).</p></div>
                    <div className="mt-4 overflow-x-auto">
                      <table className="w-full min-w-[680px] text-left text-sm">
                        <thead><tr className="border-b border-[var(--color-border)] text-[var(--color-text-muted)]"><th className="py-2 pr-3 font-medium">Ref</th><th className="py-2 pr-3 font-medium">Order</th><th className="py-2 pr-3 font-medium">Method</th><th className="py-2 pr-3 font-medium">Amount</th><th className="py-2 pr-3 font-medium">Status</th><th className="py-2 font-medium">Date</th></tr></thead>
                        <tbody>
                          {[
                            { ref:'PM-8831', order:'FF-2043', method:'Card', amount:13000, status:'Paid', date:'2026-12-21' },
                            { ref:'PM-8830', order:'FF-2042', method:'Bank transfer', amount:7800, status:'Pending', date:'2026-12-21' },
                            { ref:'PM-8829', order:'FF-2041', method:'Card', amount:10400, status:'Paid', date:'2026-12-20' },
                            { ref:'PM-8828', order:'FF-2039', method:'Transfer', amount:5600, status:'Failed', date:'2026-12-20' },
                          ].map((p) => (
                            <tr key={p.ref} className="border-b border-[var(--color-border-light)]">
                              <td className="py-3 pr-3 font-medium">{p.ref}</td>
                              <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{p.order}</td>
                              <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{p.method}</td>
                              <td className="py-3 pr-3">{formatNaira(p.amount)}</td>
                              <td className="py-3 pr-3"><Badge tone={p.status==='Paid'?'success':p.status==='Pending'?'warning':'danger'}>{p.status}</Badge></td>
                              <td className="py-3 text-[var(--color-text-secondary)]">{p.date}</td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  </div>
                )}

                {screen === 'admin-staff' && (
                  <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                      <div><h3 className="font-semibold">Staff & roles</h3><p className="text-xs text-[var(--color-text-muted)]">Manage team access (mock).</p></div>
                      <button onClick={() => { setNotice('Invite staff flow is represented in prototype (mock).'); setTimeout(()=>setNotice(null),2000); }} className="rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2 text-sm font-semibold text-white">Invite staff</button>
                    </div>
                    <div className="mt-4 overflow-x-auto">
                      <table className="w-full min-w-[620px] text-left text-sm">
                        <thead><tr className="border-b border-[var(--color-border)] text-[var(--color-text-muted)]"><th className="py-2 pr-3 font-medium">Name</th><th className="py-2 pr-3 font-medium">Role</th><th className="py-2 pr-3 font-medium">Email</th><th className="py-2 pr-3 font-medium">Status</th><th className="py-2 font-medium">Action</th></tr></thead>
                        <tbody>
                          {[
                            { name:'Bola Adeyemi', role:'Operations Manager', email:'bola@freshfreeze.ng', status:'Active' },
                            { name:'Kunle Ajayi', role:'Fulfilment', email:'kunle@freshfreeze.ng', status:'Active' },
                            { name:'Sade Musa', role:'Dispatch', email:'sade@freshfreeze.ng', status:'Active' },
                            { name:'Ifeoma N.', role:'Customer Support', email:'ifeoma@freshfreeze.ng', status:'Invited' },
                          ].map((s) => (
                            <tr key={s.email} className="border-b border-[var(--color-border-light)]">
                              <td className="py-3 pr-3 font-medium">{s.name}</td>
                              <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{s.role}</td>
                              <td className="py-3 pr-3 text-[var(--color-text-secondary)]">{s.email}</td>
                              <td className="py-3 pr-3"><Badge tone={s.status==='Active'?'success':'warning'}>{s.status}</Badge></td>
                              <td className="py-3"><button className="text-sm font-medium text-[var(--color-brand-600)]">Manage</button></td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  </div>
                )}

                {screen === 'admin-reporting' && (
                  <div className="space-y-6">
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                      <StatCard label="Revenue (7 days)" value="₦1.24M" change="+15% vs last week" tone="success" />
                      <StatCard label="Orders (7 days)" value="186" change="+9% vs last week" tone="brand" />
                      <StatCard label="Avg. order value" value="₦6,670" change="Stable" tone="info" />
                      <StatCard label="Top zone" value="Bodija" change="32% of orders" tone="warning" />
                    </div>
                    <div className="grid gap-6 lg:grid-cols-2">
                      <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                        <h3 className="font-semibold">Sales by category (mock)</h3>
                        <div className="mt-5 space-y-4">
                          {[{ name:'Beef', pct:42, color:'bg-[var(--color-brand-600)]' }, { name:'Chicken', pct:28, color:'bg-[var(--color-ice-500)]' }, { name:'Turkey', pct:18, color:'bg-[var(--color-brand-300)]' }, { name:'Fish', pct:12, color:'bg-[var(--color-brand-800)]' }].map((r) => (
                            <div key={r.name}>
                              <div className="mb-1.5 flex justify-between text-sm"><span className="text-[var(--color-text-secondary)]">{r.name}</span><span className="font-medium">{r.pct}%</span></div>
                              <div className="h-2.5 rounded-full bg-[var(--color-surface-soft)]"><div className={`h-2.5 rounded-full ${r.color}`} style={{ width: `${r.pct}%` }} /></div>
                            </div>
                          ))}
                        </div>
                      </div>
                      <div className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-5 shadow-[var(--shadow-sm)]">
                        <h3 className="font-semibold">Top products (mock)</h3>
                        <div className="mt-4 space-y-3">
                          {products.slice(0,5).map((p, i) => (
                            <div key={p.id} className="flex items-center justify-between text-sm">
                              <div className="flex items-center gap-3">
                                <span className="flex h-7 w-7 items-center justify-center rounded-full bg-[var(--color-brand-50)] text-xs font-semibold text-[var(--color-brand-700)]">{i+1}</span>
                                <span className="text-[var(--color-text-primary)]">{p.name}</span>
                              </div>
                              <span className="text-[var(--color-text-muted)]">{formatNaira(p.pricePerKg)}/kg</span>
                            </div>
                          ))}
                        </div>
                      </div>
                    </div>
                  </div>
                )}
              </div>
            </div>
          </section>
        )}
        {screen === 'mobile' && (
          <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div className="grid gap-8 lg:grid-cols-[1fr_420px] lg:items-start">
              <div>
                <SectionTitle eyebrow="Mobile prototype" title="Customer mobile experience" text="A mobile-first preview reflecting the key customer journey: browse, product detail, cart, and order tracking. Uses mock data and local state only." />
                <div className="mt-6 grid gap-4 sm:grid-cols-2">
                  {[
                    { title: 'Home & discovery', text: 'Greeting, search, categories, and featured products.' },
                    { title: 'Product & cart', text: 'Select cut/quantity, add to cart, and review totals.' },
                    { title: 'Checkout feel', text: 'Clear summary and Naira pricing (mock).' },
                    { title: 'Tracking & profile', text: 'Order status timeline and account snapshot.' },
                  ].map((c) => (
                    <div key={c.title} className="rounded-[16px] border border-[var(--color-border)] bg-white p-4 shadow-[var(--shadow-sm)]">
                      <p className="font-semibold text-[var(--color-text-primary)]">{c.title}</p>
                      <p className="mt-1 text-sm leading-6 text-[var(--color-text-secondary)]">{c.text}</p>
                    </div>
                  ))}
                </div>
                <div className="mt-6 rounded-[16px] bg-[var(--color-surface-blue)] p-4 text-sm text-[var(--color-text-secondary)]">
                  <span className="font-medium text-[var(--color-text-primary)]">Tip:</span> Use the tabs inside the phone frame to switch screens. This is the same prototype workspace as web/admin.
                </div>
              </div>

              <div className="mx-auto w-full max-w-[390px]">
                <div className="rounded-[40px] border border-[var(--color-border-strong)] bg-[#111827] p-3 shadow-[var(--shadow-xl)]">
                  <div className="mx-auto mb-3 h-6 w-28 rounded-full bg-[#0b1220]" />
                  <div className="overflow-hidden rounded-[30px] bg-[var(--color-background)]">
                    <div className="flex items-center justify-between bg-white px-5 pt-3 pb-2 text-[10px] text-[var(--color-text-muted)]">
                      <span>9:41</span><span>Ibadan • LTE • 100%</span>
                    </div>

                    <div className="min-h-[640px] bg-[var(--color-background)] px-4 pb-20">
                      {mobileTab === 'home' && (
                        <div className="space-y-4 pt-2">
                          <div className="flex items-center justify-between">
                            <div>
                              <p className="text-xs text-[var(--color-text-muted)]">Good afternoon</p>
                              <p className="font-semibold text-[var(--color-text-primary)]">Hello, Amina 👋</p>
                            </div>
                            <div className="flex h-9 w-9 items-center justify-center rounded-full bg-[var(--color-brand-100)] text-xs font-bold text-[var(--color-brand-700)]">AO</div>
                          </div>
                          <div className="rounded-[14px] bg-[linear-gradient(135deg,#0D5FC7,#2687EF)] p-4 text-white shadow-[var(--shadow-brand)]">
                            <p className="text-xs text-white/80">Fresh Freeze</p>
                            <p className="mt-1 font-[family-name:var(--font-heading)] text-xl font-bold leading-tight">Premium proteins, delivered cold.</p>
                            <button onClick={() => setMobileTab('shop')} className="mt-3 rounded-[10px] bg-white px-3 py-2 text-xs font-semibold text-[var(--color-brand-700)]">Shop now</button>
                          </div>
                          <div className="relative">
                            <span className="absolute top-1/2 left-3 -translate-y-1/2 text-[var(--color-text-muted)]">⌕</span>
                            <input value={search} onChange={(e) => { setSearch(e.target.value); setMobileTab('shop'); }} placeholder="Search beef, chicken..." className="w-full rounded-[12px] border border-[var(--color-border)] bg-white py-2.5 pr-3 pl-8 text-sm outline-none" />
                          </div>
                          <div>
                            <div className="mb-2 flex items-center justify-between"><p className="text-sm font-semibold">Categories</p><button onClick={() => setMobileTab('shop')} className="text-xs text-[var(--color-brand-600)]">See all</button></div>
                            <div className="grid grid-cols-4 gap-2">
                              {categories.map((c) => (
                                <button key={c.id} onClick={() => { setActiveCategory(c.id); setMobileTab('shop'); }} className="flex flex-col items-center gap-1 rounded-[14px] bg-white p-2 border border-[var(--color-border)]">
                                  <span className="flex h-10 w-10 items-center justify-center rounded-full bg-[var(--color-brand-50)] text-lg">{c.icon}</span>
                                  <span className="text-[10px] font-medium text-[var(--color-text-secondary)]">{c.name}</span>
                                </button>
                              ))}
                            </div>
                          </div>
                          <div>
                            <p className="mb-2 text-sm font-semibold">Popular near you</p>
                            <div className="space-y-3">
                              {products.slice(0,3).map((p) => (
                                <button key={p.id} onClick={() => { setSelectedCut(p.cuts[0]); setMobileTab('shop'); }} className="flex w-full items-center gap-3 rounded-[16px] border border-[var(--color-border)] bg-white p-2 text-left">
                                  <img src={p.image} alt={p.name} className="h-16 w-16 rounded-[12px] object-cover" />
                                  <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-semibold">{p.name}</p>
                                    <p className="text-xs text-[var(--color-text-muted)] capitalize">{p.category} • ★ {p.rating}</p>
                                    <p className="mt-1 text-sm font-bold text-[var(--color-text-price)]">{formatNaira(p.pricePerKg)}<span className="text-[10px] font-normal text-[var(--color-text-muted)]">/kg</span></p>
                                  </div>
                                  <span onClick={(e) => { e.stopPropagation(); addToCart(p,1); }} className="flex h-8 w-8 items-center justify-center rounded-full bg-[var(--color-brand-50)] text-[var(--color-brand-700)]">+</span>
                                </button>
                              ))}
                            </div>
                          </div>
                        </div>
                      )}

                      {mobileTab === 'shop' && (
                        <div className="space-y-4 pt-2">
                          <div className="flex items-center justify-between">
                            <p className="font-semibold">Shop</p>
                            <select value={activeCategory} onChange={(e) => setActiveCategory(e.target.value)} className="rounded-[10px] border border-[var(--color-border)] bg-white px-2 py-1.5 text-xs">
                              <option value="all">All</option>
                              {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                            </select>
                          </div>
                          <div className="space-y-3">
                            {filteredProducts.map((p) => (
                              <div key={p.id} className="rounded-[16px] border border-[var(--color-border)] bg-white p-3">
                                <div className="flex gap-3">
                                  <img src={p.image} alt={p.name} className="h-20 w-20 rounded-[12px] object-cover" />
                                  <div className="flex-1">
                                    <div className="flex items-start justify-between gap-2">
                                      <p className="text-sm font-semibold">{p.name}</p>
                                      {!p.inStock && <Badge tone="danger">Out</Badge>}
                                    </div>
                                    <p className="text-[11px] text-[var(--color-text-muted)] capitalize">{p.category} • {p.frozen ? 'Frozen' : 'Fresh-handled'}</p>
                                    <p className="mt-1 text-sm font-bold text-[var(--color-text-price)]">{formatNaira(p.pricePerKg)}<span className="text-[10px] font-normal text-[var(--color-text-muted)]">/kg</span></p>
                                  </div>
                                </div>
                                <div className="mt-3 flex gap-2">
                                  <button disabled={!p.inStock} onClick={() => addToCart(p, 1)} className="flex-1 rounded-[10px] bg-[var(--color-brand-600)] py-2 text-xs font-semibold text-white disabled:bg-[var(--color-neutral-bg)] disabled:text-[var(--color-text-disabled)]">Add to cart</button>
                                  <button onClick={() => { setSearch(p.name); setNotice(`Viewing ${p.name} (mock detail on web).`); setTimeout(()=>setNotice(null),1500); }} className="rounded-[10px] border border-[var(--color-border)] px-3 py-2 text-xs font-medium text-[var(--color-text-secondary)]">Details</button>
                                </div>
                              </div>
                            ))}
                            {filteredProducts.length === 0 && <div className="rounded-[16px] border border-dashed border-[var(--color-border-strong)] bg-white p-6 text-center text-sm text-[var(--color-text-muted)]">No products match your search.</div>}
                          </div>
                        </div>
                      )}

                      {mobileTab === 'cart' && (
                        <div className="space-y-4 pt-2">
                          <p className="font-semibold">Cart</p>
                          {cart.length === 0 ? (
                            <div className="rounded-[16px] border border-dashed border-[var(--color-border-strong)] bg-white p-8 text-center">
                              <p className="text-2xl">🧺</p>
                              <p className="mt-2 text-sm font-medium">Cart is empty</p>
                              <button onClick={() => setMobileTab('shop')} className="mt-3 rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2 text-xs font-semibold text-white">Start shopping</button>
                            </div>
                          ) : (
                            <>
                              <div className="space-y-3">
                                {cart.map((item) => (
                                  <div key={`${item.productId}-${item.cut}`} className="rounded-[16px] border border-[var(--color-border)] bg-white p-3">
                                    <div className="flex gap-3">
                                      <img src={item.image} alt={item.name} className="h-16 w-16 rounded-[10px] object-cover" />
                                      <div className="flex-1">
                                        <p className="text-sm font-semibold">{item.name}</p>
                                        <p className="text-[11px] text-[var(--color-text-muted)]">{item.cut}</p>
                                        <p className="mt-1 text-sm font-bold text-[var(--color-text-price)]">{formatNaira(item.pricePerKg * item.kg)}</p>
                                      </div>
                                    </div>
                                    <div className="mt-3 flex items-center justify-between">
                                      <div className="flex items-center gap-2">
                                        <button onClick={() => updateKg(item.productId, item.cut, -0.5)} className="h-7 w-7 rounded-[8px] border border-[var(--color-border)] text-sm">−</button>
                                        <span className="text-xs font-semibold">{item.kg}kg</span>
                                        <button onClick={() => updateKg(item.productId, item.cut, 0.5)} className="h-7 w-7 rounded-[8px] border border-[var(--color-border)] text-sm">+</button>
                                      </div>
                                      <button onClick={() => removeItem(item.productId, item.cut)} className="text-xs text-[var(--color-danger)]">Remove</button>
                                    </div>
                                  </div>
                                ))}
                              </div>
                              <div className="rounded-[16px] border border-[var(--color-border)] bg-white p-4">
                                <div className="flex justify-between text-sm text-[var(--color-text-secondary)]"><span>Subtotal</span><span>{formatNaira(subtotal)}</span></div>
                                <div className="mt-2 flex justify-between text-sm text-[var(--color-text-secondary)]"><span>Delivery</span><span>{formatNaira(deliveryFee)}</span></div>
                                <div className="mt-2 flex justify-between border-t border-[var(--color-border)] pt-2 text-sm font-semibold"><span>Total</span><span className="text-[var(--color-text-price)]">{formatNaira(total)}</span></div>
                                <button onClick={() => { setOrderPlaced(true); setNotice('Mock mobile checkout complete.'); setTimeout(()=>setNotice(null),2000); setMobileTab('orders'); }} className="mt-4 w-full rounded-[12px] bg-[var(--color-brand-600)] py-3 text-sm font-semibold text-white">Checkout (mock)</button>
                              </div>
                            </>
                          )}
                        </div>
                      )}

                      {mobileTab === 'orders' && (
                        <div className="space-y-4 pt-2">
                          <p className="font-semibold">Orders</p>
                          {orderPlaced && (
                            <div className="rounded-[16px] border border-[#bfe7d2] bg-[var(--color-success-bg)] p-4">
                              <p className="text-sm font-semibold text-[var(--color-success)]">Order placed (mock)</p>
                              <p className="mt-1 text-xs text-[var(--color-text-secondary)]">FF-2044 • Being confirmed</p>
                            </div>
                          )}
                          <div className="rounded-[16px] border border-[var(--color-border)] bg-white p-4">
                            <div className="flex items-center justify-between"><p className="text-sm font-semibold">FF-2041</p><Badge tone="info">Out for delivery</Badge></div>
                            <p className="mt-1 text-xs text-[var(--color-text-muted)]">Beef Boneless, Chicken Wings • {formatNaira(18300)}</p>
                            <div className="mt-4 space-y-3">
                              {['Placed','Confirmed','Packed','Out for delivery','Delivered'].map((s, i) => (
                                <div key={s} className="flex items-center gap-3">
                                  <span className={`h-2.5 w-2.5 rounded-full ${i <= 3 ? 'bg-[var(--color-brand-600)]' : 'bg-[var(--color-border-strong)]'}`} />
                                  <span className={`text-xs ${i === 3 ? 'font-semibold text-[var(--color-brand-700)]' : i < 3 ? 'text-[var(--color-text-secondary)]' : 'text-[var(--color-text-muted)]'}`}>{s}</span>
                                </div>
                              ))}
                            </div>
                          </div>
                          {sampleOrders.slice(1).map((o) => (
                            <div key={o.id} className="rounded-[16px] border border-[var(--color-border)] bg-white p-4">
                              <div className="flex items-center justify-between"><p className="text-sm font-semibold">{o.id}</p><Badge tone="success">{o.status}</Badge></div>
                              <p className="mt-1 text-xs text-[var(--color-text-muted)]">{o.items.join(', ')}</p>
                              <p className="mt-2 text-sm font-semibold text-[var(--color-text-price)]">{formatNaira(o.total)}</p>
                            </div>
                          ))}
                        </div>
                      )}

                      {mobileTab === 'profile' && (
                        <div className="space-y-4 pt-2">
                          <p className="font-semibold">Profile</p>
                          <div className="rounded-[16px] border border-[var(--color-border)] bg-white p-4">
                            <div className="flex items-center gap-3">
                              <div className="flex h-12 w-12 items-center justify-center rounded-full bg-[var(--color-brand-100)] font-bold text-[var(--color-brand-700)]">AO</div>
                              <div><p className="font-semibold">Amina Ogunleye</p><p className="text-xs text-[var(--color-text-muted)]">amina@example.com</p></div>
                            </div>
                          </div>
                          <div className="rounded-[16px] border border-[var(--color-border)] bg-white p-4 text-sm">
                            <p className="font-medium">Default address</p>
                            <p className="mt-2 text-[var(--color-text-secondary)]">12, Awolowo Avenue, Bodija, Ibadan</p>
                            <p className="mt-1 text-xs text-[var(--color-text-muted)]">+234 801 234 5678</p>
                          </div>
                          <div className="rounded-[16px] border border-[var(--color-border)] bg-white p-2">
                            {['Order history', 'Saved addresses', 'Help & support', 'Log out (mock)'].map((item) => (
                              <button key={item} onClick={() => { if(item==='Order history') setMobileTab('orders'); else { setNotice(`${item} (mock).`); setTimeout(()=>setNotice(null),1500);} }} className="flex w-full items-center justify-between rounded-[10px] px-3 py-3 text-left text-sm text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]">
                                <span>{item}</span><span className="text-[var(--color-text-muted)]">›</span>
                              </button>
                            ))}
                          </div>
                        </div>
                      )}
                    </div>

                    {/* Mobile bottom nav */}
                    <div className="grid grid-cols-5 border-t border-[var(--color-border)] bg-white px-2 py-2">
                      {([
                        { key: 'home', label: 'Home', icon: '⌂' },
                        { key: 'shop', label: 'Shop', icon: '◻' },
                        { key: 'cart', label: 'Cart', icon: '🧺' },
                        { key: 'orders', label: 'Orders', icon: '⏱' },
                        { key: 'profile', label: 'Profile', icon: '☺' },
                      ] as const).map((t) => (
                        <button key={t.key} onClick={() => setMobileTab(t.key)} className={`flex flex-col items-center gap-1 rounded-[10px] py-2 text-[10px] font-medium ${mobileTab === t.key ? 'text-[var(--color-brand-700)]' : 'text-[var(--color-text-muted)]'}`}>
                          <span className={`text-base leading-none ${mobileTab === t.key ? '' : 'opacity-70'}`}>{t.icon}</span>
                          <span>{t.label}</span>
                          {t.key === 'cart' && cart.length > 0 && <span className="absolute ml-5 -mt-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[var(--color-brand-600)] px-1 text-[9px] text-white">{cart.length}</span>}
                        </button>
                      ))}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>
        )}

        {/* Footer */}
        <footer className="border-t border-[var(--color-border)] bg-white">
          <div className="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-4 lg:px-8">
            <div>
              <div className="flex items-center gap-2">
                <div className="flex h-9 w-9 items-center justify-center rounded-[12px] bg-[linear-gradient(135deg,#0D5FC7_0%,#2687EF_100%)] text-white"><span className="text-sm font-bold">FF</span></div>
                <span className="font-[family-name:var(--font-heading)] text-base font-extrabold text-[var(--color-brand-900)]">FRESH FREEZE</span>
              </div>
              <p className="mt-3 text-sm leading-6 text-[var(--color-text-secondary)]">Premium frozen proteins delivered with care across Ibadan. Quality you can trust, quantity you can count on.</p>
            </div>
            <div>
              <p className="text-sm font-semibold text-[var(--color-text-primary)]">Company</p>
              <div className="mt-3 space-y-2 text-sm">
                <Link href="/about" className="block text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)]">About</Link>
                <Link href="/contact" className="block text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)]">Contact</Link>
                <Link href="/shop" className="block text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)]">Shop</Link>
              </div>
            </div>
            <div>
              <p className="text-sm font-semibold text-[var(--color-text-primary)]">Support</p>
              <div className="mt-3 space-y-2 text-sm">
                <Link href="/track-order" className="block text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)]">Track order</Link>
                <Link href="/privacy-policy" className="block text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)]">Privacy policy</Link>
                <Link href="/terms" className="block text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)]">Terms & conditions</Link>
              </div>
            </div>
            <div>
              <p className="text-sm font-semibold text-[var(--color-text-primary)]">Get in touch</p>
              <div className="mt-3 space-y-2 text-sm text-[var(--color-text-secondary)]">
                <p>Ibadan, Oyo State, Nigeria</p>
                <p>hello@freshfreeze.ng</p>
                <p>+234 800 FRESH 00</p>
              </div>
            </div>
          </div>
          <div className="border-t border-[var(--color-border-light)]">
            <div className="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-4 text-xs text-[var(--color-text-muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
              <p>© 2026 FRESH FREEZE. All rights reserved.</p>
              <p>Prototype UI • Mock data only • No real payments</p>
            </div>
          </div>
        </footer>
      </div>
    </>
  );
}
