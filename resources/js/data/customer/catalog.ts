import { categories, deliveryZones, formatNaira, products, sampleOrders, testimonials, type OrderStatus, type Product } from '../../components/prototype/data';

export type { OrderStatus, Product };
export { categories, deliveryZones, formatNaira, products, sampleOrders, testimonials };

export function getProductById(id: string): Product | undefined {
  return products.find((p) => p.id === id);
}

export function getProductsByCategory(category: string): Product[] {
  if (category === 'all') return products;
  return products.filter((p) => p.category === category);
}
