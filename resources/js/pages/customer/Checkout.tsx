import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import PublicLayout from '../../layouts/PublicLayout';
import { Alert, Button, Card, Radio, Select, TextInput, Textarea } from '../../components/ui-system';
import { formatNaira } from '../../data/customer/catalog';
import { defaultCart, readCart, type CartLine } from '../../data/customer/cart';

interface DeliveryZoneOption {
  id: number;
  name: string;
  fee_kobo: number;
  fee_formatted: string;
  delivery_windows: string[];
}

interface CartSummary {
  id: number;
  items: Array<{
    id: number;
    quantity: string;
    line_total_kobo: number | null;
    line_total_formatted: string | null;
    product: { id: number; name: string } | null;
    variation: { id: number; name: string; sale_unit: string } | null;
  }>;
  item_count: number;
  subtotal_kobo: number;
  subtotal_formatted: string;
}

type PageProps = {
  deliveryZones: DeliveryZoneOption[];
  cart: CartSummary | null;
  [key: string]: unknown;
};

export default function Checkout() {
  const { deliveryZones, cart: serverCart } = usePage<PageProps>().props;
  const [localCart, setLocalCart] = useState<CartLine[]>(defaultCart);
  useEffect(() => { setLocalCart(readCart()); }, []);
  const [name, setName] = useState('Amina Ogunleye');
  const [phone, setPhone] = useState('+234 801 234 5678');
  const [address, setAddress] = useState('12, Awolowo Avenue, Bodija');
  const [zoneName, setZoneName] = useState(deliveryZones[0]?.name ?? '');
  const [deliveryFeeKobo, setDeliveryFeeKobo] = useState(deliveryZones[0]?.fee_kobo ?? 0);
  const [deliveryWindows, setDeliveryWindows] = useState<string[]>(deliveryZones[0]?.delivery_windows ?? []);
  const [deliveryWindow, setDeliveryWindow] = useState(deliveryZones[0]?.delivery_windows[0] ?? '');
  const [quoteError, setQuoteError] = useState<string | null>(null);
  const [payment, setPayment] = useState('card');
  const [note, setNote] = useState('');
  const [submitted, setSubmitted] = useState(false);

  useEffect(() => {
    const zone = deliveryZones.find((option) => option.name === zoneName);
    if (!zone) {
      setQuoteError('Select an active delivery zone.');
      return;
    }

    let cancelled = false;
    setQuoteError(null);

    fetch('/api/v1/delivery-fee', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ delivery_zone_id: zone.id }),
    })
      .then(async (response) => {
        const payload = await response.json();
        if (!response.ok) {
          throw new Error(payload?.errors?.delivery_zone?.[0] ?? 'Unable to calculate delivery fee.');
        }
        return payload;
      })
      .then((payload: { fee_kobo: number; zone: { delivery_windows: string[] } }) => {
        if (cancelled) return;
        setDeliveryFeeKobo(payload.fee_kobo);
        setDeliveryWindows(payload.zone.delivery_windows);
        setDeliveryWindow((current) => payload.zone.delivery_windows.includes(current) ? current : (payload.zone.delivery_windows[0] ?? ''));
      })
      .catch((error: Error) => {
        if (!cancelled) {
          setQuoteError(error.message);
        }
      });

    return () => { cancelled = true; };
  }, [zoneName, deliveryZones]);

  const items = serverCart?.items ?? [];
  const subtotalKobo = serverCart
    ? serverCart.subtotal_kobo
    : Math.round(localCart.reduce((sum, line) => sum + line.pricePerKg * line.kg, 0) * 100);
  const totalKobo = subtotalKobo + deliveryFeeKobo;
  const itemCount = serverCart?.item_count ?? localCart.length;
  const canPlace = Boolean(name.trim() && phone.trim() && address.trim() && zoneName && !quoteError && itemCount > 0);

  function placeOrder(e: React.FormEvent) {
    e.preventDefault();
    setSubmitted(true);
    if (!canPlace) return;
    router.visit('/order-confirmation');
  }

  return (
    <PublicLayout cartCount={itemCount}>
      <Head title="FRESH FREEZE | Checkout" />
      <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Checkout</p>
        <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)]">Complete your order</h1>
        <p className="mt-2 text-sm text-[var(--color-text-secondary)]">Delivery fees are calculated by the server from current zone configuration. Order placement remains a mock flow.</p>

        <form onSubmit={placeOrder} className="mt-8 grid gap-6 lg:grid-cols-[1fr_380px]">
          <div className="space-y-6">
            <Card>
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Contact & delivery</h2>
              <div className="mt-4 grid gap-4 sm:grid-cols-2">
                <TextInput label="Full name" required value={name} onChange={(e) => setName(e.target.value)} error={submitted && !name.trim() ? 'Name is required.' : undefined} />
                <TextInput label="Phone number" required value={phone} onChange={(e) => setPhone(e.target.value)} error={submitted && !phone.trim() ? 'Phone is required.' : undefined} />
                <Select
                  label="Delivery zone"
                  value={zoneName}
                  onChange={(e) => setZoneName(e.target.value)}
                  options={deliveryZones.map((zone) => ({ label: zone.name, value: zone.name }))}
                  error={quoteError ?? undefined}
                />
                <Select
                  label="Delivery window"
                  value={deliveryWindow}
                  onChange={(e) => setDeliveryWindow(e.target.value)}
                  options={deliveryWindows.map((window) => ({ label: window, value: window }))}
                />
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
            {serverCart ? (
              <ul className="mt-4 space-y-3 text-sm">
                {items.length === 0 && <li className="text-[var(--color-text-muted)]">Your cart is empty.</li>}
                {items.map((item) => (
                  <li key={item.id} className="flex justify-between gap-4">
                    <span className="text-[var(--color-text-secondary)]">{item.product?.name ?? 'Item'} ({item.quantity}{item.variation?.sale_unit ?? ''})</span>
                    <span className="font-medium">{item.line_total_formatted ?? formatNaira((item.line_total_kobo ?? 0) / 100)}</span>
                  </li>
                ))}
              </ul>
            ) : (
              <ul className="mt-4 space-y-3 text-sm">
                {localCart.map((line) => (
                  <li key={`${line.productId}-${line.cut}`} className="flex justify-between gap-4">
                    <span className="text-[var(--color-text-secondary)]">{line.name} ({line.kg}kg)</span>
                    <span className="font-medium">{formatNaira(line.pricePerKg * line.kg)}</span>
                  </li>
                ))}
              </ul>
            )}
            <dl className="mt-4 space-y-2 border-t border-[var(--color-border)] pt-4 text-sm">
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Subtotal</dt><dd>{serverCart?.subtotal_formatted ?? formatNaira(subtotalKobo / 100)}</dd></div>
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Delivery ({zoneName || 'unselected'})</dt><dd>{formatNaira(deliveryFeeKobo / 100)}</dd></div>
              <div className="flex justify-between pt-2 text-base font-semibold text-[var(--color-text-primary)]"><dt>Total</dt><dd className="text-[var(--color-text-price)]">{formatNaira(totalKobo / 100)}</dd></div>
            </dl>
            {quoteError && <div className="mt-4"><Alert tone="danger">{quoteError}</Alert></div>}
            {submitted && !canPlace && <div className="mt-4"><Alert tone="danger">Please fill required fields and select a valid delivery zone before placing the order.</Alert></div>}
            <div className="mt-5 space-y-3">
              <Button type="submit" fullWidth disabled={itemCount === 0 || Boolean(quoteError)}>Place order (mock)</Button>
              <Link href="/cart" className="block"><Button variant="secondary" fullWidth>Back to cart</Button></Link>
            </div>
          </Card>
        </form>
      </section>
    </PublicLayout>
  );
}
