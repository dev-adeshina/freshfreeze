import { Form, Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import {
  store as storeAddress,
  update as updateAddress,
  destroy as deleteAddress,
  setDefault as setDefaultAddress,
} from '@/actions/App/Http/Controllers/Customer/CustomerAddressController';
import { update as updateProfile } from '@/actions/App/Http/Controllers/Customer/CustomerProfileController';
import AccountLayout from '../../layouts/AccountLayout';
import { Alert, Badge, Button, Card, EmptyState, Select, TextInput, Textarea } from '../../components/ui-system';

interface CustomerProfile {
  id: number;
  name: string | null;
  phone: string | null;
  phone_verified_at: string | null;
  email: string | null;
  email_verified_at: string | null;
  default_address_id: number | null;
}

interface CustomerAddress {
  id: number;
  label: string;
  street: string;
  city: string;
  state: string;
  delivery_zone: string;
  landmark: string | null;
  notes: string | null;
  is_default: boolean;
  updated_at: string | null;
}

interface PageProps {
  [key: string]: unknown;
  profile: CustomerProfile | null;
  addresses: CustomerAddress[];
  deliveryZones: string[];
  flash?: { status?: string };
}

function GuestProfile() {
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

function AddressFormFields({ deliveryZones, address }: { deliveryZones: string[]; address?: CustomerAddress }) {
  return (
    <div className="grid gap-4 sm:grid-cols-2">
      <TextInput label="Label" name="label" defaultValue={address?.label ?? ''} placeholder="Home, Work…" required />
      <Select label="Delivery zone" name="delivery_zone" defaultValue={address?.delivery_zone ?? ''} required options={deliveryZones.map((zone) => ({ label: zone, value: zone }))} />
      <div className="sm:col-span-2">
        <TextInput label="Street address" name="street" defaultValue={address?.street ?? ''} placeholder="House number, street" required />
      </div>
      <TextInput label="City" name="city" defaultValue={address?.city ?? 'Ibadan'} required />
      <TextInput label="State" name="state" defaultValue={address?.state ?? 'Oyo'} required />
      <TextInput label="Landmark (optional)" name="landmark" defaultValue={address?.landmark ?? ''} placeholder="Nearby junction or bus stop" />
      <div className="sm:col-span-2">
        <Textarea label="Delivery notes (optional)" name="notes" defaultValue={address?.notes ?? ''} rows={2} placeholder="e.g. Call before arrival" />
      </div>
    </div>
  );
}

export default function Profile({ profile, addresses, deliveryZones }: PageProps) {
  const { flash } = usePage<PageProps>().props;
  const [showAddForm, setShowAddForm] = useState(false);
  const [editingAddressId, setEditingAddressId] = useState<number | null>(null);

  if (!profile) {
    return <GuestProfile />;
  }

  return (
    <AccountLayout title="My profile" description="Manage your contact details and saved delivery addresses.">
      <Head title="FRESH FREEZE | Account" />
      <div className="space-y-6">
        {flash?.status && <Alert tone="success">{flash.status}</Alert>}

        <Card>
          <div className="flex flex-wrap items-center gap-2">
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Personal details</h2>
            {profile.phone_verified_at && <Badge tone="success" dot>Phone verified</Badge>}
            {profile.email_verified_at && <Badge tone="info" dot>Email verified</Badge>}
          </div>
          <p className="mt-1 text-sm text-[var(--color-text-muted)]">Your phone number is tied to your WhatsApp sign-in and cannot be changed here.</p>
          <Form {...updateProfile.form()} className="mt-4">
            {({ errors, processing, recentlySuccessful }) => (
              <div className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                  <TextInput label="Full name" name="name" defaultValue={profile.name ?? ''} required error={errors.name} />
                  <TextInput label="Phone (verified)" value={profile.phone ?? ''} disabled readOnly />
                  <div className="sm:col-span-2">
                    <TextInput label="Email (optional)" name="email" type="email" defaultValue={profile.email ?? ''} error={errors.email} />
                  </div>
                </div>
                {recentlySuccessful && <Alert tone="success">Profile saved.</Alert>}
                <Button type="submit" disabled={processing}>{processing ? 'Saving…' : 'Save profile'}</Button>
              </div>
            )}
          </Form>
        </Card>

        <Card>
          <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Saved delivery addresses</h2>
            <Button variant="secondary" onClick={() => { setShowAddForm((open) => !open); setEditingAddressId(null); }}>
              {showAddForm ? 'Cancel' : 'Add address'}
            </Button>
          </div>

          {showAddForm && (
            <div className="mt-5 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface-soft)] p-4 sm:p-5">
              <h3 className="text-sm font-semibold text-[var(--color-text-primary)]">New delivery address</h3>
              <Form {...storeAddress.form()} onSuccess={() => setShowAddForm(false)} className="mt-4">
                {({ errors, processing }) => (
                  <div className="space-y-4">
                    <AddressFormFields deliveryZones={deliveryZones} />
                    <label className="inline-flex items-center gap-2 text-sm text-[var(--color-text-secondary)]">
                      <input type="checkbox" name="is_default" value="1" /> Set as default address
                    </label>
                    {Object.keys(errors).length > 0 && (
                      <Alert tone="danger">Please check the address details and try again.</Alert>
                    )}
                    <Button type="submit" disabled={processing}>{processing ? 'Saving…' : 'Save address'}</Button>
                  </div>
                )}
              </Form>
            </div>
          )}

          <div className="mt-5 space-y-4">
            {addresses.length === 0 ? (
              <EmptyState title="No saved addresses yet" description="Add a delivery address to make checkout faster." />
            ) : addresses.map((address) => (
              <div key={address.id} className="rounded-[var(--radius-lg)] border border-[var(--color-border)] p-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <h3 className="text-sm font-semibold text-[var(--color-text-primary)]">{address.label}</h3>
                    {address.is_default && <Badge tone="brand" dot>Default</Badge>}
                    <Badge tone="ice">{address.delivery_zone}</Badge>
                  </div>
                  <div className="flex flex-wrap gap-2">
                    {!address.is_default && (
                      <Form {...setDefaultAddress.form(address.id)}>
                        {({ processing }) => <Button type="submit" variant="ghost" size="sm" disabled={processing}>Set as default</Button>}
                      </Form>
                    )}
                    <Button variant="ghost" size="sm" onClick={() => { setEditingAddressId(editingAddressId === address.id ? null : address.id); setShowAddForm(false); }}>
                      {editingAddressId === address.id ? 'Cancel edit' : 'Edit'}
                    </Button>
                    <Form {...deleteAddress.form(address.id)}>
                      {({ processing }) => <Button type="submit" variant="ghost" size="sm" disabled={processing}>Delete</Button>}
                    </Form>
                  </div>
                </div>

                {editingAddressId === address.id ? (
                  <Form {...updateAddress.form(address.id)} key={`${address.id}-${address.updated_at ?? ''}`} className="mt-4">
                    {({ errors, processing }) => (
                      <div className="space-y-4">
                        <AddressFormFields deliveryZones={deliveryZones} address={address} />
                        <label className="inline-flex items-center gap-2 text-sm text-[var(--color-text-secondary)]">
                          <input type="checkbox" name="is_default" value="1" defaultChecked={address.is_default} /> Default address
                        </label>
                        {Object.keys(errors).length > 0 && (
                          <Alert tone="danger">{errors.is_default ?? 'Please check the address details and try again.'}</Alert>
                        )}
                        <Button type="submit" disabled={processing}>{processing ? 'Saving…' : 'Save changes'}</Button>
                      </div>
                    )}
                  </Form>
                ) : (
                  <div className="mt-3 text-sm leading-6 text-[var(--color-text-secondary)]">
                    <p>{address.street}, {address.city}, {address.state}</p>
                    {address.landmark && <p className="text-[var(--color-text-muted)]">Landmark: {address.landmark}</p>}
                    {address.notes && <p className="text-[var(--color-text-muted)]">Notes: {address.notes}</p>}
                  </div>
                )}
              </div>
            ))}
          </div>
        </Card>
      </div>
    </AccountLayout>
  );
}
