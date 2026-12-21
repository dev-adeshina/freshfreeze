import { Form, Head, Link } from '@inertiajs/react';
import { Alert, Button, Card, TextInput } from '../../components/ui-system';
import AdminAuthLayout from '../../layouts/AdminAuthLayout';

export default function ForgotPassword({ status }: { status?: string }) {
  return (
    <>
      <Head title="Staff password reset" />
      <AdminAuthLayout>
        <Card padding="lg" className="shadow-[var(--shadow-md)]">
          <div>
            <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Staff access</p>
            <h1 className="mt-2 font-[family-name:var(--font-heading)] text-2xl font-bold tracking-tight text-[var(--color-text-primary)]">Reset your password</h1>
            <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">Enter your staff email and we’ll send a reset link if the account is eligible.</p>
          </div>

          {status && <div className="mt-5"><Alert tone="success">{status}</Alert></div>}

          <Form action="/admin/forgot-password" method="post" className="mt-7 space-y-5">
            {({ errors, processing }) => (
              <>
                <TextInput label="Email address" name="email" type="email" placeholder="staff@freshfreeze.ng" autoComplete="username" required error={errors.email} />
                <Button type="submit" fullWidth size="lg" disabled={processing}>{processing ? 'Sending link…' : 'Send reset link'}</Button>
              </>
            )}
          </Form>

          <p className="mt-6 text-center text-sm"><Link href="/admin/login" className="font-medium text-[var(--color-brand-700)] hover:underline">Back to sign in</Link></p>
        </Card>
      </AdminAuthLayout>
    </>
  );
}
