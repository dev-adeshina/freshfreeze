import { Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import PublicLayout from './PublicLayout';

const accountNav = [
  { label: 'Profile', href: '/account' },
  { label: 'Orders', href: '/orders' },
  { label: 'Track order', href: '/track-order' },
];

export default function AccountLayout({ children, title, description, cartCount }: PropsWithChildren<{ title: string; description?: string; cartCount?: number }>) {
  const { url } = usePage();
  return (
    <PublicLayout cartCount={cartCount}>
      <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div className="mb-6">
          <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Account</p>
          <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)]">{title}</h1>
          {description && <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">{description}</p>}
        </div>
        <div className="grid gap-6 lg:grid-cols-[260px_1fr]">
          <aside className="rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-4 shadow-[var(--shadow-sm)]">
            <div className="mb-4 flex items-center gap-3 px-2">
              <div className="flex h-11 w-11 items-center justify-center rounded-full bg-[var(--color-brand-100)] font-bold text-[var(--color-brand-700)]">AO</div>
              <div>
                <p className="text-sm font-semibold text-[var(--color-text-primary)]">Amina Ogunleye</p>
                <p className="text-xs text-[var(--color-text-muted)]">Ibadan, Nigeria</p>
              </div>
            </div>
            <nav className="space-y-1">
              {accountNav.map((item) => {
                const active = url === item.href || (item.href !== '/account' && url.startsWith(item.href));
                return (
                  <Link key={item.href} href={item.href} className={`block rounded-[10px] px-3 py-2.5 text-sm font-medium ${active ? 'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]' : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] hover:text-[var(--color-text-primary)]'}`}>
                    {item.label}
                  </Link>
                );
              })}
            </nav>
          </aside>
          <div>{children}</div>
        </div>
      </section>
    </PublicLayout>
  );
}
