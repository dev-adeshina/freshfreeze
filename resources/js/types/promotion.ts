export interface PromotionalPackageContent {
  product_variation_id: number;
  product_id: number | null;
  product_name: string;
  variation_name: string;
  sale_unit: string;
  quantity_per_package: string;
  quantity: string;
  unit_price_kobo: number | null;
  unit_price_formatted: string | null;
  line_total_kobo: number;
  line_total_formatted: string | null;
  in_stock: boolean;
}

export interface PromotionalPackage {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  status: string;
  status_label: string;
  publish_starts_at: string | null;
  publish_ends_at: string | null;
  discount_type: string;
  discount_value: string;
  discount_label: string;
  regular_unit_price_kobo: number;
  regular_unit_price_formatted: string | null;
  discount_per_unit_kobo: number;
  discount_per_unit_formatted: string;
  unit_price_kobo: number;
  unit_price_formatted: string | null;
  currency: string;
  contents: PromotionalPackageContent[];
  is_available: boolean;
  issues: string[];
  is_publicly_available?: boolean;
}

export interface QuotationRequestRecord {
  id: number;
  customer_id: number;
  customer_name: string;
  customer_phone: string;
  customer_email: string | null;
  subject: string;
  request_details: string;
  status: string;
  status_label: string;
  review_notes: string | null;
  reviewed_by: number | null;
  reviewer_name: string | null;
  reviewed_at: string | null;
  created_at: string | null;
}
