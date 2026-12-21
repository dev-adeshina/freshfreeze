import { useEffect, useRef, useState, type ReactNode } from 'react';

export interface DropdownItem {
  key: string;
  label: string;
  onSelect?: () => void;
  disabled?: boolean;
  tone?: 'default' | 'danger';
}

export interface DropdownProps {
  /** Trigger button label/content. */
  label: ReactNode;
  items: DropdownItem[];
  align?: 'left' | 'right';
  className?: string;
}

/**
 * Dropdown menu for contextual actions.
 * Keyboard: Enter/Space/ArrowDown opens, Escape closes, ArrowUp/Down moves items, Enter selects.
 */
export function Dropdown({ label, items, align = 'left', className = '' }: DropdownProps) {
  const [open, setOpen] = useState(false);
  const rootRef = useRef<HTMLDivElement>(null);
  const itemRefs = useRef<Array<HTMLButtonElement | null>>([]);

  useEffect(() => {
    if (!open) return;
    const onDoc = (e: MouseEvent) => {
      if (!rootRef.current?.contains(e.target as Node)) setOpen(false);
    };
    document.addEventListener('mousedown', onDoc);
    return () => document.removeEventListener('mousedown', onDoc);
  }, [open]);

  function openAndFocus(index = 0) {
    setOpen(true);
    requestAnimationFrame(() => itemRefs.current[index]?.focus());
  }

  function onTriggerKeyDown(e: React.KeyboardEvent<HTMLButtonElement>) {
    if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      openAndFocus(0);
    }
  }

  function onMenuKeyDown(e: React.KeyboardEvent<HTMLDivElement>) {
    const enabled = items.map((it, i) => ({ it, i })).filter((x) => !x.it.disabled);
    const current = itemRefs.current.findIndex((el) => el === document.activeElement);
    const currentEnabledIndex = enabled.findIndex((x) => x.i === current);
    if (e.key === 'Escape') {
      e.preventDefault();
      setOpen(false);
      (rootRef.current?.querySelector('[data-trigger="true"]') as HTMLButtonElement | null)?.focus();
    } else if (e.key === 'ArrowDown') {
      e.preventDefault();
      const next = enabled[(Math.max(0, currentEnabledIndex) + 1) % enabled.length];
      if (next) itemRefs.current[next.i]?.focus();
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      const next = enabled[(currentEnabledIndex <= 0 ? enabled.length - 1 : currentEnabledIndex - 1)];
      if (next) itemRefs.current[next.i]?.focus();
    } else if (e.key === 'Home') {
      e.preventDefault();
      const first = enabled[0];
      if (first) itemRefs.current[first.i]?.focus();
    } else if (e.key === 'End') {
      e.preventDefault();
      const last = enabled[enabled.length - 1];
      if (last) itemRefs.current[last.i]?.focus();
    }
  }

  return (
    <div ref={rootRef} className={`relative inline-block ${className}`}>
      <button
        type="button"
        data-trigger="true"
        aria-haspopup="menu"
        aria-expanded={open}
        onClick={() => (open ? setOpen(false) : openAndFocus(0))}
        onKeyDown={onTriggerKeyDown}
        className="inline-flex items-center gap-2 rounded-[10px] border border-[var(--color-border-strong)] bg-white px-4 py-2.5 text-sm font-medium text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)] focus-visible:ring-offset-2"
      >
        {label}
        <span aria-hidden="true" className="text-[var(--color-text-muted)]">▾</span>
      </button>
      {open && (
        <div
          role="menu"
          onKeyDown={onMenuKeyDown}
          className={`absolute z-20 mt-2 min-w-48 rounded-[14px] border border-[var(--color-border)] bg-white p-1.5 shadow-[var(--shadow-lg)] ${align === 'right' ? 'right-0' : 'left-0'}`}
        >
          {items.map((item, index) => (
            <button
              key={item.key}
              ref={(el) => { itemRefs.current[index] = el; }}
              role="menuitem"
              type="button"
              disabled={item.disabled}
              onClick={() => {
                if (item.disabled) return;
                item.onSelect?.();
                setOpen(false);
                (rootRef.current?.querySelector('[data-trigger="true"]') as HTMLButtonElement | null)?.focus();
              }}
              className={[
                'flex w-full items-center rounded-[10px] px-3 py-2.5 text-left text-sm transition',
                'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)]',
                'disabled:cursor-not-allowed disabled:opacity-50',
                item.tone === 'danger'
                  ? 'text-[var(--color-danger)] hover:bg-[var(--color-danger-bg)]'
                  : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] hover:text-[var(--color-text-primary)]',
              ].join(' ')}
            >
              {item.label}
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
