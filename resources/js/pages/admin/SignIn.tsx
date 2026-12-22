import { Form, Head, Link } from '@inertiajs/react';
import { Alert, Button, Card, Checkbox, TextInput } from '../../components/ui-system';
import AdminAuthLayout from '../../layouts/AdminAuthLayout';

interface DevLogin {
  email: string;
  password: string;
}

export default function AdminSignIn({ devLogin }: { devLogin?: DevLogin | null }) {
  return (
    <>
      <Head title="Admin sign in" />
      <AdminAuthLayout>
        <Card padding="lg" className="shadow-[var(--shadow-md)]">
          <div>
            <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Staff access</p>
            <h1 className="mt-2 font-[family-name:var(--font-heading)] text-2xl font-bold tracking-tight text-[var(--color-text-primary)]">Sign in to admin</h1>
            <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">Use your staff email and password. Customer access uses a separate sign-in flow.</p>
          </div>

          {devLogin && (
            <div className="mt-4">
              <Alert tone="info" title="Local development login">
                Email <strong>{devLogin.email}</strong> · Password <strong>{devLogin.password}</strong> (local only)
              </Alert>
            </div>
          )}

          <Form action="/admin/login" method="post" className="mt-7 space-y-5">
            {({ errors, processing }) => (
              <>
                <TextInput label="Email address" name="email" type="email" placeholder="staff@freshfreeze.ng" autoComplete="username" required error={errors.email} />
                <TextInput label="Password" name="password" type="password" placeholder="••••••••" autoComplete="current-password" required error={errors.password} />
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                  <Checkbox name="remember" label="Remember this device" value="1" />
                  <Link href="/" className="text-sm font-medium text-[var(--color-brand-700)] hover:underline">Back to storefront</Link>
                </div>

                {Object.keys(errors).length > 0 && (
                  <Alert tone="danger" title="Sign-in failed">
                    Check your credentials and try again.
                  </Alert>
                )}

                <Button type="submit" fullWidth size="lg" disabled={processing}>
                  {processing ? 'Signing in…' : 'Sign in'}
                </Button>
              </>
            )}
          </Form>

          <p className="mt-6 text-center text-xs text-[var(--color-text-muted)]">Staff access is restricted and audited.</p>
        </Card>
      </AdminAuthLayout>
    </>
  );
}
