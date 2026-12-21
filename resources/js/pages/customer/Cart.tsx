import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import PublicLayout from '../../layouts/PublicLayout';
import { Button, Card, EmptyState } from '../../components/ui-system';
import { formatNaira } from '../../data/customer/catalog';
import { defaultCart, readCart, writeCart, type CartLine } from '../../data/customer/cart';

export default function Cart() {
  const [cart, setCart] = useState<CartLine[]>(defaultCart);
  useEffect(() => { setCart(readCart()); }, []);
  useEffect(() => { writeCart(cart); }, [cart]);
  const subtotal = cart.reduce((s, i) => s + i.pricePerKg * i.kg, 0);
  const deliveryFee = cart.length > 0 ? 1500 : 0;
  const total = subtotal + deliveryFee;
  const updateKg = (productId: string, cut: string, delta: number) => setCart((prev) => prev.map((i) => i.productId === productId && i.cut === cut ? { ...i, kg: Math.max(0.5, +(i.kg + delta).toFixed(1)) } : i));
  const remove = (productId: string, cut: string) => setCart((prev) => prev.filter((i) => !(i.productId === productId && i.cut === cut)));

  return (
    <PublicLayout cartCount={cart.length}>
      <Head title="FRESH FREEZE | Cart" />
      <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">Cart</p>
        <h1 className="mt-2 font-[family-name:var(--font-heading)] text-3xl font-bold tracking-tight text-[var(--color-text-primary)]">Your cart</h1>
        <p className="mt-2 text-sm text-[var(--color-text-secondary)]">Review items before checkout. Mock cart stored locally in this browser.</p>

        {cart.length === 0 ? (
          <div className="mt-8"><EmptyState icon="🛒" title="Your cart is empty" description="Add some fresh proteins from the shop." action={<Link href="/shop"><Button>Browse shop</Button></Link>} /></div>
        ) : (
          <div className="mt-8 grid gap-6 lg:grid-cols-[1fr_360px]">
            <div className="space-y-4">
              {cart.map((item) => (
                <div key={`${item.productId}-${item.cut}`} className="flex flex-col gap-4 rounded-[var(--radius-xl)] border border-[var(--color-border)] bg-white p-4 shadow-[var(--shadow-sm)] sm:flex-row sm:items-center">
                  <img src={item.image} alt={item.name} className="h-28 w-full rounded-[14px] object-cover sm:w-28" />
                  <div className="flex-1">
                    <p className="font-semibold text-[var(--color-text-primary)]">{item.name}</p>
                    <p className="text-sm text-[var(--color-text-muted)]">{item.cut} • {formatNaira(item.pricePerKg)}/kg</p>
                    <div className="mt-3 flex flex-wrap items-center gap-3">
                      <div className="inline-flex items-center rounded-[10px] border border-[var(--color-border)]">
                        <button type="button" onClick={() => updateKg(item.productId, item.cut, -0.5)} className="h-9 w-9 rounded-l-[10px] text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]">−</button>
                        <span className="w-14 text-center text-sm font-medium">{item.kg} kg</span>
                        <button type="button" onClick={() => updateKg(item.productId, item.cut, 0.5)} className="h-9 w-9 rounded-r-[10px] text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-soft)]">+</button>
                      </div>
                      <button type="button" onClick={() => remove(item.productId, item.cut)} className="text-sm font-medium text-[var(--color-danger)] hover:underline">Remove</button>
                    </div>
                  </div>
                  <p className="text-lg font-bold text-[var(--color-text-price)]">{formatNaira(item.pricePerKg * item.kg)}</p>
                </div>
              ))}
            </div>
            <Card className="h-fit" padding="md">
              <h2 className="text-lg font-semibold">Order summary</h2>
              <div className="mt-4 space-y-3 text-sm">
                <div className="flex justify-between"><span className="text-[var(--color-text-secondary)]">Subtotal</span><span className="font-medium">{formatNaira(subtotal)}</span></div>
                <div className="flex justify-between"><span className="text-[var(--color-text-secondary)]">Delivery (estimate)</span><span className="font-medium">{formatNaira(deliveryFee)}</span></div>
                <div className="border-t border-[var(--color-border)] pt-3 flex justify-between text-base font-bold"><span>Total</span><span className="text-[var(--color-text-price)]">{formatNaira(total)}</span></div>
              </div>
              <div className="mt-5 space-y-3">
                <Link href="/checkout" className="block"><Button fullWidth>Proceed to checkout</Button></Link>
                <Link href="/shop" className="block"><Button variant="secondary" fullWidth>Continue shopping</Button></Link>
              </div>
            </Card>
          </div>
        )}
      </section>
    </PublicLayout>
  );
}
