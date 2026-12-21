import { Head, Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren, ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '../components/ui-system';

const mainNav = [
  { href: '/', label: 'Home' },
  { href: '/shop', label: 'Shop' },
  { href: '/about', label: 'About' },
  { href: '/contact', label: 'Contact' },
];

const accountNav = [
  { href: '/account', label: 'Profile' },
  { href: '/orders', label: 'Orders' },
  { href: '/track-order', label: 'Track order' },
];

export interface CustomerLayoutProps extends PropsWithChildren {
  title: string;
  description?: string;
  /** 'public' = marketing/shopping; 'account' = shows account sub-nav */
  variant?: 'public' | 'account';
  actions?: ReactNode;
}

export default function CustomerLayout({ title, description, variant = 'public', actions, children }: CustomerLayoutProps) {
  const { url } = usePage();
  const [mobileOpen, setMobileOpen] = useState(false);
  const isAccount = variant === 'account' || ['/account', '/orders', '/track-order'].some((p) => url.startsWith(p));

  return (
    <div className="min-h-screen bg-[var(--color-background)] text-[var(--color-text-primary)]">
      <Head title={title} />
      <a href="#main-content" className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-[10px] focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-[var(--color-brand-700)] focus:shadow-[var(--shadow-md)]">Skip to content</a>

      <header className="sticky top-0 z-30 border-b border-[var(--color-border)] bg-white/95 backdrop-blur">
        <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
          <Link href="/" className="flex items-center gap-3">
            <span className="flex h-10 w-10 items-center justify-center rounded-[12px] bg-[var(--color-brand-600)] text-white shadow-[var(--shadow-brand)]">
              <span className="text-lg font-bold">F</span>
            </span>
            <span>
              <span className="block font-[family-name:var(--font-heading)] text-base font-bold leading-none tracking-tight">FRESH FREEZE</span>
              <span className="mt-1 block text-[11px] text-[var(--color-text-muted)]">Fresh • Frozen • Fast</span>
            </span>
          </Link>

          <nav aria-label="Primary" className="hidden items-center gap-1 md:flex">
            {mainNav.map((item) => {
              const active = item.href === '/' ? url === '/' : url.startsWith(item.href);
              return (
                <Link key={item.href} href={item.href} className={`rounded-[10px] px-3 py-2 text-sm font-medium transition ${active ? 'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]' : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] hover:text-[var(--color-text-primary)]'}`}>{item.label}</Link>
              );
            })}
          </nav>

          <div className="hidden items-center gap-2 md:flex">
            <Link href="/cart" className="rounded-[10px] px-3 py-2 text-sm font-medium text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] hover:text-[var(--color-text-primary)]">Cart</Link>
            <Link href="/account" className="rounded-[10px] px-3 py-2 text-sm font-medium text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] hover:text-[var(--color-text-primary)]">Account</Link>
            <Link href="/shop"><Button size="sm">Shop now</Button></Link>
          </div>

          <button type="button" className="inline-flex h-10 w-10 items-center justify-center rounded-[10px] border border-[var(--color-border)] text-[var(--color-text-secondary)] md:hidden" aria-label="Open menu" aria-expanded={mobileOpen} onClick={() => setMobileOpen((v) => !v)}>
            <span aria-hidden="true">{mobileOpen ? '✕' : '☰'}</span>
          </button>
        </div>

        {mobileOpen && (
          <div className="border-t border-[var(--color-border)] bg-white px-4 py-3 md:hidden">
            <nav aria-label="Mobile" className="flex flex-col gap-1">
              {[...mainNav, { href: '/cart', label: 'Cart' }, { href: '/account', label: 'Account' }].map((item) => {
                const active = item.href === '/' ? url === '/' : url.startsWith(item.href);
                return (
                  <Link key={item.href} href={item.href} onClick={() => setMobileOpen(false)} className={`rounded-[10px] px-3 py-2.5 text-sm font-medium ${active ? 'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]' : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]'}`}>{item.label}</Link>
                );
              })}
            </nav>
          </div>
        )}
      </header>

      <main id="main-content" className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
          <div>
            <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Fresh Freeze</p>
            <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-4xl">{title}</h1>
            {description && <p className="mt-2 max-w-2xl text-sm leading-6 text-[var(--color-text-secondary)]">{description}</p>}
          </div>
          {actions && <div className="flex items-center gap-3">{actions}</div>}
        </div>

        {isAccount && (
          <nav aria-label="Account sections" className="mb-6 flex flex-wrap gap-2">
            {accountNav.map((item) => {
              const active = url === item.href || url.startsWith(item.href + '?');
              return (
                <Link key={item.href} href={item.href} className={`rounded-full px-4 py-2 text-sm font-medium transition ${active ? 'bg-[var(--color-brand-600)] text-white shadow-[var(--shadow-brand)]' : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]'}`}>{item.label}</Link>
              );
            })}
          </nav>
        )}

        {children}
      </main>

      <footer className="border-t border-[var(--color-border)] bg-white">
        <div className="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-4 lg:px-8">
          <div className="lg:col-span-2">
            <p className="font-[family-name:var(--font-heading)] text-lg font-bold text-[var(--color-text-primary)]">FRESH FREEZE</p>
            <p className="mt-2 max-w-md text-sm leading-6 text-[var(--color-text-secondary)]">Quality frozen proteins and foods, handled with care and delivered fresh in Ibadan.</p>
            <p className="mt-4 text-sm text-[var(--color-text-muted)]">Ibadan, Nigeria • Mon–Sat 8:00am–6:00pm</p>
          </div>
          <div>
            <p className="text-sm font-semibold text-[var(--color-text-primary)]">Shop</p>
            <ul className="mt-3 space-y-2 text-sm text-[var(--color-text-secondary)]">
              <li><Link href="/shop" className="hover:text-[var(--color-brand-700)]">Catalogue</Link></li>
              <li><Link href="/cart" className="hover:text-[var(--color-brand-700)]">Cart</Link></li>
              <li><Link href="/orders" className="hover:text-[var(--color-brand-700)]">My orders</Link></li>
              <li><Link href="/track-order" className="hover:text-[var(--color-brand-700)]">Track order</Link></li>
            </ul>
          </div>
          <div>
            <p className="text-sm font-semibold text-[var(--color-text-primary)]">Company</p>
            <ul className="mt-3 space-y-2 text-sm text-[var(--color-text-secondary)]">
              <li><Link href="/about" className="hover:text-[var(--color-brand-700)]">About</Link></li>
              <li><Link href="/contact" className="hover:text-[var(--color-brand-700)]">Contact</Link></li>
              <li><Link href="/privacy-policy" className="hover:text-[var(--color-brand-700)]">Privacy policy</Link></li>
              <li><Link href="/terms" className="hover:text-[var(--color-brand-700)]">Terms</Link></li>
            </ul>
          </div>
        </div>
        <div className="border-t border-[var(--color-border)]">
          <div className="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-4 text-xs text-[var(--color-text-muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>© {new Date().getFullYear()} FRESH FREEZE. All rights reserved.</p>
            <p>Customer web foundation (mock data).</p>
          </div>
        </div>
      </footer>
    </div>
  );
}
