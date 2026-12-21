import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Button, Card, Radio, Select, TextInput, Textarea } from '../../components/ui-system';
import { deliveryZones, formatNaira } from '../../data/customer/catalog';
import { defaultCart, readCart, type CartLine } from '../../data/customer/cart';

export default function Checkout() {
  const [cart, setCart] = useState<CartLine[]>(defaultCart);
  useEffect(() => { setCart(readCart()); }, []);
  const [name, setName] = useState('Amina Ogunleye');
  const [phone, setPhone] = useState('+234 801 234 5678');
  const [address, setAddress] = useState('12, Awolowo Avenue, Bodija');
  const [zone, setZone] = useState('Bodija');
  const [payment, setPayment] = useState('card');
  const [note, setNote] = useState('');
  const [submitted, setSubmitted] = useState(false);
  const subtotal = cart.reduce((s, i) => s + i.pricePerKg * i.kg, 0);
  const deliveryFee = zone === 'Bodija' ? 1500 : zone === 'Akobo' ? 2000 : 1800;
  const total = subtotal + deliveryFee;
  const canPlace = name.trim() && phone.trim() && address.trim() && cart.length > 0;

  function placeOrder(e: React.FormEvent) {
    e.preventDefault();
    setSubmitted(true);
    if (!canPlace) return;
    router.visit('/order-confirmation');
  }

  return (
    <PublicLayout cartCount={cart.length}>
      <Head title="FRESH FREEZE | Checkout" />
      <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Checkout</p>
        <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)]">Complete your order</h1>
        <p className="mt-2 text-sm text-[var(--color-text-secondary)]">Mock checkout flow. No real payment is collected.</p>

        <form onSubmit={placeOrder} className="mt-8 grid gap-6 lg:grid-cols-[1fr_380px]">
          <div className="space-y-6">
            <Card>
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Contact & delivery</h2>
              <div className="mt-4 grid gap-4 sm:grid-cols-2">
                <TextInput label="Full name" required value={name} onChange={(e) => setName(e.target.value)} error={submitted && !name.trim() ? 'Name is required.' : undefined} />
                <TextInput label="Phone number" required value={phone} onChange={(e) => setPhone(e.target.value)} error={submitted && !phone.trim() ? 'Phone is required.' : undefined} />
                <Select label="Delivery zone" value={zone} onChange={(e) => setZone(e.target.value)} options={deliveryZones.map((z) => ({ label: z, value: z }))} />
                <div className="hidden sm:block" />
                <div className="sm:col-span-2"><Textarea label="Delivery address" required value={address} onChange={(e) => setAddress(e.target.value)} rows={3} error={submitted && !address.trim() ? 'Address is required.' : undefined} /></div>
                <div className="sm:col-span-2"><Textarea label="Order note (optional)" value={note} onChange={(e) => setNote(e.target.value)} rows={2} placeholder="e.g. Please call before delivery" /></div>
              </div>
            </Card>

            <Card>
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Payment method (mock)</h2>
              <div className="mt-4 space-y-3">
                <Radio name="payment" label="Card (Paystack - mock)" description="Pay securely with card" checked={payment === 'card'} onChange={() => setPayment('card')} />
                <Radio name="payment" label="Bank transfer" description="Transfer to displayed account (placeholder)" checked={payment === 'transfer'} onChange={() => setPayment('transfer')} />
                <Radio name="payment" label="Pay on delivery" description="Available for selected areas" checked={payment === 'pod'} onChange={() => setPayment('pod')} />
              </div>
              <div className="mt-4"><Alert tone="info">No real payment gateway is connected. Placing an order will show a confirmation screen only.</Alert></div>
            </Card>
          </div>

          <Card className="h-fit" padding="md">
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Order summary</h2>
            <ul className="mt-4 space-y-3 text-sm">
              {cart.map((l) => (
                <li key={`${l.productId}-${l.cut}`} className="flex justify-between gap-4">
                  <span className="text-[var(--color-text-secondary)]">{l.name} ({l.kg}kg)</span>
                  <span className="font-medium">{formatNaira(l.pricePerKg * l.kg)}</span>
                </li>
              ))}
            </ul>
            <dl className="mt-4 space-y-2 border-t border-[var(--color-border)] pt-4 text-sm">
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Subtotal</dt><dd>{formatNaira(subtotal)}</dd></div>
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Delivery</dt><dd>{formatNaira(deliveryFee)}</dd></div>
              <div className="flex justify-between pt-2 text-base font-semibold text-[var(--color-text-primary)]"><dt>Total</dt><dd className="text-[var(--color-text-price)]">{formatNaira(total)}</dd></div>
            </dl>
            {submitted && !canPlace && <div className="mt-4"><Alert tone="danger">Please fill required fields before placing the order.</Alert></div>}
            <div className="mt-5 space-y-3">
              <Button type="submit" fullWidth disabled={cart.length === 0}>Place order (mock)</Button>
              <Link href="/cart" className="block"><Button variant="secondary" fullWidth>Back to cart</Button></Link>
            </div>
          </Card>
        </form>
      </section>
    </PublicLayout>
  );
}
