import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import CustomerLayout from '../../layouts/CustomerLayout';
import { Alert, Button, Card, Radio, Select, TextInput, Textarea } from '../../components/ui-system';
import { formatNaira, getCartLines, sampleCart } from '../../data/customer/mockCatalog';

export default function Checkout() {
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [address, setAddress] = useState('');
  const [area, setArea] = useState('Bodija');
  const [deliveryMethod, setDeliveryMethod] = useState('door');
  const [payment, setPayment] = useState('transfer');
  const [submitted, setSubmitted] = useState(false);

  const lines = getCartLines(sampleCart);
  const subtotal = lines.reduce((s, l) => s + l.lineTotal, 0);
  const deliveryFee = deliveryMethod === 'pickup' ? 0 : 1500;
  const total = subtotal + deliveryFee;
  const canPlace = name.trim() && phone.trim() && (deliveryMethod === 'pickup' || address.trim());

  function placeOrder(e: React.FormEvent) {
    e.preventDefault();
    setSubmitted(true);
    if (!canPlace) return;
    router.visit('/order-confirmation');
  }

  return (
    <CustomerLayout title="Checkout" description="Confirm your details and place a mock order. No real payment is collected.">
      <form onSubmit={placeOrder} className="grid gap-6 lg:grid-cols-[1fr_380px]">
        <div className="space-y-6">
          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Contact details</h2>
            <div className="mt-4 grid gap-4 sm:grid-cols-2">
              <TextInput label="Full name" required value={name} onChange={(e) => setName(e.target.value)} error={submitted && !name.trim() ? 'Name is required.' : undefined} placeholder="Your full name" />
              <TextInput label="Phone number" required value={phone} onChange={(e) => setPhone(e.target.value)} error={submitted && !phone.trim() ? 'Phone number is required.' : undefined} placeholder="080..." />
            </div>
          </Card>

          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Delivery</h2>
            <div className="mt-4 space-y-3">
              <Radio name="delivery" label="Door delivery" description="Delivered to your address (mock fee applies)" checked={deliveryMethod === 'door'} onChange={() => setDeliveryMethod('door')} />
              <Radio name="delivery" label="Pickup" description="Pick up at FRESH FREEZE hub" checked={deliveryMethod === 'pickup'} onChange={() => setDeliveryMethod('pickup')} />
            </div>
            {deliveryMethod === 'door' && (
              <div className="mt-4 grid gap-4 sm:grid-cols-2">
                <Select label="Area" value={area} onChange={(e) => setArea(e.target.value)} options={['Bodija', 'Akobo', 'Ring Road', 'Dugbe', 'UI Area'].map((a) => ({ label: a, value: a }))} />
                <div className="sm:col-span-2">
                  <Textarea label="Delivery address" required value={address} onChange={(e) => setAddress(e.target.value)} error={submitted && !address.trim() ? 'Address is required for door delivery.' : undefined} placeholder="Street address and landmark" rows={3} />
                </div>
              </div>
            )}
          </Card>

          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Payment method (mock)</h2>
            <div className="mt-4 space-y-3">
              <Radio name="payment" label="Bank transfer" description="Pay to displayed account (placeholder)" checked={payment === 'transfer'} onChange={() => setPayment('transfer')} />
              <Radio name="payment" label="Pay on delivery" description="Available for selected areas (mock)" checked={payment === 'pod'} onChange={() => setPayment('pod')} />
            </div>
            <div className="mt-4"><Alert tone="info">No real payment gateway is connected. Placing an order will show a confirmation screen only.</Alert></div>
          </Card>
        </div>

        <div>
          <Card className="sticky top-24">
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Summary</h2>
            <ul className="mt-4 space-y-3 text-sm">
              {lines.map((l) => (
                <li key={l.productId} className="flex justify-between gap-4">
                  <span className="text-[var(--color-text-secondary)]">{l.product.name} × {l.quantity}</span>
                  <span className="font-medium text-[var(--color-text-primary)]">{formatNaira(l.lineTotal)}</span>
                </li>
              ))}
            </ul>
            <dl className="mt-4 space-y-2 border-t border-[var(--color-border)] pt-4 text-sm">
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Subtotal</dt><dd>{formatNaira(subtotal)}</dd></div>
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Delivery</dt><dd>{formatNaira(deliveryFee)}</dd></div>
              <div className="flex justify-between pt-2 text-base font-semibold text-[var(--color-text-primary)]"><dt>Total</dt><dd>{formatNaira(total)}</dd></div>
            </dl>
            <div className="mt-6 space-y-3">
              <Button type="submit" fullWidth>Place order (mock)</Button>
              <Link href="/cart" className="block"><Button variant="secondary" fullWidth>Back to cart</Button></Link>
            </div>
          </Card>
        </div>
      </form>
    </CustomerLayout>
  );
}
