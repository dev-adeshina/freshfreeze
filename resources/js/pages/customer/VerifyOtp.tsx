import { Form, Head, Link } from '@inertiajs/react';
import { Alert, Button, Card, TextInput } from '../../components/ui-system';
import PublicLayout from '../../layouts/PublicLayout';

export default function VerifyOtp({ phone, status }: { phone: string; status?: string }) {
  return (
    <PublicLayout>
      <Head title="Verify code" />
      <div className="mx-auto max-w-lg px-4 py-14 sm:px-6">
        <Card padding="lg" className="shadow-[var(--shadow-md)]">
          <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Customer access</p>
          <h1 className="mt-2 font-[family-name:var(--font-heading)] text-2xl font-bold tracking-tight text-[var(--color-text-primary)]">Enter verification code</h1>
          <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">Code sent to <span className="font-medium text-[var(--color-text-primary)]">{phone}</span>.</p>
          {status && <div className="mt-4"><Alert tone="info">{status}</Alert></div>}
          <Form action="/customer/login/verify" method="post" className="mt-6 space-y-5">
            {({ errors, processing }) => (
              <>
                <input type="hidden" name="phone" value={phone} />
                <TextInput label="6-digit code" name="code" inputMode="numeric" autoComplete="one-time-code" required error={errors.code ?? errors.phone} />
                <Button type="submit" fullWidth disabled={processing}>{processing ? 'Verifying…' : 'Verify and sign in'}</Button>
              </>
            )}
          </Form>
          <p className="mt-6 text-center text-sm"><Link href="/customer/login" className="font-medium text-[var(--color-brand-700)] hover:underline">Use a different phone number</Link></p>
        </Card>
      </div>
    </PublicLayout>
  );
}
