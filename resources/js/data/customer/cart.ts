export type CartLine = { productId: string; name: string; pricePerKg: number; kg: number; image: string; cut: string };

const KEY = 'ff_cart_v2';
export const defaultCart: CartLine[] = [
  { productId: 'p1', name: 'Premium Beef Boneless', pricePerKg: 6500, kg: 2, image: 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=900&q=80', cut: 'Boneless' },
  { productId: 'p2', name: 'Chicken Wings (Party Pack)', pricePerKg: 5200, kg: 1, image: 'https://images.unsplash.com/photo-1562967914-608f82629710?auto=format&fit=crop&w=900&q=80', cut: 'Wings' },
];

export function readCart(): CartLine[] {
  if (typeof window === 'undefined') return defaultCart;
  try {
    const raw = window.localStorage.getItem(KEY);
    if (!raw) return defaultCart;
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? (parsed as CartLine[]) : defaultCart;
  } catch {
    return defaultCart;
  }
}

export function writeCart(items: CartLine[]) {
  try {
    window.localStorage.setItem(KEY, JSON.stringify(items));
    window.dispatchEvent(new Event('ff-cart-updated'));
  } catch { /* ignore */ }
}

export function addCartLine(line: CartLine) {
  const cart = readCart();
  const found = cart.find((i) => i.productId === line.productId && i.cut === line.cut);
  const next = found
    ? cart.map((i) => (i.productId === line.productId && i.cut === line.cut ? { ...i, kg: +(i.kg + line.kg).toFixed(1) } : i))
    : [...cart, line];
  writeCart(next);
  return next;
}

export function cartCount(items: CartLine[]): number {
  return items.length;
}
