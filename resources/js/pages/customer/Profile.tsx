import { useState } from 'react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Alert, Button, Card, TextInput, Textarea } from '../../components/ui-system';

export default function Profile() {
  const [name, setName] = useState('Amina Ogunleye');
  const [phone, setPhone] = useState('0803 000 0000');
  const [email, setEmail] = useState('amina@example.com');
  const [address, setAddress] = useState('Bodija, Ibadan');
  const [saved, setSaved] = useState(false);

  return (
    <CustomerLayout title="My profile" description="Manage your account details. This is a local/mock form (no backend save)." variant="account">
      <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
        <Card>
          <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Personal information</h2>
          <div className="mt-4 grid gap-4 sm:grid-cols-2">
            <TextInput label="Full name" value={name} onChange={(e) => { setName(e.target.value); setSaved(false); }} />
            <TextInput label="Phone number" value={phone} onChange={(e) => { setPhone(e.target.value); setSaved(false); }} />
            <div className="sm:col-span-2">
              <TextInput label="Email address" type="email" value={email} onChange={(e) => { setEmail(e.target.value); setSaved(false); }} />
            </div>
            <div className="sm:col-span-2">
              <Textarea label="Default delivery address" value={address} onChange={(e) => { setAddress(e.target.value); setSaved(false); }} rows={3} />
            </div>
          </div>
          {saved && <div className="mt-4"><Alert tone="success">Profile changes saved locally (mock).</Alert></div>}
          <div className="mt-5">
            <Button onClick={() => setSaved(true)}>Save changes</Button>
          </div>
        </Card>

        <Card>
          <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Account</h2>
          <dl className="mt-4 space-y-3 text-sm">
            <div><dt className="text-[var(--color-text-muted)]">Account type</dt><dd className="font-medium text-[var(--color-text-primary)]">Customer</dd></div>
            <div><dt className="text-[var(--color-text-muted)]">Area</dt><dd className="font-medium text-[var(--color-text-primary)]">Ibadan</dd></div>
            <div><dt className="text-[var(--color-text-muted)]">Status</dt><dd className="font-medium text-[var(--color-success)]">Active (mock)</dd></div>
          </dl>
          <p className="mt-4 text-xs leading-5 text-[var(--color-text-muted)]">Authentication and real profile persistence are out of scope for this unit.</p>
        </Card>
      </div>
    </CustomerLayout>
  );
}
