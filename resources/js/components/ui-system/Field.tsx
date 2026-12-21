import type { InputHTMLAttributes, ReactNode, SelectHTMLAttributes, TextareaHTMLAttributes } from 'react';

interface FieldBaseProps {
  label?: string;
  hint?: string;
  error?: string;
  required?: boolean;
  className?: string;
}

function LabelRow({ label, required, htmlFor, hint }: { label?: string; required?: boolean; htmlFor?: string; hint?: string }) {
  if (!label && !hint) return null;
  return (
    <div className="mb-1.5 flex items-center justify-between gap-2">
      {label ? (
        <label htmlFor={htmlFor} className="text-sm font-medium text-[var(--color-text-primary)]">
          {label} {required && <span className="text-[var(--color-danger)]">*</span>}
        </label>
      ) : <span />}
      {hint && <span className="text-xs text-[var(--color-text-muted)]">{hint}</span>}
    </div>
  );
}

function Message({ error }: { error?: string }) {
  if (!error) return null;
  return <p className="mt-1.5 text-xs text-[var(--color-danger)]">{error}</p>;
}

export interface TextInputProps extends FieldBaseProps, Omit<InputHTMLAttributes<HTMLInputElement>, 'size'> {
  /** Leading adornment/icon. */
  leading?: ReactNode;
  /** Trailing adornment/icon. */
  trailing?: ReactNode;
}

/** Text input for forms. Supports labels, hints, errors, leading/trailing adornments. */
export function TextInput({ label, hint, error, required, className = '', id, leading, trailing, disabled, ...props }: TextInputProps) {
  const inputId = id ?? props.name;
  return (
    <div className={className}>
      <LabelRow label={label} required={required} htmlFor={inputId} hint={hint} />
      <div className="relative">
        {leading && <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-[var(--color-text-muted)]">{leading}</span>}
        <input
          id={inputId}
          disabled={disabled}
          aria-invalid={!!error}
          className={[
            'w-full rounded-[10px] border bg-white px-3 py-2.5 text-sm text-[var(--color-text-primary)] outline-none transition',
            'placeholder:text-[var(--color-text-muted)]',
            'focus:border-[var(--color-border-focus)] focus:ring-2 focus:ring-[var(--color-brand-100)]',
            'disabled:cursor-not-allowed disabled:bg-[var(--color-neutral-bg)] disabled:text-[var(--color-text-disabled)]',
            error ? 'border-[var(--color-danger)] focus:ring-[var(--color-danger-bg)]' : 'border-[var(--color-border)]',
            leading ? 'pl-9' : '',
            trailing ? 'pr-9' : '',
          ].join(' ')}
          {...props}
        />
        {trailing && <span className="absolute top-1/2 right-3 -translate-y-1/2 text-[var(--color-text-muted)]">{trailing}</span>}
      </div>
      <Message error={error} />
    </div>
  );
}

export interface TextareaProps extends FieldBaseProps, TextareaHTMLAttributes<HTMLTextAreaElement> {}

/** Multi-line text input. */
export function Textarea({ label, hint, error, required, className = '', id, disabled, ...props }: TextareaProps) {
  const inputId = id ?? props.name;
  return (
    <div className={className}>
      <LabelRow label={label} required={required} htmlFor={inputId} hint={hint} />
      <textarea
        id={inputId}
        disabled={disabled}
        aria-invalid={!!error}
        className={[
          'w-full rounded-[10px] border bg-white px-3 py-2.5 text-sm text-[var(--color-text-primary)] outline-none transition',
          'placeholder:text-[var(--color-text-muted)] focus:border-[var(--color-border-focus)] focus:ring-2 focus:ring-[var(--color-brand-100)]',
          'disabled:cursor-not-allowed disabled:bg-[var(--color-neutral-bg)] disabled:text-[var(--color-text-disabled)]',
          error ? 'border-[var(--color-danger)] focus:ring-[var(--color-danger-bg)]' : 'border-[var(--color-border)]',
        ].join(' ')}
        {...props}
      />
      <Message error={error} />
    </div>
  );
}

export interface SelectProps extends FieldBaseProps, SelectHTMLAttributes<HTMLSelectElement> {
  options: Array<{ label: string; value: string; disabled?: boolean }>;
  placeholder?: string;
}

/** Native select styled to match the system. */
export function Select({ label, hint, error, required, className = '', id, options, placeholder, disabled, ...props }: SelectProps) {
  const inputId = id ?? props.name;
  return (
    <div className={className}>
      <LabelRow label={label} required={required} htmlFor={inputId} hint={hint} />
      <select
        id={inputId}
        disabled={disabled}
        aria-invalid={!!error}
        className={[
          'w-full rounded-[10px] border bg-white px-3 py-2.5 text-sm text-[var(--color-text-primary)] outline-none transition',
          'focus:border-[var(--color-border-focus)] focus:ring-2 focus:ring-[var(--color-brand-100)]',
          'disabled:cursor-not-allowed disabled:bg-[var(--color-neutral-bg)] disabled:text-[var(--color-text-disabled)]',
          error ? 'border-[var(--color-danger)]' : 'border-[var(--color-border)]',
        ].join(' ')}
        {...props}
      >
        {placeholder && <option value="">{placeholder}</option>}
        {options.map((opt) => (
          <option key={opt.value} value={opt.value} disabled={opt.disabled}>
            {opt.label}
          </option>
        ))}
      </select>
      <Message error={error} />
    </div>
  );
}
