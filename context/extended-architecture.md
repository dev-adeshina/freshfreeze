# FRESH FREEZE — Extended Architecture (Product Recommendations, Cross-Selling and Add-On Sales)

## 1. Scope
Extends `architecture.md`. No microservices, new infrastructure, or separate catalogue. Reuses existing Catalog, Inventory, Cart, Order, Pricing domains.

## 2. Domain Ownership
- Catalog owns product-to-product recommendation associations.
- New table `product_recommendations`: `base_product_id`, `recommended_product_id`, `sort_order`, `is_active`, timestamps. Unique on (base_product_id, recommended_product_id). One-directional by default.
- No `is_add_on` column; categories classify products.

## 3. Data Model Additions
- `product_recommendations` (many-to-many between products). Associations must not cascade-delete either product.

## 4. API Additions (additive, backward-compatible)
- `GET /api/v1/products/{product}/recommendations` (public) returns active recommended products with current price/availability (limited).
- Admin CRUD under `/admin/products/{product}/recommendations` (permission-gated).

## 5. Invariants Added
- A product must never become unpurchasable because a recommendation was removed.
- Recommendation association must not cascade-delete either product.
- Cart/order snapshots are unaffected by recommendation changes.
- Customers explicitly choose recommended products and quantities; no auto-add.

## 6. Decisions Applied
- One-directional associations by default.
- Admin-managed associations.
- Display on product detail and cart; limited count in customer UI.
- Reuse existing categories; introduce grocery/cooking-ingredient categories only where necessary.

## 7. Unresolved Questions
- Exact customer-facing limit for displayed recommendations.
- Whether recommendations should be editable per-variation or only per-product.
- Export/reporting needs for recommendation performance (deferred).
