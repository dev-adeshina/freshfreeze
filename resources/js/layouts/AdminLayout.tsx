import { Link, router, usePage } from '@inertiajs/react';
import { index as adminNotificationsIndex } from '@/routes/admin/notifications';
import type { PropsWithChildren, ReactNode } from 'react';
import { useState } from 'react';
import { Dropdown } from '../components/ui-system';

export type AdminNavItem = { label: string; href: string; hint?: string };

export const adminNavigation: Array<{ section: string; items: AdminNavItem[] }> = [
  {
    section: 'Overview',
    items: [{ label: 'Dashboard', href: '/admin' }],
  },
  {
    section: 'Catalogue',
    items: [
      { label: 'Products', href: '/admin/products', hint: 'Cuts and packaging' },
      { label: 'Packages', href: '/admin/packages', hint: 'Bundles and discounts' },
      { label: 'Inventory', href: '/admin/inventory', hint: 'Stock levels' },
    ],
  },
  {
    section: 'Operations',
    items: [
      { label: 'Orders', href: '/admin/orders' },
      { label: 'Quotation requests', href: '/admin/quotations', hint: 'Bulk enquiries' },
      { label: 'Pre-orders', href: '/admin/pre-orders', hint: 'FIFO queue' },
      { label: 'Fulfilment', href: '/admin/fulfilment' },
      { label: 'Delivery', href: '/admin/delivery' },
    ],
  },
  {
    section: 'Finance',
    items: [
      { label: 'Payments', href: '/admin/payments' },
      { label: 'Reports', href: '/admin/reports' },
    ],
  },
  {
    section: 'People',
    items: [
      { label: 'Customers', href: '/admin/customers' },
      { label: 'Staff', href: '/admin/staff' },
    ],
  },
  {
    section: 'Account',
    items: [{ label: 'Notifications', href: adminNotificationsIndex.url() }],
  },
];

function SidebarNav({ onNavigate }: { onNavigate?: () => void }) {
  const { url } = usePage();
  return (
    <nav aria-label="Admin sections" className="space-y-6">
      {adminNavigation.map((group) => (
        <div key={group.section}>
          <p className="px-3 text-[11px] font-semibold tracking-[0.16em] text-[var(--color-text-muted)] uppercase">{group.section}</p>
          <div className="mt-2 space-y-1">
            {group.items.map((item) => {
              const active = item.href === '/admin' ? url === '/admin' : url.startsWith(item.href);
              return (
                <Link
                  key={item.href}
                  href={item.href}
                  onClick={onNavigate}
                  aria-current={active ? 'page' : undefined}
                  className={`block rounded-[10px] px-3 py-2.5 text-sm transition ${
                    active
                      ? 'bg-[var(--color-brand-50)] font-semibold text-[var(--color-brand-700)]'
                      : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] hover:text-[var(--color-text-primary)]'
                  }`}
                >
                  <span className="block">{item.label}</span>
                  {item.hint && <span className="mt-0.5 block text-[11px] text-[var(--color-text-muted)]">{item.hint}</span>}
                </Link>
              );
            })}
          </div>
        </div>
      ))}
    </nav>
  );
}

function Brand() {
  return (
    <Link href="/admin" className="flex items-center gap-3 rounded-[12px] px-2 py-1">
      <div className="flex h-10 w-10 items-center justify-center rounded-[12px] bg-[linear-gradient(135deg,#0D5FC7_0%,#2687EF_100%)] text-sm font-bold text-white shadow-[var(--shadow-brand)]">FF</div>
      <div>
        <p className="font-[family-name:var(--font-heading)] text-sm font-extrabold tracking-tight text-[var(--color-brand-900)]">FRESH FREEZE</p>
        <p className="text-[11px] text-[var(--color-text-muted)]">Admin workspace</p>
      </div>
    </Link>
  );
}

export default function AdminLayout({
  children,
  title,
  description,
  breadcrumbs,
  actions,
  notice,
}: PropsWithChildren<{
  title: string;
  description?: string;
  breadcrumbs?: Array<{ label: string; href?: string }>;
  actions?: ReactNode;
  notice?: ReactNode;
}>) {
  const [mobileOpen, setMobileOpen] = useState(false);
  const resolvedBreadcrumbs = breadcrumbs ?? [{ label: 'Admin', href: '/admin' }, { label: title }];

  return (
    <div className="min-h-screen bg-[var(--color-background)] text-[var(--color-text-primary)] lg:flex">
      {mobileOpen && (
        <button
          type="button"
          aria-label="Close navigation"
          onClick={() => setMobileOpen(false)}
          className="fixed inset-0 z-30 bg-black/30 lg:hidden"
        />
      )}

      <aside
        className={`fixed inset-y-0 left-0 z-40 flex w-[280px] flex-col border-r border-[var(--color-border)] bg-white px-4 py-5 transition-transform lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:translate-x-0 ${
          mobileOpen ? 'translate-x-0' : '-translate-x-full'
        }`}
      >
        <div className="flex items-center justify-between">
          <Brand />
          <button
            type="button"
            aria-label="Close admin menu"
            onClick={() => setMobileOpen(false)}
            className="inline-flex h-9 w-9 items-center justify-center rounded-[10px] border border-[var(--color-border)] text-[var(--color-text-secondary)] lg:hidden"
          >
            ✕
          </button>
        </div>
        <div className="mt-8 flex-1 overflow-y-auto pb-6">
          <SidebarNav onNavigate={() => setMobileOpen(false)} />
        </div>
        <div className="border-t border-[var(--color-border-light)] pt-4">
          <Link href="/admin/login" className="block rounded-[10px] bg-[var(--color-surface-soft)] px-3 py-2.5 text-sm font-medium text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)]">
            Sign-in presentation
          </Link>
          <p className="mt-3 px-3 text-[11px] leading-5 text-[var(--color-text-muted)]">Foundation only. No staff permissions are assumed.</p>
        </div>
      </aside>

      <div className="min-w-0 flex-1">
        <header className="sticky top-0 z-20 border-b border-[var(--color-border)] bg-white/90 backdrop-blur">
          <div className="mx-auto flex max-w-[1600px] items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <div className="flex min-w-0 items-center gap-3">
              <button
                type="button"
                aria-label="Open admin menu"
                aria-expanded={mobileOpen}
                onClick={() => setMobileOpen(true)}
                className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border)] text-[var(--color-text-secondary)] lg:hidden"
              >
                ☰
              </button>
              <nav aria-label="Breadcrumb" className="min-w-0">
                <ol className="flex items-center gap-1.5 truncate text-xs text-[var(--color-text-muted)]">
                  {resolvedBreadcrumbs.map((crumb, index) => (
                    <li key={`${crumb.label}-${index}`} className="flex items-center gap-1.5">
                      {index > 0 && <span aria-hidden="true">/</span>}
                      {crumb.href ? (
                        <Link href={crumb.href} className="hover:text-[var(--color-brand-700)]">{crumb.label}</Link>
                      ) : (
                        <span className={index === resolvedBreadcrumbs.length - 1 ? 'font-semibold text-[var(--color-text-primary)]' : ''}>{crumb.label}</span>
                      )}
                    </li>
                  ))}
                </ol>
              </nav>
            </div>

            <div className="flex items-center gap-3">
              <Link href="/" className="hidden text-sm font-medium text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)] sm:inline-flex">Customer site</Link>
              <Dropdown
                align="right"
                label={
                  <span className="flex items-center gap-2">
                    <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[var(--color-brand-100)] text-xs font-bold text-[var(--color-brand-700)]">FF</span>
                    <span className="hidden sm:inline">Staff account</span>
                  </span>
                }
                items={[
                  { key: 'logout', label: 'Sign out', onSelect: () => router.post('/admin/logout') },
                ]}
              />
            </div>
          </div>
        </header>

        <main className="mx-auto max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
          <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
              <h1 className="font-[family-name:var(--font-heading)] text-2xl font-bold tracking-tight text-[var(--color-text-primary)] sm:text-3xl">{title}</h1>
              {description && <p className="mt-2 max-w-3xl text-sm leading-6 text-[var(--color-text-secondary)]">{description}</p>}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
          </div>
          {notice && <div className="mb-6">{notice}</div>}
          {children}
        </main>

        <footer className="border-t border-[var(--color-border)] px-4 py-5 sm:px-6 lg:px-8">
          <div className="mx-auto flex max-w-[1600px] flex-col gap-1 text-xs text-[var(--color-text-muted)] sm:flex-row sm:items-center sm:justify-between">
            <p>© 2026 FRESH FREEZE. Admin foundation.</p>
            <p>Presentation only • No real staff authentication or business operations</p>
          </div>
        </footer>
      </div>
    </div>
  );
}
