# Unit 046 — Recommendation Cross-Platform Integration and Acceptance (Monolith Verification)

**Date:** 2026-12-24
**Scope:** Main Laravel monolith verification only. NativePHP/mobile repository evidence is **out of scope** for this run per instruction (separate repository; no mobile code created here).
**API contract:** `/api/v1` (product recommendations + cart recommendations).

## Verified (Monolith)

### 1. Recommendation management (Units 041–042)
- Admin creates/orders/activates/deactivates/removes one-directional associations via `ProductRecommendationController`; catalog audits recorded; `permission:catalog.manage` gate enforced.
- DB migration enforces unique `(base_product_id, recommended_product_id)` and `restrictOnDelete` on both product FKs (no cascade deletion of either product).

### 2. Public API contracts (Unit 043)
- `GET /api/v1/products/{product}/recommendations`: active, eligible, published, in configured order, max 4, current price/availability via existing Pricing/Catalog/Inventory services; 404 for invalid/unpublished base.
- `GET /api/v1/customer/cart/recommendations`: aggregated from cart, de-duplicated, excludes cart products, max 4 (Sanctum `customer:access`).
- Covered by `RecommendationRetrievalTest` (7 tests / 25 assertions).

### 3. Web journeys (Units 044–045)
- Product detail "Complete Your Meal" section and cart "Complete Your Meal" section add via existing `/cart/items`; failures are non-critical and do not block rendering, cart editing or checkout.

### 4. Invariants verified by `RecommendationIntegrationVerificationTest` (7 tests / 19 assertions)
- **Product deletion protection:** deleting a product referenced by a recommendation throws a foreign-key violation (FK `restrictOnDelete`); both base and recommended products remain.
- **Purchasing independence:** creating/activating a recommendation never auto-adds to cart (cart stays empty); a product with an active recommendation remains fully purchasable; deactivating/removing a recommendation does not change purchasability or current price/availability.
- **Order/cart snapshots unaffected:** creating and removing associations around an ordered product leaves `OrderItem` snapshot fields (`product_name`, `unit_price_kobo`, `line_total_kobo`) and the order total unchanged.
- **Graceful/non-blocking:** retrieval returns `200` with an empty `recommendations` array when nothing is eligible (not an error); cart API returns `200` empty for an empty cart. Controllers additionally catch exceptions and return empty lists so browsing, cart and checkout are never blocked.

## Regression / suites run
- Full backend suite: **249 tests / 2,502 assertions — pass** (includes all prior units 002–045 and the new verification file).
- `npm run types:check` — clean; `npm run build` — succeeds; `vendor/bin/pint --dirty --format agent` — clean.

## Accepted limitations / recorded decisions
- **Mobile (NativePHP) release evidence:** not produced here (separate repository; excluded per instruction). Cross-platform parity is asserted at the API-contract level; device/platform matrix and mobile build sign-off remain a separate-repo release gate.
- **Frontend automated interaction tests:** no frontend test harness exists in this repository; frontend verified via `types:check` + `build` and manual patterns (no new harness introduced to avoid scope creep).
- **`vp check` formatting:** reports a pre-existing project-wide 2-vs-4-space inconsistency across many untouched files; not introduced by this unit.

## Blockers
- None for the monolith verification. Mobile release evidence is a known separate-repo dependency, deliberately excluded from this unit's scope.

## Sign-off (monolith)
Recommendation management, API contract, web journeys and the invariants above are verified with no critical regression in catalogue, pricing, inventory, cart or checkout. Mobile evidence: deferred to the separate repository.
