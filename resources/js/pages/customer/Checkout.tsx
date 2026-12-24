import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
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
  packages: Array<{
    id: number | null;
    name: string;
    package_quantity: number;
    line_total_kobo: number;
    line_total_formatted: string;
    discount_kobo: number;
    discount_formatted: string;
    contents: Array<{ product_name: string; variation_name: string; quantity: string; sale_unit: string }>;
  }>;
  item_count: number;
  subtotal_kobo: number;
  subtotal_formatted: string;
  discount_kobo: number;
  discount_formatted: string;
  total_kobo: number;
  total_formatted: string;
  can_checkout: boolean;
  has_issues: boolean;
}

type PageProps = {
  deliveryZones: DeliveryZoneOption[];
  cart: CartSummary | null;
  addresses: CustomerAddress[];
  customer: { name: string | null; phone: string | null; email: string | null } | null;
  paymentMethods: Array<{ value: string; label: string }>;
  errors: Record<string, string>;
  [key: string]: unknown;
};

function newIdempotencyKey(): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID();
  }

  return `checkout-${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

export default function Checkout() {
  const { deliveryZones, cart: serverCart, addresses, customer, paymentMethods, errors } = usePage<PageProps>().props;
  const [localCart, setLocalCart] = useState<CartLine[]>(defaultCart);
  useEffect(() => { setLocalCart(readCart()); }, []);

  const defaultAddress = addresses.find((address) => address.is_default) ?? addresses[0] ?? null;
  const [addressId, setAddressId] = useState<string>(defaultAddress ? String(defaultAddress.id) : '');
  const selectedAddress = addresses.find((address) => String(address.id) === addressId) ?? null;

  const [name, setName] = useState(customer?.name ?? '');
  const [phone, setPhone] = useState(customer?.phone ?? '');
  const [email, setEmail] = useState(customer?.email ?? '');
  const [zoneName, setZoneName] = useState(selectedAddress?.delivery_zone ?? deliveryZones[0]?.name ?? '');
  const [deliveryFeeKobo, setDeliveryFeeKobo] = useState(deliveryZones[0]?.fee_kobo ?? 0);
  const [deliveryWindows, setDeliveryWindows] = useState<string[]>(deliveryZones[0]?.delivery_windows ?? []);
  const [deliveryWindow, setDeliveryWindow] = useState(deliveryZones[0]?.delivery_windows[0] ?? '');
  const [quoteError, setQuoteError] = useState<string | null>(null);
  const [payment, setPayment] = useState(paymentMethods[0]?.value ?? 'bank_transfer');
  const [submitted, setSubmitted] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const idempotencyKey = useRef(newIdempotencyKey());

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

  function selectAddress(value: string) {
    setAddressId(value);
    const address = addresses.find((option) => String(option.id) === value);
    if (address) {
      setZoneName(address.delivery_zone);
    }
  }

  const items = serverCart?.items ?? [];
  const packages = serverCart?.packages ?? [];
  const subtotalKobo = serverCart
    ? serverCart.subtotal_kobo
    : Math.round(localCart.reduce((sum, line) => sum + line.pricePerKg * line.kg, 0) * 100);
  const discountKobo = serverCart?.discount_kobo ?? 0;
  const totalKobo = subtotalKobo - discountKobo + deliveryFeeKobo;
  const itemCount = serverCart?.item_count ?? localCart.length;
  const zoneMismatch = selectedAddress !== null && zoneName !== selectedAddress.delivery_zone;
  const canPlace = Boolean(
    customer
    && selectedAddress
    && !zoneMismatch
    && name.trim()
    && phone.trim()
    && zoneName
    && deliveryWindow
    && !quoteError
    && serverCart?.can_checkout
    && itemCount > 0
    && !submitting,
  );

  function placeOrder(e: React.FormEvent) {
    e.preventDefault();
    setSubmitted(true);
    if (!canPlace || !selectedAddress) return;

    setSubmitting(true);
    router.post('/checkout', {
      delivery_address_id: selectedAddress.id,
      delivery_zone_id: deliveryZones.find((zone) => zone.name === zoneName)?.id ?? null,
      delivery_zone: zoneName,
      delivery_window: deliveryWindow,
      customer_name: name.trim(),
      customer_phone: phone.trim(),
      customer_email: email.trim() || null,
      payment_method: payment,
      idempotency_key: idempotencyKey.current,
      expected_totals_kobo: {
        subtotal_kobo: subtotalKobo,
        discount_kobo: discountKobo,
        delivery_fee_kobo: deliveryFeeKobo,
        total_kobo: totalKobo,
      },
    }, {
      preserveScroll: true,
      onFinish: () => setSubmitting(false),
    });
  }

  return (
    <PublicLayout cartCount={itemCount}>
      <Head title="FRESH FREEZE | Checkout" />
      <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Checkout</p>
        <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)]">Complete your order</h1>
        <p className="mt-2 text-sm text-[var(--color-text-secondary)]">Totals and delivery fees are recalculated on the server from current prices, stock and zone configuration.</p>

        {!customer && (
          <div className="mt-6">
            <Alert tone="info">Sign in as a customer to place an order. <Link href="/customer/login" className="font-semibold underline">Log in</Link></Alert>
          </div>
        )}

        <form onSubmit={placeOrder} className="mt-8 grid gap-6 lg:grid-cols-[1fr_380px]">
          <div className="space-y-6">
            <Card>
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Contact & delivery</h2>
              <div className="mt-4 grid gap-4 sm:grid-cols-2">
                <TextInput label="Full name" required value={name} onChange={(e) => setName(e.target.value)} error={submitted && !name.trim() ? 'Name is required.' : errors.customer_name} />
                <TextInput label="Phone number" required value={phone} onChange={(e) => setPhone(e.target.value)} error={submitted && !phone.trim() ? 'Phone is required.' : errors.customer_phone} />
                <TextInput label="Email (optional)" type="email" value={email} onChange={(e) => setEmail(e.target.value)} error={errors.customer_email} />
                <Select
                  label="Saved delivery address"
                  required
                  value={addressId}
                  onChange={(e) => selectAddress(e.target.value)}
                  options={[
                    { label: addresses.length ? 'Choose an address' : 'No saved address yet', value: '' },
                    ...addresses.map((address) => ({ label: `${address.label} — ${address.delivery_zone}`, value: String(address.id) })),
                  ]}
                  error={submitted && !selectedAddress ? 'Choose a saved delivery address.' : errors.delivery_address_id}
                />
                {selectedAddress && (
                  <p className="text-xs text-[var(--color-text-secondary)] sm:col-span-2">
                    {selectedAddress.street}, {selectedAddress.city}, {selectedAddress.state}
                    {selectedAddress.landmark ? ` · ${selectedAddress.landmark}` : ''}
                  </p>
                )}
                {!addresses.length && customer && (
                  <div className="sm:col-span-2"><Alert tone="warning">Add a delivery address in your <Link href="/account" className="font-semibold underline">account</Link> before placing an order.</Alert></div>
                )}
                <Select
                  label="Delivery zone"
                  value={zoneName}
                  onChange={(e) => setZoneName(e.target.value)}
                  options={deliveryZones.map((zone) => ({ label: zone.name, value: zone.name }))}
                  error={quoteError ?? errors.delivery_zone ?? (zoneMismatch ? 'Zone must match your selected delivery address.' : undefined)}
                />
                <Select
                  label="Delivery window"
                  value={deliveryWindow}
                  onChange={(e) => setDeliveryWindow(e.target.value)}
                  options={deliveryWindows.map((window) => ({ label: window, value: window }))}
                  error={errors.delivery_window}
                />
              </div>
            </Card>

            <Card>
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Payment method</h2>
              <p className="mt-1 text-xs text-[var(--color-text-secondary)]">Choose how you plan to pay. Payment verification happens in the next step; no gateway is called yet.</p>
              <div className="mt-4 space-y-3">
                {paymentMethods.map((option) => (
                  <Radio
                    key={option.value}
                    name="payment_method"
                    label={option.label}
                    checked={payment === option.value}
                    onChange={() => setPayment(option.value)}
                  />
                ))}
              </div>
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
                {packages.map((pkg) => (
                  <li key={pkg.id ?? pkg.name} className="flex justify-between gap-4">
                    <span className="text-[var(--color-text-secondary)]">
                      {pkg.name} × {pkg.package_quantity}
                      <span className="block text-xs text-[var(--color-text-muted)]">
                        {pkg.contents.map((c) => `${c.quantity} ${c.sale_unit} ${c.product_name}`).join(' · ')}
                      </span>
                    </span>
                    <span className="font-medium">{pkg.line_total_formatted}</span>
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
              {discountKobo > 0 && <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Package discount</dt><dd className="font-medium text-[var(--color-brand-600)]">−{serverCart?.discount_formatted ?? formatNaira(discountKobo / 100)}</dd></div>}
              <div className="flex justify-between"><dt className="text-[var(--color-text-secondary)]">Delivery ({zoneName || 'unselected'})</dt><dd>{formatNaira(deliveryFeeKobo / 100)}</dd></div>
              <div className="flex justify-between pt-2 text-base font-semibold text-[var(--color-text-primary)]"><dt>Total</dt><dd className="text-[var(--color-text-price)]">{formatNaira(totalKobo / 100)}</dd></div>
            </dl>
            {(quoteError || errors.cart || zoneMismatch) && (
              <div className="mt-4"><Alert tone="danger">{errors.cart ?? quoteError ?? 'Zone must match your selected delivery address.'}</Alert></div>
            )}
            {submitted && !canPlace && (
              <div className="mt-4"><Alert tone="danger">Review your contact details, saved address, active delivery zone and cart before placing the order.</Alert></div>
            )}
            <div className="mt-5 space-y-3">
              <Button type="submit" fullWidth disabled={itemCount === 0 || Boolean(quoteError) || submitting || !serverCart?.can_checkout}>
                {submitting ? 'Placing order…' : 'Place order'}
              </Button>
              <Link href="/cart" className="block"><Button variant="secondary" fullWidth>Back to cart</Button></Link>
            </div>
          </Card>
        </form>
      </section>
    </PublicLayout>
  );
}
