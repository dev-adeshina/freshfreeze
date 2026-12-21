import type { ComponentProps, ReactNode } from 'react';
import { useState } from 'react';
import {
  Alert,
  Button,
  Card,
  EmptyState,
  Skeleton,
} from '../ui-system';

export type AdminPlaceholderState = 'loading' | 'empty' | 'error';
export type AdminPatternKind = 'table' | 'form' | 'detail';

const states: Array<{ value: AdminPlaceholderState; label: string }> = [
  { value: 'loading', label: 'Loading' },
  { value: 'empty', label: 'Empty' },
  { value: 'error', label: 'Error' },
];

/** Presentation-only state switcher used to demonstrate placeholder coverage. */
export function AdminStateSwitcher({ value, onChange }: { value: AdminPlaceholderState; onChange: (state: AdminPlaceholderState) => void }) {
  return (
    <div className="flex flex-wrap items-center gap-1 rounded-[12px] border border-[var(--color-border)] bg-white p-1" aria-label="Preview placeholder state">
      {states.map((state) => (
        <button
          key={state.value}
          type="button"
          onClick={() => onChange(state.value)}
          aria-pressed={value === state.value}
          className={`rounded-[9px] px-3 py-1.5 text-xs font-semibold transition ${
            value === state.value
              ? 'bg-[var(--color-brand-50)] text-[var(--color-brand-700)]'
              : 'text-[var(--color-text-muted)] hover:bg-[var(--color-surface-soft)]'
          }`}
        >
          {state.label}
        </button>
      ))}
    </div>
  );
}

/** Filter area composed from the shared UI system. */
export function AdminFilterBar({ children, actions }: { children: ReactNode; actions?: ReactNode }) {
  return (
    <Card padding="sm" className="mb-5">
      <div className="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div className="grid flex-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">{children}</div>
        {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
      </div>
    </Card>
  );
}

function LoadingPlaceholder({ kind }: { kind: AdminPatternKind }) {
  if (kind === 'form') {
    return (
      <div className="space-y-5" role="status" aria-label="Loading form placeholder">
        <div className="grid gap-4 sm:grid-cols-2">
          <div><Skeleton className="mb-2 h-4 w-24" /><Skeleton className="h-11 w-full" /></div>
          <div><Skeleton className="mb-2 h-4 w-20" /><Skeleton className="h-11 w-full" /></div>
          <div><Skeleton className="mb-2 h-4 w-28" /><Skeleton className="h-11 w-full" /></div>
          <div><Skeleton className="mb-2 h-4 w-16" /><Skeleton className="h-11 w-full" /></div>
        </div>
        <Skeleton className="h-24 w-full" />
        <Skeleton className="h-11 w-40" />
        <span className="sr-only">Loading form</span>
      </div>
    );
  }

  if (kind === 'detail') {
    return (
      <div className="space-y-4" role="status" aria-label="Loading detail placeholder">
        <div className="flex items-center justify-between gap-4">
          <Skeleton className="h-7 w-56" />
          <Skeleton className="h-7 w-24" />
        </div>
        <div className="grid gap-4 sm:grid-cols-3">
          <Skeleton className="h-20 w-full" />
          <Skeleton className="h-20 w-full" />
          <Skeleton className="h-20 w-full" />
        </div>
        <Skeleton className="h-32 w-full" />
        <span className="sr-only">Loading details</span>
      </div>
    );
  }

  return (
    <div className="space-y-3" role="status" aria-label="Loading table placeholder">
      <Skeleton className="h-10 w-full" />
      {[0, 1, 2, 3].map((row) => <Skeleton key={row} className="h-12 w-full" />)}
      <span className="sr-only">Loading table</span>
    </div>
  );
}

/** Shared loading/empty/error presentation for admin table, form and detail pages. */
export function AdminPlaceholderCard({
  kind,
  title,
  description,
  emptyDescription,
  errorDescription,
  initialState = 'empty',
}: {
  kind: AdminPatternKind;
  title: string;
  description?: string;
  emptyDescription?: string;
  errorDescription?: string;
  initialState?: AdminPlaceholderState;
}) {
  const [state, setState] = useState<AdminPlaceholderState>(initialState);
  const defaultEmpty = `${title} will appear here when this area is connected to live data.`;
  const defaultError = `This ${kind} could not be loaded in the prototype. No retry request was sent.`;

  return (
    <Card>
      <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <h2 className="text-base font-semibold text-[var(--color-text-primary)]">{title}</h2>
          {description && <p className="mt-1 text-sm leading-6 text-[var(--color-text-secondary)]">{description}</p>}
        </div>
        <AdminStateSwitcher value={state} onChange={setState} />
      </div>

      {state === 'loading' && <LoadingPlaceholder kind={kind} />}

      {state === 'empty' && (
        <EmptyState
          icon={kind === 'form' ? '✎' : kind === 'detail' ? '◫' : '▤'}
          title={`No ${kind} content yet`}
          description={emptyDescription ?? defaultEmpty}
        />
      )}

      {state === 'error' && (
        <Alert tone="danger" title="Placeholder error state">
          {errorDescription ?? defaultError}
          <div className="mt-3">
            <Button size="sm" variant="secondary" onClick={() => setState('loading')}>Retry preview</Button>
          </div>
        </Alert>
      )}
    </Card>
  );
}

/** Reusable admin table pattern. */
type PlaceholderProps = ComponentProps<typeof AdminPlaceholderCard>;

export function AdminTablePattern(props: Omit<PlaceholderProps, 'kind'>) {
  return <AdminPlaceholderCard kind="table" {...props} />;
}

/** Reusable admin form pattern. */
export function AdminFormPattern(props: Omit<PlaceholderProps, 'kind'>) {
  return <AdminPlaceholderCard kind="form" {...props} />;
}

/** Reusable admin detail-page pattern. */
export function AdminDetailPattern(props: Omit<PlaceholderProps, 'kind'>) {
  return <AdminPlaceholderCard kind="detail" {...props} />;
}
