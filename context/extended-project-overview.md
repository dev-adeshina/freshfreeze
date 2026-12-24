# FRESH FREEZE — Extended Project Overview (Product Recommendations, Cross-Selling and Add-On Sales)

## 1. Purpose
Extends `project-overview.md` to support complementary products (cooking ingredients, groceries, add-ons) alongside frozen proteins, with recommendation/cross-sell associations that do not make products dependent on one another.

## 2. Product Catalogue (refinement of §4.2)
- Complementary products (ingredients, groceries, add-ons) are normal catalogue products. No separate add-on catalogue.
- No `is_add_on` flag. Classification uses existing product categories (reuse; introduce grocery/cooking-ingredient categories only where necessary).
- Products remain independently purchasable regardless of recommendation associations.

## 3. Recommendation Associations
- One-directional by default: a base product may recommend other products.
- Administrators manage recommendation associations (create, reorder, activate/deactivate, delete).
- Recommendations are suggestions only. Customers must explicitly choose and set quantities; never auto-added to cart.
- Displayed on product detail pages and in the cart, limited to a reasonable number in the customer interface while admins may configure multiple.

## 4. Inventory, Pricing, Cart, Checkout, Orders (§4.3, §4.5)
- All products use the existing pricing, inventory, cart, checkout and order processes. No bundle pricing.

## 5. Success Criteria Addition
- An add-on product can be browsed, purchased, and inventoried independently of any recommendation.
- Removing a recommendation association does not affect either product's catalogue/availability or historical orders.

## 6. Out of Scope (unchanged)
No AI-driven recommendations, bundle pricing, multi-vendor, or subscriptions.

## 7. Open Assumptions
- Recommendation associations are admin-managed.
- No automatic cart additions.
