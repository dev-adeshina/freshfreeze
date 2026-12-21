export type Category = { id: string; name: string; icon: string; description: string; count: number };
export type Product = {
  id: string;
  name: string;
  category: string;
  pricePerKg: number;
  originalPrice?: number;
  unitLabel: string;
  rating: number;
  reviews: number;
  inStock: boolean;
  frozen: boolean;
  freshnessNote?: string;
  image: string;
  description: string;
  cuts: string[];
};

export const categories: Category[] = [
  { id: 'beef', name: 'Beef', icon: '🥩', description: 'Boneless, assorted, shaki & more', count: 12 },
  { id: 'chicken', name: 'Chicken', icon: '🍗', description: 'Whole, laps, wings, gizzard', count: 10 },
  { id: 'turkey', name: 'Turkey', icon: '🦃', description: 'Wings, laps, gizzard, whole', count: 8 },
  { id: 'fish', name: 'Fish', icon: '🐟', description: 'Titus, croaker, catfish, hake', count: 9 },
];

export const products: Product[] = [
  { id: 'p1', name: 'Premium Beef Boneless', category: 'beef', pricePerKg: 6500, originalPrice: 7000, unitLabel: 'per kg', rating: 4.8, reviews: 124, inStock: true, frozen: true, freshnessNote: 'Cold-chain handled', image: 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=900&q=80', description: 'Cleanly cut boneless beef, trimmed and portioned for stews, grills, and family meals.', cuts: ['Boneless', 'Assorted', 'With bone'] },
  { id: 'p2', name: 'Chicken Wings (Party Pack)', category: 'chicken', pricePerKg: 5200, unitLabel: 'per kg', rating: 4.7, reviews: 98, inStock: true, frozen: true, freshnessNote: 'Blast-frozen for freshness', image: 'https://images.unsplash.com/photo-1562967914-608f82629710?auto=format&fit=crop&w=900&q=80', description: 'Tender chicken wings, perfect for grills, parties, and quick meals.', cuts: ['Wings', 'Laps', 'Full chicken'] },
  { id: 'p3', name: 'Turkey Laps', category: 'turkey', pricePerKg: 7800, unitLabel: 'per kg', rating: 4.9, reviews: 76, inStock: true, frozen: true, freshnessNote: 'Properly stored at -18°C', image: 'https://images.unsplash.com/photo-1606728035253-49e8a23146de?auto=format&fit=crop&w=900&q=80', description: 'Juicy turkey laps, cleaned and ready for your favourite recipes.', cuts: ['Laps', 'Wings', 'Gizzard'] },
  { id: 'p4', name: 'Croaker Fish (Large)', category: 'fish', pricePerKg: 4800, originalPrice: 5200, unitLabel: 'per kg', rating: 4.6, reviews: 63, inStock: true, frozen: true, freshnessNote: 'Freshly frozen catch', image: 'https://images.unsplash.com/photo-1510130387422-82bed34b37e9?auto=format&fit=crop&w=900&q=80', description: 'Large croaker fish, cleaned and frozen to preserve taste and texture.', cuts: ['Whole', 'Steaks'] },
  { id: 'p5', name: 'Assorted Beef Mix', category: 'beef', pricePerKg: 5900, unitLabel: 'per kg', rating: 4.5, reviews: 54, inStock: false, frozen: true, image: 'https://images.unsplash.com/photo-1588168333986-5078d3ae3976?auto=format&fit=crop&w=900&q=80', description: 'A rich mix of assorted beef cuts for soups and hearty meals.', cuts: ['Assorted', 'With bone'] },
  { id: 'p6', name: 'Chicken Gizzard', category: 'chicken', pricePerKg: 4500, unitLabel: 'per kg', rating: 4.7, reviews: 41, inStock: true, frozen: true, image: 'https://images.unsplash.com/photo-1604503468506-a8da13d82791?auto=format&fit=crop&w=900&q=80', description: 'Clean chicken gizzard, great for peppered gizzard and small chops.', cuts: ['Gizzard'] },
  { id: 'p7', name: 'Catfish (Cleaned)', category: 'fish', pricePerKg: 6200, unitLabel: 'per kg', rating: 4.8, reviews: 39, inStock: true, frozen: false, freshnessNote: 'Handled fresh on order', image: 'https://images.unsplash.com/photo-1534043464124-3be32fe000c9?auto=format&fit=crop&w=900&q=80', description: 'Neatly cleaned catfish, ideal for pepper soup and grills.', cuts: ['Whole', 'Cut'] },
  { id: 'p8', name: 'Full Chicken', category: 'chicken', pricePerKg: 5600, unitLabel: 'per kg', rating: 4.9, reviews: 112, inStock: true, frozen: true, image: 'https://images.unsplash.com/photo-1587593810167-a84920ea0781?auto=format&fit=crop&w=900&q=80', description: 'Whole chicken, properly processed and frozen for family cooking.', cuts: ['Whole', 'Cut in pieces'] },
];

export const testimonials = [
  { name: 'Amina O.', area: 'Bodija, Ibadan', quote: 'The beef was clean, exactly 2kg as ordered, and delivery was faster than I expected.', rating: 5 },
  { name: 'Tunde A.', area: 'Akobo, Ibadan', quote: 'I love that I can track my order and the prices are clear. Fresh Freeze feels trustworthy.', rating: 5 },
  { name: 'Mrs. Kolade', area: 'Oluyole, Ibadan', quote: 'Their party pack saved me stress for my event. Everything was well packaged and cold.', rating: 4 },
];

export const deliveryZones = ['Bodija', 'Akobo', 'Ring Road', 'Mokola', 'Dugbe', 'Oluyole', 'Challenge', 'Jericho'];

export type OrderStatus = 'Placed' | 'Confirmed' | 'Processing' | 'Packed' | 'Out for delivery' | 'Delivered';

export const sampleOrders = [
  { id: 'FF-2041', date: '2026-12-20', total: 18300, status: 'Out for delivery' as OrderStatus, items: ['Beef Boneless (2kg)', 'Chicken Wings (1kg)'], zone: 'Bodija' },
  { id: 'FF-2035', date: '2026-12-18', total: 7800, status: 'Delivered' as OrderStatus, items: ['Turkey Laps (1kg)'], zone: 'Akobo' },
  { id: 'FF-2028', date: '2026-12-15', total: 12400, status: 'Delivered' as OrderStatus, items: ['Catfish (2kg)'], zone: 'Oluyole' },
];

export const adminStats = [
  { label: 'Today\'s Orders', value: '28', change: '+12%', tone: 'brand' },
  { label: 'Revenue', value: '₦184,500', change: '+8%', tone: 'success' },
  { label: 'Low Stock Items', value: '4', change: 'Needs attention', tone: 'warning' },
  { label: 'Pending Deliveries', value: '11', change: '3 out now', tone: 'info' },
];

export const adminOrders = [
  { id: 'FF-2043', customer: 'Amina O.', items: 'Beef Boneless 2kg', total: 13000, status: 'Processing', payment: 'Paid', zone: 'Bodija' },
  { id: 'FF-2042', customer: 'Tunde A.', items: 'Turkey Laps 1kg', total: 7800, status: 'Pending', payment: 'Awaiting transfer', zone: 'Akobo' },
  { id: 'FF-2041', customer: 'Mrs. Kolade', items: 'Chicken Wings 2kg', total: 10400, status: 'Out for delivery', payment: 'Paid', zone: 'Oluyole' },
  { id: 'FF-2040', customer: 'Seyi B.', items: 'Croaker Fish 3kg', total: 14400, status: 'Packed', payment: 'Paid', zone: 'Ring Road' },
];

export const adminInventory = [
  { product: 'Beef Boneless', onHand: '42 kg', reserved: '8 kg', status: 'Healthy' },
  { product: 'Chicken Wings', onHand: '18 kg', reserved: '6 kg', status: 'Low' },
  { product: 'Turkey Laps', onHand: '25 kg', reserved: '5 kg', status: 'Healthy' },
  { product: 'Croaker Fish', onHand: '9 kg', reserved: '4 kg', status: 'Low' },
  { product: 'Assorted Beef Mix', onHand: '0 kg', reserved: '0 kg', status: 'Out' },
];

export const formatNaira = (amount: number) => `₦${amount.toLocaleString('en-NG')}`;
