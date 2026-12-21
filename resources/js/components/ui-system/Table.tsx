import type { HTMLAttributes, TableHTMLAttributes, TdHTMLAttributes, ThHTMLAttributes } from 'react';

export interface TableProps extends TableHTMLAttributes<HTMLTableElement> {
  /** Wraps table for horizontal scroll on small screens. */
  responsive?: boolean;
}

/** Data table wrapper. Use with TableHead/TableBody/TableRow/TableCell. */
export function Table({ responsive = true, className = '', children, ...props }: TableProps) {
  const table = (
    <table className={`w-full min-w-[560px] text-left text-sm ${className}`} {...props}>
      {children}
    </table>
  );
  if (!responsive) return table;
  return <div className="overflow-x-auto">{table}</div>;
}

export function TableHead({ className = '', ...props }: HTMLAttributes<HTMLTableSectionElement>) {
  return <thead className={`border-b border-[var(--color-border)] text-[var(--color-text-muted)] ${className}`} {...props} />;
}
export function TableBody({ className = '', ...props }: HTMLAttributes<HTMLTableSectionElement>) {
  return <tbody className={className} {...props} />;
}
export function TableRow({ className = '', ...props }: HTMLAttributes<HTMLTableRowElement>) {
  return <tr className={`border-b border-[var(--color-border-light)] last:border-0 hover:bg-[var(--color-surface-soft)]/60 ${className}`} {...props} />;
}
export function TableHeaderCell({ className = '', ...props }: ThHTMLAttributes<HTMLTableCellElement>) {
  return <th className={`px-3 py-3 text-xs font-semibold tracking-wide uppercase ${className}`} {...props} />;
}
export function TableCell({ className = '', ...props }: TdHTMLAttributes<HTMLTableCellElement>) {
  return <td className={`px-3 py-3 text-[var(--color-text-secondary)] ${className}`} {...props} />;
}
