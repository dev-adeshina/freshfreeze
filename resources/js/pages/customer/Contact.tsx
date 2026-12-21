import { Head } from '@inertiajs/react';
import { useState } from 'react';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Button, Card, TextInput, Textarea } from '../../components/ui-system';

export default function Contact() {
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [message, setMessage] = useState('');
  const [sent, setSent] = useState(false);

  return (
    <PublicLayout>
      <Head title="FRESH FREEZE | Contact" />
      <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div className="max-w-3xl">
          <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Contact</p>
          <h1 className="mt-2 font-[family-name:var(--font-heading)] text-4xl font-bold tracking-tight text-[var(--color-text-primary)]">We&apos;re here to help</h1>
          <p className="mt-4 text-base leading-7 text-[var(--color-text-secondary)]">Questions about products, delivery, or your order? Send a message.</p>
        </div>
        <div className="mt-8 grid gap-6 lg:grid-cols-[1fr_360px]">
          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Send a message</h2>
            <div className="mt-4 space-y-4">
              <TextInput label="Name" value={name} onChange={(e) => { setName(e.target.value); setSent(false); }} placeholder="Your name" />
              <TextInput label="Phone number" value={phone} onChange={(e) => { setPhone(e.target.value); setSent(false); }} placeholder="+234..." />
              <Textarea label="Message" value={message} onChange={(e) => { setMessage(e.target.value); setSent(false); }} rows={5} placeholder="How can we help?" />
              {sent && <Alert tone="success">Message captured locally (mock). No message was sent.</Alert>}
              <Button onClick={() => setSent(true)} disabled={!name.trim() || !message.trim()}>Send message</Button>
            </div>
          </Card>
          <div className="space-y-4">
            <Card>
              <h3 className="font-semibold text-[var(--color-text-primary)]">Contact details</h3>
              <div className="mt-4 space-y-3 text-sm text-[var(--color-text-secondary)]">
                <p><span className="text-[var(--color-text-muted)]">Phone:</span> +234 800 FRESH 00</p>
                <p><span className="text-[var(--color-text-muted)]">WhatsApp:</span> +234 800 000 0000</p>
                <p><span className="text-[var(--color-text-muted)]">Email:</span> hello@freshfreeze.ng</p>
                <p><span className="text-[var(--color-text-muted)]">Location:</span> Ibadan, Oyo State, Nigeria</p>
                <p><span className="text-[var(--color-text-muted)]">Hours:</span> Mon–Sat, 8:00am – 6:00pm</p>
              </div>
            </Card>
            <Card className="bg-[var(--color-surface-blue)]">
              <h3 className="font-semibold text-[var(--color-text-primary)]">Delivery areas</h3>
              <p className="mt-2 text-sm leading-6 text-[var(--color-text-secondary)]">Bodija, Akobo, Ring Road, Mokola, Dugbe, Oluyole, Challenge, Jericho and nearby areas.</p>
            </Card>
          </div>
        </div>
      </section>
    </PublicLayout>
  );
}
