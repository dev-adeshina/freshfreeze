import type { HTMLAttributes, ReactNode } from 'react';

export type Tone = 'neutral' | 'info' | 'success' | 'warning' | 'danger' | 'brand' | 'ice';

const toneClasses: Record<Tone, string> = {
  neutral: 'bg-[var(--color-neutral-bg)] text-[var(--color-neutral)]',
  info: 'bg-[var(--color-info-bg)] text-[var(--color-info)]',
  success: 'bg-[var(--color-success-bg)] text-[var(--color-success)]',
  warning: 'bg-[var(--color-warning-bg)] text-[var(--color-warning)]',
  danger: 'bg-[var(--color-danger-bg)] text-[var(--color-danger)]',
  brand: 'bg-[var(--color-brand-100)] text-[var(--color-brand-800)]',
  ice: 'bg-[var(--color-ice-100)] text-[var(--color-ice-700)]',
};

export interface BadgeProps extends HTMLAttributes<HTMLSpanElement> {
  tone?: Tone;
  /** Visual dot prefix. */
  dot?: boolean;
}

/** Small status/label pill. Use for statuses, counts, tags. */
export function Badge({ tone = 'neutral', dot = false, className = '', children, ...props }: BadgeProps) {
  return (
    <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ${toneClasses[tone]} ${className}`} {...props}>
      {dot && <span className="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true" />}
      {children}
    </span>
  );
}

export interface StatusIndicatorProps {
  tone?: Tone;
  label: string;
  className?: string;
}

/** Compact status with dot + label (for tables/lists). */
export function StatusIndicator({ tone = 'neutral', label, className = '' }: StatusIndicatorProps) {
  const dotTone: Record<Tone, string> = {
    neutral: 'bg-[var(--color-neutral)]',
    info: 'bg-[var(--color-info)]',
    success: 'bg-[var(--color-success)]',
    warning: 'bg-[var(--color-warning)]',
    danger: 'bg-[var(--color-danger)]',
    brand: 'bg-[var(--color-brand-600)]',
    ice: 'bg-[var(--color-ice-500)]',
  };
  return (
    <span className={`inline-flex items-center gap-2 text-sm text-[var(--color-text-secondary)] ${className}`}>
      <span className={`h-2 w-2 rounded-full ${dotTone[tone]}`} aria-hidden="true" />
      {label}
    </span>
  );
}

export interface CardProps extends HTMLAttributes<HTMLDivElement> {
  /** Adds hover elevation. */
  interactive?: boolean;
  /** Padding size. */
  padding?: 'none' | 'sm' | 'md' | 'lg';
}

const paddings = { none: '', sm: 'p-4', md: 'p-5 sm:p-6', lg: 'p-6 sm:p-8' };

/** Surface container for grouped content. */
export function Card({ interactive = false, padding = 'md', className = '', children, ...props }: CardProps) {
  return (
    <div
      className={[
        'rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-sm)]',
        interactive ? 'transition hover:-translate-y-0.5 hover:shadow-[var(--shadow-md)]' : '',
        paddings[padding],
        className,
      ].join(' ')}
      {...props}
    >
      {children}
    </div>
  );
}

export interface AlertProps {
  tone?: 'info' | 'success' | 'warning' | 'danger';
  title?: string;
  children: ReactNode;
  onDismiss?: () => void;
  className?: string;
}

const alertTones = {
  info: { wrap: 'border-[var(--color-brand-200)] bg-[var(--color-info-bg)] text-[var(--color-text-primary)]', icon: 'text-[var(--color-info)]', label: 'Info' },
  success: { wrap: 'border-[#bfe7d2] bg-[var(--color-success-bg)] text-[var(--color-text-primary)]', icon: 'text-[var(--color-success)]', label: 'Success' },
  warning: { wrap: 'border-[#f3ddb0] bg-[var(--color-warning-bg)] text-[var(--color-text-primary)]', icon: 'text-[var(--color-warning)]', label: 'Warning' },
  danger: { wrap: 'border-[#f2caca] bg-[var(--color-danger-bg)] text-[var(--color-text-primary)]', icon: 'text-[var(--color-danger)]', label: 'Error' },
};

/** Inline feedback message. Use for form/page-level notices. */
export function Alert({ tone = 'info', title, children, onDismiss, className = '' }: AlertProps) {
  const t = alertTones[tone];
  return (
    <div role={tone === 'danger' ? 'alert' : 'status'} className={`flex gap-3 rounded-[var(--radius-md)] border px-4 py-3 ${t.wrap} ${className}`}>
      <span className={`mt-0.5 text-sm font-bold ${t.icon}`} aria-hidden="true">{tone === 'success' ? '✓' : tone === 'danger' ? '!' : tone === 'warning' ? '!' : 'i'}</span>
      <div className="min-w-0 flex-1">
        {title && <p className="text-sm font-semibold">{title}</p>}
        <div className="text-sm text-[var(--color-text-secondary)]">{children}</div>
      </div>
      {onDismiss && (
        <button type="button" onClick={onDismiss} aria-label="Dismiss" className="rounded-[8px] p-1 text-[var(--color-text-muted)] hover:bg-black/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)]">
          ×
        </button>
      )}
    </div>
  );
}

export interface EmptyStateProps {
  icon?: ReactNode;
  title: string;
  description?: string;
  action?: ReactNode;
  className?: string;
}

/** Empty/no-results placeholder. */
export function EmptyState({ icon = '□', title, description, action, className = '' }: EmptyStateProps) {
  return (
    <div className={`rounded-[var(--radius-xl)] border border-dashed border-[var(--color-border-strong)] bg-white px-6 py-10 text-center ${className}`}>
      <div className="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[var(--color-surface-soft)] text-xl text-[var(--color-text-muted)]">{icon}</div>
      <h3 className="text-base font-semibold text-[var(--color-text-primary)]">{title}</h3>
      {description && <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-[var(--color-text-secondary)]">{description}</p>}
      {action && <div className="mt-5 flex justify-center">{action}</div>}
    </div>
  );
}

export function Skeleton({ className = '' }: { className?: string }) {
  return <div aria-hidden="true" className={`skeleton rounded-[8px] ${className}`} />;
}
