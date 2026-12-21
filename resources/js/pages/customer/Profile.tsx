import { Head } from '@inertiajs/react';
import { useState } from 'react';
import AccountLayout from '../../layouts/AccountLayout';
import { Alert, Button, Card, TextInput, Textarea } from '../../components/ui-system';

export default function Profile() {
  const [name, setName] = useState('Amina Ogunleye');
  const [phone, setPhone] = useState('+234 801 234 5678');
  const [email, setEmail] = useState('amina@example.com');
  const [address, setAddress] = useState('12, Awolowo Avenue, Bodija, Ibadan, Oyo State');
  const [saved, setSaved] = useState(false);

  return (
    <AccountLayout title="My profile" description="Mock customer account details (local state only).">
      <Head title="FRESH FREEZE | Account" />
      <div className="space-y-6">
        <Card>
          <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Personal details</h2>
          <div className="mt-4 grid gap-4 sm:grid-cols-2">
            <TextInput label="Full name" value={name} onChange={(e) => { setName(e.target.value); setSaved(false); }} />
            <TextInput label="Phone" value={phone} onChange={(e) => { setPhone(e.target.value); setSaved(false); }} />
            <div className="sm:col-span-2"><TextInput label="Email" type="email" value={email} onChange={(e) => { setEmail(e.target.value); setSaved(false); }} /></div>
            <div className="sm:col-span-2"><Textarea label="Default delivery address" value={address} onChange={(e) => { setAddress(e.target.value); setSaved(false); }} rows={3} /></div>
          </div>
          {saved && <div className="mt-4"><Alert tone="success">Profile saved (mock/local only).</Alert></div>}
          <div className="mt-5"><Button onClick={() => setSaved(true)}>Save changes</Button></div>
        </Card>
        <Card>
          <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Saved address</h2>
          <p className="mt-3 text-sm text-[var(--color-text-secondary)]">{address}</p>
          <p className="mt-1 text-sm text-[var(--color-text-muted)]">Delivery zone: Bodija</p>
        </Card>
      </div>
    </AccountLayout>
  );
}
