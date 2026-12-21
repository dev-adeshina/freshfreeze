import { Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren, ReactNode } from 'react';
import { useEffect, useState } from 'react';
import { readCart, cartCount as countCart } from '../data/customer/cart';

const navItems = [
  { label: 'Home', href: '/' },
  { label: 'Shop', href: '/shop' },
  { label: 'About', href: '/about' },
  { label: 'Contact', href: '/contact' },
];

export default function PublicLayout({ children, cartCount, notice }: PropsWithChildren<{ cartCount?: number; notice?: ReactNode }>) {
  const { url } = usePage();
  const [mobileOpen, setMobileOpen] = useState(false);
  const [localCount, setLocalCount] = useState(cartCount ?? 0);
  useEffect(() => {
    const sync = () => setLocalCount(countCart(readCart()));
    sync();
    window.addEventListener('storage', sync);
    window.addEventListener('ff-cart-updated', sync);
    return () => { window.removeEventListener('storage', sync); window.removeEventListener('ff-cart-updated', sync); };
  }, []);
  const resolvedCartCount = cartCount ?? localCount;
  const isActive = (href: string) => {
    if (href === '/') return url === '/';
    if (href === '/shop') return url.startsWith('/shop') || url.startsWith('/products') || url.startsWith('/cart') || url.startsWith('/checkout') || url.startsWith('/order-confirmation');
    return url.startsWith(href);
  };

  return (
    <div className="min-h-screen bg-[var(--color-background)] text-[var(--color-text-primary)]">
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
            {navItems.map((item) => (
              <Link key={item.href} href={item.href} className={`rounded-full px-3 py-2 text-sm font-medium transition ${isActive(item.href) ? 'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]' : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] hover:text-[var(--color-text-primary)]'}`}>
                {item.label}
              </Link>
            ))}
          </nav>

          <div className="flex items-center gap-2">
            <Link href="/track-order" className="hidden rounded-full border border-[var(--color-border)] px-3 py-2 text-sm font-medium text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)] sm:inline-flex">Track order</Link>
            <Link href="/account" className="hidden rounded-full px-3 py-2 text-sm font-medium text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] hover:text-[var(--color-text-primary)] lg:inline-flex">Account</Link>
            <Link href="/cart" className="relative inline-flex items-center gap-2 rounded-full bg-[var(--color-brand-600)] px-4 py-2 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)]">
              <span>Cart</span>
              <span className="flex h-5 min-w-5 items-center justify-center rounded-full bg-white/20 px-1 text-[11px]">{resolvedCartCount}</span>
            </Link>
            <button type="button" className="inline-flex h-10 w-10 items-center justify-center rounded-[10px] border border-[var(--color-border)] text-[var(--color-text-secondary)] md:hidden" aria-label="Open menu" aria-expanded={mobileOpen} onClick={() => setMobileOpen((v) => !v)}>
              <span aria-hidden="true">{mobileOpen ? '✕' : '☰'}</span>
            </button>
          </div>
        </div>

        <div className={`${mobileOpen ? 'block' : 'hidden'} border-t border-[var(--color-border-light)] px-4 py-3 md:hidden`}>
          <div className="flex flex-col gap-1">
            {[...navItems, { label: 'Track order', href: '/track-order' }, { label: 'Account', href: '/account' }].map((item) => (
              <Link key={item.href} href={item.href} onClick={() => setMobileOpen(false)} className={`rounded-[10px] px-3 py-2.5 text-sm font-medium ${isActive(item.href) ? 'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]' : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]'}`}>
                {item.label}
              </Link>
            ))}
          </div>
        </div>
      </div>

      {notice && (
        <div className="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
          <div className="rounded-[var(--radius-md)] border border-[#bfe7d2] bg-[var(--color-success-bg)] px-4 py-3 text-sm text-[var(--color-success)] shadow-[var(--shadow-xs)]">
            {notice}
          </div>
        </div>
      )}

      <main>{children}</main>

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
            <p>Customer web foundation • Mock data only</p>
          </div>
        </div>
      </footer>
    </div>
  );
}
