import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';

export default function AdminAuthLayout({ children }: PropsWithChildren) {
  return (
    <div className="grid min-h-screen bg-[var(--color-background)] lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
      <div className="hidden flex-col justify-between bg-[linear-gradient(160deg,#0D5FC7_0%,#1E7BDD_55%,#59B7F2_100%)] p-12 text-white lg:flex">
        <div className="flex items-center gap-3">
          <div className="flex h-11 w-11 items-center justify-center rounded-[14px] bg-white/15 text-sm font-bold ring-1 ring-white/30">FF</div>
          <div>
            <p className="font-[family-name:var(--font-heading)] text-base font-extrabold tracking-tight">FRESH FREEZE</p>
            <p className="text-xs text-white/70">Admin workspace</p>
          </div>
        </div>
        <div className="max-w-md">
          <p className="text-xs font-semibold tracking-[0.18em] text-white/70 uppercase">Operations overview</p>
          <h1 className="mt-3 font-[family-name:var(--font-heading)] text-4xl font-bold leading-tight tracking-tight">Manage products, stock and orders from one place.</h1>
          <p className="mt-5 text-sm leading-7 text-white/80">This foundation demonstrates the sign-in presentation and admin shell. No staff account is created and no authentication is performed.</p>
        </div>
        <p className="text-xs text-white/60">Ibadan, Nigeria • Frozen food commerce</p>
      </div>

      <div className="flex min-h-screen flex-col px-4 py-6 sm:px-8 lg:px-12">
        <div className="flex items-center justify-between gap-4">
          <div className="flex items-center gap-2 lg:hidden">
            <div className="flex h-9 w-9 items-center justify-center rounded-[12px] bg-[var(--color-brand-600)] text-xs font-bold text-white">FF</div>
            <span className="font-[family-name:var(--font-heading)] text-sm font-extrabold text-[var(--color-brand-900)]">FRESH FREEZE</span>
          </div>
          <Link href="/" className="text-sm font-medium text-[var(--color-text-secondary)] hover:text-[var(--color-brand-700)]">Back to store</Link>
        </div>
        <div className="flex flex-1 items-center justify-center py-10">
          <div className="w-full max-w-md">{children}</div>
        </div>
        <p className="text-center text-xs text-[var(--color-text-muted)]">Sign-in presentation only. Staff permissions are not assumed.</p>
      </div>
    </div>
  );
}
