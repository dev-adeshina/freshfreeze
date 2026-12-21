import { useEffect } from 'react';
import type { ReactNode } from 'react';

export type ToastTone = 'info' | 'success' | 'warning' | 'danger';

export interface ToastItem {
  id: string;
  title: string;
  description?: ReactNode;
  tone?: ToastTone;
}

export interface ToastViewportProps {
  toasts: ToastItem[];
  onDismiss: (id: string) => void;
  /** Auto-dismiss ms. Set 0 to disable. */
  duration?: number;
}

const toneStyles: Record<ToastTone, string> = {
  info: 'border-[var(--color-brand-200)] bg-white',
  success: 'border-[#bfe7d2] bg-white',
  warning: 'border-[#f3ddb0] bg-white',
  danger: 'border-[#f2caca] bg-white',
};
const dotStyles: Record<ToastTone, string> = {
  info: 'bg-[var(--color-info)]',
  success: 'bg-[var(--color-success)]',
  warning: 'bg-[var(--color-warning)]',
  danger: 'bg-[var(--color-danger)]',
};

/**
 * Toast viewport renders transient notifications. 
 * Use for non-blocking feedback (saved, added to cart). Keep messages short.
 */
export function ToastViewport({ toasts, onDismiss, duration = 3000 }: ToastViewportProps) {
  useEffect(() => {
    if (duration <= 0 || toasts.length === 0) return;
    const timers = toasts.map((t) => window.setTimeout(() => onDismiss(t.id), duration));
    return () => timers.forEach((t) => window.clearTimeout(t));
  }, [toasts, onDismiss, duration]);

  return (
    <div aria-live="polite" aria-label="Notifications" className="pointer-events-none fixed top-4 right-4 z-50 flex w-[min(360px,calc(100vw-2rem))] flex-col gap-3">
      {toasts.map((toast) => {
        const tone = toast.tone ?? 'info';
        return (
          <div key={toast.id} className={`pointer-events-auto rounded-[var(--radius-lg)] border p-4 shadow-[var(--shadow-lg)] ${toneStyles[tone]}`}>
            <div className="flex items-start gap-3">
              <span className={`mt-1.5 h-2 w-2 shrink-0 rounded-full ${dotStyles[tone]}`} aria-hidden="true" />
              <div className="min-w-0 flex-1">
                <p className="text-sm font-semibold text-[var(--color-text-primary)]">{toast.title}</p>
                {toast.description && <div className="mt-1 text-xs text-[var(--color-text-secondary)]">{toast.description}</div>}
              </div>
              <button
                type="button"
                onClick={() => onDismiss(toast.id)}
                aria-label="Dismiss notification"
                className="rounded-[8px] p-1 text-[var(--color-text-muted)] hover:bg-[var(--color-surface-soft)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)]"
              >
                ×
              </button>
            </div>
          </div>
        );
      })}
    </div>
  );
}
