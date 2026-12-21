/** Mock data adapters/placeholders for customer web foundation (no backend/API). */
export type Product = {
  id: string;
  name: string;
  category: string;
  price: number;
  unit: string;
  stock: 'in_stock' | 'low_stock' | 'out_of_stock';
  description: string;
  image: string;
  featured?: boolean;
};

export type CartItem = { productId: string; quantity: number };

export type Order = {
  id: string;
  date: string;
  total: number;
  status: 'pending' | 'processing' | 'out_for_delivery' | 'delivered' | 'cancelled';
  items: { name: string; quantity: number; price: number }[];
};

export const products: Product[] = [
  { id: 'beef-cuts', name: 'Premium Beef Cuts', category: 'Beef', price: 4500, unit: 'kg', stock: 'in_stock', description: 'Freshly cut premium beef, cleaned and frozen for freshness.', image: 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=900&q=80', featured: true },
  { id: 'chicken-wings', name: 'Chicken Wings', category: 'Chicken', price: 3200, unit: 'kg', stock: 'low_stock', description: 'Tender chicken wings, perfect for grills and stews.', image: 'https://images.unsplash.com/photo-1587593810167-a84920ea0781?auto=format&fit=crop&w=900&q=80', featured: true },
  { id: 'goat-meat', name: 'Goat Meat', category: 'Goat', price: 5200, unit: 'kg', stock: 'in_stock', description: 'Rich goat meat portions, neatly packed.', image: 'https://images.unsplash.com/photo-1603048297172-c92544798d5a?auto=format&fit=crop&w=900&q=80' },
  { id: 'turkey', name: 'Whole Turkey', category: 'Poultry', price: 8500, unit: 'kg', stock: 'in_stock', description: 'Whole turkey for family meals and celebrations.', image: 'https://images.unsplash.com/photo-1604503468506-a8da13d82791?auto=format&fit=crop&w=900&q=80', featured: true },
  { id: 'catfish', name: 'Smoked Catfish', category: 'Fish', price: 3900, unit: 'kg', stock: 'out_of_stock', description: 'Smoked catfish with rich flavor.', image: 'https://images.unsplash.com/photo-1510130387422-82bed34b37e9?auto=format&fit=crop&w=900&q=80' },
  { id: 'snails', name: 'Cleaned Snails', category: 'Specials', price: 6000, unit: 'pack', stock: 'in_stock', description: 'Cleaned and ready-to-cook snails.', image: 'https://images.unsplash.com/photo-1625944525533-473f1a3d54e7?auto=format&fit=crop&w=900&q=80' },
];

export const categories = ['All', ...Array.from(new Set(products.map((p) => p.category)))];

export const sampleCart: CartItem[] = [
  { productId: 'beef-cuts', quantity: 2 },
  { productId: 'chicken-wings', quantity: 1 },
];

export const sampleOrders: Order[] = [
  { id: 'FF-2043', date: '2026-12-20', total: 13000, status: 'processing', items: [{ name: 'Premium Beef Cuts', quantity: 2, price: 9000 }, { name: 'Chicken Wings', quantity: 1, price: 3200 }] },
  { id: 'FF-2035', date: '2026-12-14', total: 7800, status: 'delivered', items: [{ name: 'Smoked Catfish', quantity: 2, price: 7800 }] },
  { id: 'FF-2028', date: '2026-12-10', total: 5200, status: 'out_for_delivery', items: [{ name: 'Goat Meat', quantity: 1, price: 5200 }] },
];

export function getProductById(id: string): Product | undefined {
  return products.find((p) => p.id === id);
}

export function getCartLines(items: CartItem[]) {
  return items
    .map((item) => {
      const product = getProductById(item.productId);
      if (!product) return null;
      return { ...item, product, lineTotal: product.price * item.quantity };
    })
    .filter((x): x is NonNullable<typeof x> => x !== null);
}

export function formatNaira(amount: number): string {
  return `\u20A6${amount.toLocaleString('en-NG')}`;
}

export function statusLabel(status: Order['status']): string {
  const map: Record<Order['status'], string> = {
    pending: 'Pending',
    processing: 'Processing',
    out_for_delivery: 'Out for delivery',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
  };
  return map[status];
}

export function statusTone(status: Order['status']): 'neutral' | 'info' | 'success' | 'warning' | 'danger' {
  const map: Record<Order['status'], 'neutral' | 'info' | 'success' | 'warning' | 'danger'> = {
    pending: 'neutral',
    processing: 'warning',
    out_for_delivery: 'info',
    delivered: 'success',
    cancelled: 'danger',
  };
  return map[status];
}
