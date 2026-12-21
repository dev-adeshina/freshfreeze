import { Head, Link } from '@inertiajs/react';
import { Alert, Button, Card, Checkbox, TextInput } from '../../components/ui-system';
import AdminAuthLayout from '../../layouts/AdminAuthLayout';

export default function AdminSignIn() {
  return (
    <>
      <Head title="Admin sign in" />
      <AdminAuthLayout>
        <Card padding="lg" className="shadow-[var(--shadow-md)]">
          <div>
            <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Staff access</p>
            <h1 className="mt-2 font-[family-name:var(--font-heading)] text-2xl font-bold tracking-tight text-[var(--color-text-primary)]">Sign in to admin</h1>
            <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">Presentation only. This form does not authenticate anyone.</p>
          </div>

          <form className="mt-7 space-y-5" onSubmit={(event) => event.preventDefault()}>
            <TextInput label="Email address" name="email" type="email" placeholder="staff@freshfreeze.ng" autoComplete="email" required />
            <TextInput label="Password" name="password" type="password" placeholder="••••••••" autoComplete="current-password" required />
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
              <Checkbox name="remember" label="Remember this device" />
              <Link href="/admin" className="text-sm font-medium text-[var(--color-brand-700)] hover:underline">Open admin preview</Link>
            </div>

            <Alert tone="warning" title="No authentication is connected">
              Staff identity, roles and permissions are not checked in this unit. Do not use this screen for real access control.
            </Alert>

            <Button type="submit" fullWidth size="lg">Sign in (presentation only)</Button>
          </form>

          <p className="mt-6 text-center text-xs text-[var(--color-text-muted)]">Customer orders remain available on the <Link href="/" className="font-semibold text-[var(--color-brand-700)]">storefront</Link>.</p>
        </Card>
      </AdminAuthLayout>
    </>
  );
}
