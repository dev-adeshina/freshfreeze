import type { InputHTMLAttributes, ReactNode } from 'react';

export interface CheckboxProps extends Omit<InputHTMLAttributes<HTMLInputElement>, 'type'> {
  label: string;
  description?: string;
}

/** Checkbox for boolean/multi-select choices. */
export function Checkbox({ label, description, className = '', id, disabled, ...props }: CheckboxProps) {
  const inputId = id ?? props.name ?? label;
  return (
    <label htmlFor={inputId} className={`inline-flex items-start gap-3 ${disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'} ${className}`}>
      <input
        id={inputId}
        type="checkbox"
        disabled={disabled}
        className="mt-0.5 h-4 w-4 rounded border-[var(--color-border-strong)] text-[var(--color-brand-600)] accent-[var(--color-brand-600)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)] focus-visible:ring-offset-2"
        {...props}
      />
      <span>
        <span className="block text-sm font-medium text-[var(--color-text-primary)]">{label}</span>
        {description && <span className="block text-xs text-[var(--color-text-secondary)]">{description}</span>}
      </span>
    </label>
  );
}

export interface RadioProps extends Omit<InputHTMLAttributes<HTMLInputElement>, 'type'> {
  label: string;
  description?: string;
}

/** Radio for single-choice groups. Share the same `name` across options. */
export function Radio({ label, description, className = '', id, disabled, ...props }: RadioProps) {
  const inputId = id ?? `${props.name}-${props.value}`;
  return (
    <label htmlFor={inputId} className={`inline-flex items-start gap-3 ${disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'} ${className}`}>
      <input
        id={inputId}
        type="radio"
        disabled={disabled}
        className="mt-0.5 h-4 w-4 border-[var(--color-border-strong)] text-[var(--color-brand-600)] accent-[var(--color-brand-600)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)] focus-visible:ring-offset-2"
        {...props}
      />
      <span>
        <span className="block text-sm font-medium text-[var(--color-text-primary)]">{label}</span>
        {description && <span className="block text-xs text-[var(--color-text-secondary)]">{description}</span>}
      </span>
    </label>
  );
}

export interface ToggleProps {
  id?: string;
  name?: string;
  label: string;
  description?: string;
  checked: boolean;
  onChange: (checked: boolean) => void;
  disabled?: boolean;
  className?: string;
}

/** Toggle switch for on/off settings. */
export function Toggle({ id, name, label, description, checked, onChange, disabled = false, className = '' }: ToggleProps) {
  const inputId = id ?? name ?? label;
  return (
    <div className={`inline-flex items-start gap-3 ${disabled ? 'cursor-not-allowed opacity-60' : ''} ${className}`}>
      <button
        id={inputId}
        type="button"
        role="switch"
        aria-checked={checked}
        aria-label={label}
        disabled={disabled}
        onClick={() => onChange(!checked)}
        className={[
          'relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full border transition-colors',
          'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)] focus-visible:ring-offset-2',
          checked ? 'border-[var(--color-brand-600)] bg-[var(--color-brand-600)]' : 'border-[var(--color-border-strong)] bg-[var(--color-neutral-bg)]',
          disabled ? 'cursor-not-allowed' : 'cursor-pointer',
        ].join(' ')}
      >
        <span className={`inline-block h-4 w-4 transform rounded-full bg-white shadow transition ${checked ? 'translate-x-6' : 'translate-x-1'}`} />
      </button>
      <span className={disabled ? '' : 'cursor-pointer'} onClick={() => { if (!disabled) onChange(!checked); }}>
        <span className="block text-sm font-medium text-[var(--color-text-primary)]">{label}</span>
        {description && <span className="block text-xs text-[var(--color-text-secondary)]">{description}</span>}
      </span>
    </div>
  );
}
