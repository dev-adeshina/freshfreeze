import { Button } from './Button';

export interface PaginationProps {
  /** 1-based current page. */
  page: number;
  /** Total pages. */
  totalPages: number;
  onPageChange: (page: number) => void;
  className?: string;
}

/** Pagination for lists/tables. */
export function Pagination({ page, totalPages, onPageChange, className = '' }: PaginationProps) {
  const safeTotal = Math.max(1, totalPages);
  const safePage = Math.min(Math.max(1, page), safeTotal);
  const pages = Array.from({ length: safeTotal }, (_, i) => i + 1)
    .filter((p) => p === 1 || p === safeTotal || Math.abs(p - safePage) <= 1)
    .reduce<number[]>((acc, p) => {
      const last = acc[acc.length - 1];
      if (last && p - last > 1) acc.push(-1);
      acc.push(p);
      return acc;
    }, []);

  return (
    <nav aria-label="Pagination" className={`flex flex-wrap items-center gap-2 ${className}`}>
      <Button variant="secondary" size="sm" disabled={safePage <= 1} onClick={() => onPageChange(safePage - 1)}>
        Previous
      </Button>
      <div className="flex items-center gap-1">
        {pages.map((p, idx) =>
          p === -1 ? (
            <span key={`gap-${idx}`} className="px-2 text-sm text-[var(--color-text-muted)]">…</span>
          ) : (
            <button
              key={p}
              type="button"
              aria-current={p === safePage ? 'page' : undefined}
              onClick={() => onPageChange(p)}
              className={[
                'h-9 min-w-9 rounded-[10px] px-2 text-sm font-medium transition',
                'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)] focus-visible:ring-offset-2',
                p === safePage
                  ? 'bg-[var(--color-brand-600)] text-white'
                  : 'border border-[var(--color-border)] bg-white text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]',
              ].join(' ')}
            >
              {p}
            </button>
          ),
        )}
      </div>
      <Button variant="secondary" size="sm" disabled={safePage >= safeTotal} onClick={() => onPageChange(safePage + 1)}>
        Next
      </Button>
      <span className="ml-2 text-xs text-[var(--color-text-muted)]">Page {safePage} of {safeTotal}</span>
    </nav>
  );
}
