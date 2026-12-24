export interface CatalogCategory {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  is_active: boolean;
  sort_order: number;
  published_products_count?: number;
  created_at?: string | null;
  updated_at?: string | null;
}

export interface CatalogPrice {
  price_kobo: number;
  currency: string;
  formatted: string;
  effective_at: string | null;
}

export interface CatalogVariation {
  id: number;
  name: string;
  slug: string;
  sale_unit: string;
  sale_unit_label: string;
  min_quantity: string;
  max_quantity: string | null;
  step_quantity: string;
  is_active: boolean;
  sort_order: number;
  price?: CatalogPrice | null;
  usable_on_hand?: string;
  reserved_quantity?: string;
  available_quantity?: string;
  in_stock?: boolean;
  created_at?: string | null;
  updated_at?: string | null;
}

export interface PricingHistoryEntry {
  id: number;
  variation_id: number;
  variation_name: string | null;
  previous_price_kobo: number | null;
  previous_price_formatted: string | null;
  new_price_kobo: number;
  new_price_formatted: string;
  actor: string | null;
  effective_at: string | null;
}

export interface CatalogProduct {
  id: number;
  category_id: number;
  category?: CatalogCategory | null;
  name: string;
  slug: string;
  description: string | null;
  storage_condition: string;
  storage_condition_label: string;
  is_published: boolean;
  is_pre_order_eligible: boolean;
  image_disk: string | null;
  image_path: string | null;
  image_url: string | null;
  sort_order: number;
  variations?: CatalogVariation[];
  variations_count?: number;
  lowest_price?: Pick<CatalogPrice, 'price_kobo' | 'currency' | 'formatted'> | null;
  recommendations?: CatalogProductRecommendation[];
  created_at?: string | null;
  updated_at?: string | null;
}

export interface CatalogProductRecommendation {
  id: number;
  base_product_id: number;
  recommended_product_id: number;
  sort_order: number;
  is_active: boolean;
  recommended_product: {
    id: number;
    name: string;
    slug: string;
    is_published: boolean;
    image_url: string | null;
  };
  created_at?: string | null;
  updated_at?: string | null;
}

export interface CatalogOption {
  value: string;
  label: string;
}

export interface CatalogAuditEntry {
  id: number;
  event: string;
  actor: string | null;
  created_at: string | null;
  metadata: Record<string, unknown> | null;
}
