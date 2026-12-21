import type { ButtonHTMLAttributes, ReactNode } from 'react';

type ButtonVariant = 'primary' | 'secondary' | 'ghost' | 'danger';
type ButtonSize = 'sm' | 'md' | 'lg';

export interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  /** Visual style variant. */
  variant?: ButtonVariant;
  /** Size. */
  size?: ButtonSize;
  /** Shows loading spinner and disables interaction. */
  loading?: boolean;
  /** Optional leading icon. */
  leadingIcon?: ReactNode;
  /** Optional trailing icon. */
  trailingIcon?: ReactNode;
  /** Full width button. */
  fullWidth?: boolean;
}

const variantClasses: Record<ButtonVariant, string> = {
  primary:
    'bg-[var(--color-brand-600)] text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)] active:bg-[var(--color-brand-800)]',
  secondary:
    'border border-[var(--color-border-strong)] bg-white text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]',
  ghost: 'bg-transparent text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)] hover:text-[var(--color-text-primary)]',
  danger: 'bg-[var(--color-danger)] text-white hover:brightness-95 active:brightness-90',
};

const sizeClasses: Record<ButtonSize, string> = {
  sm: 'h-9 px-3 text-xs rounded-[10px]',
  md: 'h-11 px-5 text-sm rounded-[12px]',
  lg: 'h-12 px-6 text-sm rounded-[12px]',
};

/**
 * Primary action control. Use for actions like submit, confirm, add to cart.
 * Variants: primary (main CTA), secondary (supporting), ghost (low emphasis), danger (destructive).
 */
export function Button({
  variant = 'primary',
  size = 'md',
  loading = false,
  leadingIcon,
  trailingIcon,
  fullWidth = false,
  disabled,
  className = '',
  children,
  type = 'button',
  ...props
}: ButtonProps) {
  const isDisabled = disabled || loading;
  return (
    <button
      type={type}
      disabled={isDisabled}
      className={[
        'inline-flex items-center justify-center gap-2 font-semibold transition-colors duration-150',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-border-focus)] focus-visible:ring-offset-2',
        'disabled:cursor-not-allowed disabled:bg-[var(--color-neutral-bg)] disabled:text-[var(--color-text-disabled)] disabled:shadow-none disabled:border-[var(--color-border)]',
        variantClasses[variant],
        sizeClasses[size],
        fullWidth ? 'w-full' : '',
        className,
      ].join(' ')}
      {...props}
    >
      {loading ? (
        <span aria-hidden="true" className="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
      ) : (
        leadingIcon
      )}
      <span>{children}</span>
      {!loading && trailingIcon}
    </button>
  );
}
