import { Form, Head, Link } from '@inertiajs/react';
import { Alert, Button, Card, TextInput } from '../../components/ui-system';
import PublicLayout from '../../layouts/PublicLayout';

export default function Login({ status }: { status?: string }) {
  return (
    <PublicLayout>
      <Head title="Customer sign in" />
      <div className="mx-auto max-w-lg px-4 py-14 sm:px-6">
        <Card padding="lg" className="shadow-[var(--shadow-md)]">
          <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Customer access</p>
          <h1 className="mt-2 font-[family-name:var(--font-heading)] text-2xl font-bold tracking-tight text-[var(--color-text-primary)]">Sign in with your phone</h1>
          <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">We’ll send a one-time code to your WhatsApp number.</p>
          {status && <div className="mt-4"><Alert tone="success">{status}</Alert></div>}
          <Form action="/customer/login/otp" method="post" className="mt-6 space-y-5">
            {({ errors, processing }) => (
              <>
                <TextInput label="Phone number" name="phone" type="tel" placeholder="+234 801 234 5678" autoComplete="tel" required error={errors.phone} />
                <Button type="submit" fullWidth disabled={processing}>{processing ? 'Sending code…' : 'Send WhatsApp code'}</Button>
              </>
            )}
          </Form>
          <p className="mt-6 text-center text-xs text-[var(--color-text-muted)]">Staff? <Link href="/admin/login" className="font-semibold text-[var(--color-brand-700)]">Use staff sign in</Link>.</p>
        </Card>
      </div>
    </PublicLayout>
  );
}
