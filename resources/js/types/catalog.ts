export interface CatalogCategory {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  is_active: boolean;
  sort_order: number;
  created_at?: string | null;
  updated_at?: string | null;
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
  created_at?: string | null;
  updated_at?: string | null;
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
