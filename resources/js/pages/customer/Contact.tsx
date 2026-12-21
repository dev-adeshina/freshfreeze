import { useState } from 'react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Alert, Button, Card, TextInput, Textarea } from '../../components/ui-system';

export default function Contact() {
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [message, setMessage] = useState('');
  const [sent, setSent] = useState(false);

  return (
    <CustomerLayout title="Contact us" description="Have a question or need help with an order? Send us a message (mock form).">
      <div className="grid gap-6 lg:grid-cols-[1fr_360px]">
        <Card>
          <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Send a message</h2>
          <div className="mt-4 space-y-4">
            <TextInput label="Name" value={name} onChange={(e) => { setName(e.target.value); setSent(false); }} placeholder="Your name" />
            <TextInput label="Phone number" value={phone} onChange={(e) => { setPhone(e.target.value); setSent(false); }} placeholder="080..." />
            <Textarea label="Message" value={message} onChange={(e) => { setMessage(e.target.value); setSent(false); }} rows={5} placeholder="How can we help?" />
            {sent && <Alert tone="success">Message captured locally (mock). No message was sent.</Alert>}
            <Button onClick={() => setSent(true)} disabled={!name.trim() || !message.trim()}>Send message</Button>
          </div>
        </Card>

        <Card>
          <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Contact details</h2>
          <dl className="mt-4 space-y-4 text-sm">
            <div><dt className="text-[var(--color-text-muted)]">Phone</dt><dd className="mt-1 font-medium text-[var(--color-text-primary)]">+234 800 000 0000</dd></div>
            <div><dt className="text-[var(--color-text-muted)]">WhatsApp</dt><dd className="mt-1 font-medium text-[var(--color-text-primary)]">+234 800 000 0000</dd></div>
            <div><dt className="text-[var(--color-text-muted)]">Address</dt><dd className="mt-1 font-medium text-[var(--color-text-primary)]">Ibadan, Oyo State, Nigeria</dd></div>
            <div><dt className="text-[var(--color-text-muted)]">Hours</dt><dd className="mt-1 font-medium text-[var(--color-text-primary)]">Mon–Sat, 8:00am–6:00pm</dd></div>
          </dl>
        </Card>
      </div>
    </CustomerLayout>
  );
}
