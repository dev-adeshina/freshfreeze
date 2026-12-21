import { Form, Head } from '@inertiajs/react';
import { Alert, Button, Card, TextInput } from '../../components/ui-system';
import AdminAuthLayout from '../../layouts/AdminAuthLayout';

export default function ResetPassword({ token, email }: { token: string; email?: string }) {
  return (
    <>
      <Head title="Set new staff password" />
      <AdminAuthLayout>
        <Card padding="lg" className="shadow-[var(--shadow-md)]">
          <div>
            <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Staff access</p>
            <h1 className="mt-2 font-[family-name:var(--font-heading)] text-2xl font-bold tracking-tight text-[var(--color-text-primary)]">Choose a new password</h1>
          </div>

          <Form action="/admin/reset-password" method="post" className="mt-7 space-y-5">
            {({ errors, processing }) => (
              <>
                <input type="hidden" name="token" value={token} />
                <TextInput label="Email address" name="email" type="email" defaultValue={email} autoComplete="username" required error={errors.email} />
                <TextInput label="New password" name="password" type="password" autoComplete="new-password" required error={errors.password} />
                <TextInput label="Confirm password" name="password_confirmation" type="password" autoComplete="new-password" required />
                {Object.keys(errors).length > 0 && <Alert tone="danger">Unable to reset password. Check the form and try again.</Alert>}
                <Button type="submit" fullWidth size="lg" disabled={processing}>{processing ? 'Saving…' : 'Reset password'}</Button>
              </>
            )}
          </Form>
        </Card>
      </AdminAuthLayout>
    </>
  );
}
