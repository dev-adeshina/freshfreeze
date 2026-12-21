import { useId, useState, type KeyboardEvent, type ReactNode } from 'react';

export interface TabItem {
  key: string;
  label: string;
  content: ReactNode;
  disabled?: boolean;
}

export interface TabsProps {
  tabs: TabItem[];
  defaultKey?: string;
  /** Controlled active key. */
  activeKey?: string;
  onChange?: (key: string) => void;
  className?: string;
}

/**
 * Tabs switch between related views in the same context.
 * Keyboard: ArrowLeft/ArrowRight move focus/selection, Home/End jump.
 */
export function Tabs({ tabs, defaultKey, activeKey, onChange, className = '' }: TabsProps) {
  const uid = useId();
  const [internal, setInternal] = useState(defaultKey ?? tabs[0]?.key);
  const current = activeKey ?? internal;
  const enabledTabs = tabs.filter((t) => !t.disabled);

  function select(key: string) {
    if (activeKey === undefined) setInternal(key);
    onChange?.(key);
  }

  function onKeyDown(e: KeyboardEvent<HTMLButtonElement>) {
    const currentIndex = enabledTabs.findIndex((t) => t.key === current);
    if (currentIndex < 0) return;
    let nextIndex = currentIndex;
    if (e.key === 'ArrowRight') nextIndex = (currentIndex + 1) % enabledTabs.length;
    else if (e.key === 'ArrowLeft') nextIndex = (currentIndex - 1 + enabledTabs.length) % enabledTabs.length;
    else if (e.key === 'Home') nextIndex = 0;
    else if (e.key === 'End') nextIndex = enabledTabs.length - 1;
    else return;
    e.preventDefault();
    const next = enabledTabs[nextIndex];
    select(next.key);
    document.getElementById(`${uid}-tab-${next.key}`)?.focus();
  }

  return (
    <div className={className}>
      <div role="tablist" aria-label="Tabs" className="flex flex-wrap gap-2 border-b border-[var(--color-border)] pb-2">
        {tabs.map((tab) => {
          const selected = tab.key === current;
          return (
            <button
              key={tab.key}
              id={`${uid}-tab-${tab.key}`}
              role="tab"
              type="button"
              aria-selected={selected}
              aria-controls={`${uid}-panel-${tab.key}`}
              tabIndex={selected ? 0 : -1}
              disabled={tab.disabled}
              onClick={() => select(tab.key)}
              onKeyDown={onKeyDown}
              className={[
                'rounded-full px-4 py-2 text-sm font-medium transition',
                'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)] focus-visible:ring-offset-2',
                'disabled:cursor-not-allowed disabled:opacity-50',
                selected
                  ? 'bg-[var(--color-brand-600)] text-white'
                  : 'bg-[var(--color-surface-soft)] text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]',
              ].join(' ')}
            >
              {tab.label}
            </button>
          );
        })}
      </div>
      {tabs.map((tab) => {
        const selected = tab.key === current;
        return (
          <div
            key={tab.key}
            id={`${uid}-panel-${tab.key}`}
            role="tabpanel"
            aria-labelledby={`${uid}-tab-${tab.key}`}
            hidden={!selected}
            tabIndex={0}
            className="pt-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)] rounded-[8px]"
          >
            {selected && tab.content}
          </div>
        );
      })}
    </div>
  );
}
