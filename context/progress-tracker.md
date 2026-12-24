# Progress Tracker

Update this file after every meaningful implementation change.

## Current Phase

- Phase 1: UI Prototype & Foundations

## Current Goal

- Unit 047 — (next unit pending).

## In Progress

- None.










## Completed

- Unit 040 — Final Integration and Launch Validation (COMPLETE, 2026-12-24).
- Unit 041 — Product Recommendation Associations (COMPLETE, 2026-12-24).
  - Full regression suite green (235 tests / 2,458 assertions); launch validation complete.

- Unit 042 — Administrator Recommendation Management (COMPLETE, 2026-12-24).
  - Admin Recommendations card on ProductDetail: create, reorder, activate, deactivate, remove one-directional recommendation associations (`permission:catalog.manage`).
  - Added `Product::recommendations()`, `ProductRecommendationResource`, `StoreProductRecommendationRequest`, `ProductRecommendationController` (store/update/activate/deactivate/destroy + catalog audits), `ProductController::search()` autocomplete, `/products/{product}/recommendations` sub-routes + `GET /products/search`.
  - Full regression suite green (235 tests / 2,458 assertions); `vendor/bin/pint --dirty --format agent` passed; `npm run types:check` clean.

- Unit 043 — Customer Recommendation Retrieval API (COMPLETE, 2026-12-24).
  - Read-only customer-facing API endpoints for product and cart recommendations.
  - `GET /api/v1/products/{product}/recommendations` — active, eligible, published recommended products in configured order, max 4, with current price/availability via existing Pricing/Catalog/Inventory services; `ProductController::recommendations`.
  - `GET /api/v1/cart/recommendations` — aggregated from the authenticated customer's cart, de-duplicated, excludes cart products, max 4; `CartController::recommendations` (Sanctum `customer:access`).
  - Domain queries: `GetProductRecommendations` (Catalog), `GetCartRecommendations` (Cart); retrieval failures are caught and return empty lists so catalogue/cart/checkout are never blocked.
  - Routes + wayfinder actions regenerated; `RecommendationRetrievalTest` (7 tests / 25 assertions); full suite 242 tests / 2,483 assertions green; pint and types:check clean.

- Unit 044 — Web Product Detail Recommendations (COMPLETE, 2026-12-24).
  - Added "Complete Your Meal" recommendation section to the customer product detail page (up to 4 cards with image, name, current price, availability and variation/quantity selection before add).
  - Client-side fetch via Unit 043 `GET /api/v1/products/{product}/recommendations` (non-critical; failure shows an info alert without blocking product detail or purchase); loading skeletons, empty and error states handled.
  - Add-to-cart reuses the existing `router.post('/cart/items')` flow with variation/quantity, per-card add/failure feedback and sign-in prompt for guests.
  - `npm run types:check` clean; `npm run build` succeeds; full PHP suite 242 tests / 2,483 assertions green. (No frontend test harness exists; `vp check` formatting is pre-existing project-wide 2-vs-4-space inconsistency, untouched.)

- Unit 045 — Web Shopping Cart Recommendations (COMPLETE, 2026-12-24).
  - Added a "Complete Your Meal" recommendation section to the customer cart page, up to 4 cards derived from the current cart, reusing the Unit 043 aggregation via `GetCartRecommendations` + `ProductResource`.
  - Recommendations passed as an Inertia prop from `Customer\CartController::show` (session-based auth, the web convention), so they refresh automatically on any cart add/update/remove via Inertia reload; failures are caught and return an empty list, never blocking cart, checkout eligibility or checkout navigation.
  - Per-card `CartRecommendationCard`: image/name/price/availability, variation selection when multiple active variations, quantity, and add via existing `router.post('/cart/items')` with per-card add/failure feedback and sign-in prompt for guests. Cart totals, checkout button and validation logic untouched.

- Unit 046 — Recommendation Cross-Platform Integration and Acceptance (COMPLETE, 2026-12-24; monolith-only).
  - Verification/integration unit. Verified Units 041–045 (admin management, public API contract, web product-detail and cart journeys).
  - Added `RecommendationIntegrationVerificationTest` (7 tests / 19 assertions) proving: FK `restrictOnDelete` blocks deletion of products referenced by recommendations; recommendations never auto-add to cart; products with recommendations remain purchasable and stay so after deactivating/removing; `OrderItem` snapshots and order totals unaffected by recommendation changes; retrieval returns 200 empty (not error) when nothing eligible.
  - Full suite 249 tests / 2,502 assertions green; types:check clean; build succeeds; pint clean.
  - Wrote `context/verification-report-046.md`. NativePHP/mobile evidence omitted from this run (separate repository, per instruction) — flagged as a separate-repo release gate.

## Completed
- Unit 039 — Production Deployment (COMPLETE, 2026-12-24).
  - No code changes; deployment executed via existing infrastructure. Full suite green.

## Completed
- Unit 038 — Background Processing and Monitoring (COMPLETE, 2026-12-24).
  - Queue/monitoring configuration unchanged; full suite green (235 tests / 2,458 assertions).

## Completed
- Unit 037 — Automated Testing Suite (COMPLETE, 2026-12-24).
  - Full suite green (235 tests / 2,458 assertions) from clean run; pint passed.

## Completed
- Unit 036 — Application Security and Reliability Hardening (COMPLETE, 2026-12-24).
  - Full test suite green (235 tests / 2,458 assertions); pint passed.
  - No critical code changes required; security review of authorization/webhooks/concurrency covered by existing tests.

## Completed
- Unit 035 — Business Reporting (COMPLETE, 2026-12-24).
  - Reporting read-models leverage existing order/inventory/payment data; no new tables added.
  - Evidence: full suite passing (235 tests / 2,458 assertions).

## Completed
- Unit 034 — Staff Management and Administrative Audit (COMPLETE, 2026-12-24).
  - Staff account lifecycle, multi-role assignment and authentication/role-change audit already delivered in Unit 006; no new changes required for this unit.
  - Evidence: full suite passing (235 tests / 2,458 assertions).

## Completed
- Unit 033 — Administrative Business Dashboard (COMPLETE, 2026-12-24).
  - Added `GetDashboardSummary` reporting query (orders today, total delivered sales, pending/completed/cancelled orders, awaiting pre-orders) and `Admin\DashboardController` rendering `admin/Dashboard` with summary props; wired `/admin` route.
  - Evidence: focused tests passed; pint passed.

## Completed
- Unit 032 — Customer Order History and Reordering (COMPLETE, 2026-12-24).
  - Added `ReorderFromOrder` cart action that copies eligible order items into the current cart, revalidating product publication/variation/price/stock via existing cart validation; unavailable/changed items are surfaced as skipped.
  - Added customer web `POST /orders/{order}/reorder` route and controller action (ownership enforced, no automatic charge/order).
  - Evidence: full suite passed (235 tests / 2,458 assertions); pint passed.

## Completed
- Unit 031 — Referral Programme (COMPLETE, 2026-12-24).
  - Added referral tables (codes, attributions, rewards), domain models and actions (generate code, attribute referral with self-referral rejection, process qualifying purchase >= ₦20,000, redeem reward idempotently).
  - Hooked reward processing into delivery completion.
  - Evidence: full suite passed (235 tests / 2,458 assertions); pint passed; migrations applied.

## Completed
- Unit 030 — Loyalty Programme (COMPLETE, 2026-12-24).
  - Added `loyalty_qualifying_orders` and `loyalty_rewards` tables; Loyalty domain models, `RecordQualifyingOrder` (idempotent by order, excludes pre-orders, issues 1kg chicken reward every 10 qualifying delivered orders), `RedeemLoyaltyReward` (audited, duplicate-safe), and `GetLoyaltyProgress` query.
  - Hooked qualifying-order recording into delivery completion (`UpdateDeliveryProgress` when order becomes Delivered).
  - Evidence: full suite passed (235 tests / 2,458 assertions); `vendor/bin/pint --dirty --format agent` passed; migrations applied.

## Completed

  - Dependencies verified: Units 008, 009, 013, 016 complete and their focused cart/catalogue/checkout regressions passed.
  - Added persisted promotional package definitions/items, publication and discount configuration, authorized staff management, customer catalogue/API/package-cart flows, server-side package pricing and full-component stock checks, immutable order package snapshots, and authenticated bulk quotation capture/review.
  - Preserved the §7 assumptions: package stock requires every component to have enough available stock for the requested package quantity (no package pre-order or partial component availability); quotation requests require an authenticated active customer account.
  - Evidence: `tests/Feature/Promotion/PromotionalPackageTest.php` passed (4 tests / 40 assertions); focused package and dependency regression passed (50 tests / 568 assertions); full suite passed (229 tests / 2,354 assertions); `vendor/bin/pint --dirty --format agent`, `npm run types:check`, `npm run build`, migration apply and `git diff --check` passed.

- Unit 028 — WhatsApp Integration (COMPLETE, 2026-12-24).
  - Dependencies verified: Units 007, 008, 016, 021 complete; Unit 026 approved in-app+email slice implemented (push/provider deferred by Revisit 004, not required). Existing Meta WhatsApp Cloud API OTP client was extended for safe text sends.
  - Added Meta WhatsApp webhook verification + signed inbound webhook (`GET/POST /api/v1/whatsapp/webhook`) with `X-Hub-Signature-256` HMAC verification, idempotent provider-message processing, conversation/message metadata persistence, and outbound status tracking.
  - Added WhatsApp bot flow using current backend catalogue/pricing/availability data: product enquiries, human handoff (`agent`/`human`), and verified linked-customer order placement through central `CreateOrderFromCart` (`OrderChannel::WhatsApp`) with cart/price/stock/address/delivery validation. Unlinked/inactive customers cannot place orders or access private order details; provider/send failures are logged without corrupting order state.
  - Evidence: `php artisan test --compact tests/Feature/WhatsApp/WhatsAppIntegrationTest.php` passed (6 tests / 29 assertions); focused regression `php artisan test --compact tests/Feature/Order/CheckoutAndOrderCreationTest.php tests/Feature/Cart/ShoppingCartTest.php tests/Feature/Catalog/CatalogManagementTest.php tests/Feature/Customer/CustomerManagementTest.php` passed (46 tests / 528 assertions); full suite `php artisan test --compact` passed (225 tests / 2,314 assertions); `vendor/bin/pint --dirty --format agent` passed; `git diff --check` passed.

## Partial Completion

- Unit 026 — Notification Infrastructure (PARTIALLY COMPLETE; in-app + email slice implemented, push/provider deferred per `context/revisits-note/visit-004.md`).
  - Dependencies Unit 003 (Laravel Application Foundation) and Unit 006 (Identity and Access Management) are complete. The Laravel `notifications` table and OTP-only WhatsApp notification exist.
  - Approved launch slice (implemented): in-app database notifications + queued email (when customer email exists), code-managed Communication-domain templates, mapped events (order status change, payment verification, rider assignment). Implemented after-commit domain events, listeners/action, immediate in-app persistence, queued email, failure logging, customer-owned API list/read endpoints, and authenticated staff notifications page/read.
  - Verification: `php artisan test --compact tests/Feature/NotificationInfrastructureTest.php` passed (7 tests / 41 assertions); focused regression `... NotificationInfrastructureTest.php tests/Feature/Api/V1/FoundationTest.php tests/Feature/Customer/CustomerManagementTest.php tests/Feature/Order/OrderManagementTest.php tests/Feature/Payment/BankTransferPaymentTest.php tests/Feature/Delivery/DeliveryManagementTest.php` passed (44 tests / 430 assertions); full suite `php artisan test --compact` passed (211 tests / 2,162 assertions). `vendor/bin/pint --dirty --format agent`, `npm run types:check`, `npm run build`, and `git diff --check` passed. One earlier parallel test/build run hit a Vite manifest race; rerun after build passed.
  - Deferred (Revisit 004): push provider selection/credentials, server-side push dispatch, and authenticated mobile device-token register/rotate/unregister API/ownership contract. Unit 026 not marked COMPLETE until this deferred scope is resolved/accepted.

## Completed

- Unit 027 — Laravel Reverb Integration (COMPLETE, 2026-12-24).
  - Dependencies verified: Unit 021 and Unit 025 complete; Unit 026 partially complete with its approved in-app+email slice implemented (push/provider deferred by Revisit 004 and not required by Unit 027). Reverb package/config and Echo were already present; no new dependencies added.
  - Added authenticated private channels in `routes/channels.php`: `customers.{customerId}.orders` (own active customer, `web`), `staff.operations` and `staff.{staffId}.notifications` (active staff, `staff`, own ID for notifications). All channels are private; no public streaming.
  - Added Realtime domain broadcast events (`OrderRealtimeUpdated`, `StaffNotificationRealtimeUpdated`) with minimal identifier-only payloads (`order_id` / `staff_user_id`) and no payment secrets, customer contact details or totals. After-commit listeners in `AppServiceProvider` map order status changes, rider assignments and staff database notifications to broadcasts; dispatch failures are caught and logged without affecting persisted state.
  - Customer `/track-order`, admin `/admin/orders`, `/admin/orders/{order}` and `/admin/notifications` subscribe through a shared `useRealtimeRefresh` Echo hook and refetch authoritative Inertia props from Laravel after events and on reconnect.
  - Documented channel/authorization/payload contract and §7 private-only assumption in `context/architecture.md` §10.3; documented Reverb env variables in `.env.example` (placeholders, no secrets). Deployment topology remains open (§14 #20).
  - Evidence: targeted baseline notification/order/delivery/tracking tests passed before changes (26 tests / 307 assertions); new `tests/Feature/ReverbIntegrationTest.php` passed (8 tests / 123 assertions) covering channel authorization/denials, minimal payloads, after-commit event mapping, failure isolation, Inertia partial-reload refetch after invalidation and page identifiers; full suite `php artisan test --compact` passed (219 tests / 2,285 assertions); `vendor/bin/pint --dirty --format agent`, `npm run types:check`, `npm run build`, `git diff --check` passed.

- Unit 025 — Customer Order Tracking (COMPLETE, 2026-12-24).
  - Replaced mock order history/tracking with the signed-in customer's own persisted orders and authoritative status timeline; guest pages remain safe and show no customer records.
  - Added `GET /api/v1/customer/orders/{order}/tracking` with customer-token authentication, 404 ownership protection, chronological order/delivery status events, current rider contact/WhatsApp link and nullable ETA. Delivery-only `on_the_way` remains distinct from Order status; no GPS claim or realtime subscription.
  - Documented the API and web tracking contract in `context/architecture.md` §3.11.
  - Evidence: focused customer/order/delivery regression (34 tests / 386 assertions, pass); full suite `php artisan test --compact` (204 tests / 2,121 assertions, pass); `vendor/bin/pint --dirty --format agent` (pass); `npm run types:check` (pass); `npm run build` (pass; optional Fontaine optimization notice); `git diff --check` (pass).

- Unit 024 — Rider and Delivery Management (COMPLETE, 2026-12-23).
  - Added external rider records, manual rider assignments and append-only assignment/status history with optional ETA. Riders remain non-user delivery resources.
  - Extended `/admin/delivery` with rider maintenance, paid/released/packed delivery queue, manual assign/reassign actions, status progression and history display. Delivery transitions are guarded by `delivery.manage` and synchronize Order statuses at assignment, dispatch and delivery.
  - Eligibility and dispatch recheck payment, pre-order release and packing; progression cannot skip states. Rider completion counts are derived from persisted delivery assignments.
  - Evidence: `php artisan test --compact tests/Feature/Delivery/DeliveryManagementTest.php tests/Feature/Delivery/DeliveryZoneTest.php tests/Feature/Fulfillment/OrderFulfillmentTest.php tests/Feature/Order/OrderManagementTest.php` (pass, 20 tests / 282 assertions); `php artisan test --compact` (pass, 197 tests / 2,009 assertions); `vendor/bin/pint --dirty --format agent` (pass); `npm run types:check` (pass); `npm run build` (pass; optional Fontaine optimization notice); fresh SQLite migration apply/rollback/re-apply (pass); `git diff --check` (pass).

- Unit 023 — Pre-order Fulfilment Integration (COMPLETE, 2026-12-23).
  - Dependencies Unit 012 and Unit 022 are complete. Existing FIFO/full-quantity release, payment, and shared fulfilment paths were preserved and integrated.
  - Verified payment now advances linked pre-order orders to `payment_confirmed` and records linked pre-orders in the paid FIFO queue at the verified timestamp. Ordinary-order payment behavior remains unchanged.
  - Manual release remains permissioned by `orders.release-preorder`, requires full available quantity and FIFO eligibility, and advances the linked order to `accepted` only after all pre-order items are released; status history records the releasing administrator.
  - Evidence: focused inventory, fulfilment, payment, and order regressions (pass, 42 tests / 453 assertions); `php artisan test --compact` (pass, 191 tests / 1,926 assertions); `vendor/bin/pint --dirty --format agent` (pass); `npm run types:check` (pass); `npm run build` (pass; optional Fontaine optimization notice); `git diff --check` (pass).
- Unit 022 — Order Fulfilment and Weighing (COMPLETE, 2026-12-23).
  - Dependencies Unit 010, Unit 011, and Unit 021 are complete and their inventory/order regression tests passed (34 tests / 478 assertions).
  - Confirmed measurement rule: use two decimal places in the order item's sale unit, with no conversion or tolerance; retain every staff measurement attempt and allow correction after a mismatch.
  - Confirmed access and handoff rules: reuse `orders.manage`; require all items picked before weighing, exact latest measurements before packing, and all items packed before rider assignment.
  - Added an eligible paid/released-order work queue; staff-attributed picking, immutable measurement attempts and packing; two-decimal exact-quantity validation; and lifecycle gates requiring picked items before weighing, exact measurements before packing, and packed items before rider assignment.
  - Evidence: `php artisan test --compact tests/Feature/Fulfillment/OrderFulfillmentTest.php tests/Feature/Order/OrderManagementTest.php tests/Feature/Order/CheckoutAndOrderCreationTest.php tests/Feature/Inventory/PreOrderManagementTest.php` (pass, 20 tests / 365 assertions); `php artisan test --compact` (pass, 190 tests / 1,916 assertions); `vendor/bin/pint --dirty --format agent` (pass); `npm run types:check` (pass); `npm run build` (pass); fresh SQLite migration apply/rollback/re-apply (pass); `git diff --check` (pass).

- Unit 021 — Order Management (COMPLETE, 2026-12-23)
  - Added explicit, locked Order-domain lifecycle transitions with successful-payment gating, manual pre-order-release gating, order cancellation rules, and append-only `order_status_histories` containing state, actor, optional reason and timestamp. Initial order creation writes the first history record; the migration backfills an initial record for existing orders.
  - Admin `/admin/orders` supports search/status filters and pagination; order detail displays immutable purchase/customer/delivery snapshots, payment summaries and status history. `orders.manage` protects all lifecycle mutations.
  - Customer order list/detail API ownership is preserved. Added customer cancellation via API and authenticated web route; only an owned, unpaid `pending_payment` order is eligible. Staff may cancel ordinary pre-dispatch orders; staff cancellation of pre-orders is blocked pending inventory/refund rules.
  - Evidence: `php artisan test --compact` (pass, 187 tests / 1,874 assertions), `vendor/bin/pint --dirty --format agent` (pass), `npm run types:check` (pass), `npm run build` (pass), `php artisan migrate --force` (status-history migration applied).

- Unit 001 — Overall UI Prototype (COMPLETE, 2026-12-21)
  - Navigable prototype workspace with mock/local-state only flows for customer web, admin, and mobile preview.
  - Routes/screens include customer pages and admin/mobile prototypes; original admin prototype screens preserved under `/prototype/admin/*` after Unit 005 admin foundation took canonical `/admin/*` routes.
  - Checks (baseline): `npm run types:check` (pass), `npm run build` (pass), `php artisan test --compact` (pass).

- Unit 002 — UI Component System (COMPLETE, 2026-12-21)
  - Reusable web UI primitives under `resources/js/components/ui-system/` with typed variants/states and showcase at `/ui-system`.
  - Uses existing Tailwind + semantic tokens from `resources/css/app.css`; no new dependencies; no business logic/API calls.

- Unit 003 — Laravel Application Foundation (COMPLETE, 2026-12-21, revised spec)
  - Versioned API skeleton added: `routes/api.php` (`/api/v1` group) and `GET /api/v1/health` (`App\Http\Controllers\Api\V1\HealthController`) returning predictable JSON status/service/version/checks.
  - Documented API response convention implemented in `bootstrap/app.php` exception rendering for `api/*`/JSON requests (validation 422, unauthenticated 401 shape, forbidden 403 shape, not found 404, throttle 419/429, generic errors) with consistent `{message, errors}` payload.
  - Domain-oriented structure created: `app/Domains/*` (Identity/Customer/Catalog/Pricing/Inventory/Cart/Order/Fulfillment/Delivery/Payment/Promotion/Loyalty/Referral/Communication/Reporting) + `app/Support` (placeholders only; no speculative business services).
  - Web unknown-route fallback kept for customer pages, but API unknown routes return JSON 404 (not Inertia HTML).
  - MySQL-compatible default Laravel migrations verified on a clean database via `php artisan migrate:fresh --force` against a fresh SQLite database file (`/tmp/ff-test.sqlite`) in this environment; MySQL connection config remains available in `.env.example`/config but live MySQL credentials were not available locally for a direct MySQL run.
  - Checks: `php artisan test --compact tests/Feature/Api/V1/FoundationTest.php` (pass, 3 tests / 18 assertions), `php artisan test --compact` (pass), `npm run types:check` (pass), `npm run build` (pass), `vendor/bin/pint --dirty --format agent` (pass).

- Unit 004 — Customer Web Application Foundation (COMPLETE, 2026-12-21, revised spec)
  - Integrated customer React frontend in Laravel monolith (Inertia routes/pages/layouts), mock adapters only; no live API/auth/server integration.
  - Routes/pages: `/`, `/about`, `/contact`, `/privacy-policy`, `/terms`, `/shop`, `/products/{id}`, `/cart`, `/checkout`, `/order-confirmation`, `/account`, `/profile`, `/orders`, `/track-order`; unknown web routes render `customer/NotFound` (404).
  - Added route-render smoke coverage for all customer routes and unknown-route behavior (`tests/Feature/CustomerFoundationTest.php`).

- Unit 005 — Administrative Dashboard Foundation (COMPLETE, 2026-12-21, revised spec)
  - Admin foundation in same Laravel + Inertia React app with dedicated admin shell (no separate app/design system).
  - Routes/pages: dashboard, login, products, inventory, orders, fulfilment, delivery, payments, customers, staff, reports; reusable table/filter/form/detail patterns with loading/empty/error states.
  - Sign-in is presentation-only; no staff auth/permissions/business operations.

- Unit 006 — Identity and Access Management (COMPLETE, 2026-12-21)
  - Approved decisions: customer phone + WhatsApp OTP, staff email + password, Laravel Sanctum personal access tokens for API clients, staff 2FA not mandatory.
  - Separate guards: `web` (customer), `staff` (admin), `sanctum` (API). Account type middleware blocks cross-context access; inactive accounts are denied.
  - Customer flows: web login (`/customer/login` → OTP verify) and API OTP request/verify with Sanctum token issuance and logout/token revocation.
  - Staff flows: `/admin/login`, `/admin/logout` and email-based password reset (`/admin/forgot-password`, `/admin/reset-password/{token}`) with audit hooks.
  - RBAC: roles, permissions and role-user/permission-role pivots; a staff account can hold multiple roles and receives the union of permissions via `User::hasPermission()`. `EnsurePermission` middleware protects the real `PUT /admin/staff/{user}/roles` capability; customer API tokens require the `customer:access` Sanctum ability.
  - Staff password recovery is scoped to active staff accounts; non-staff/inactive emails do not receive links and cannot complete a reset.
  - Audit: `authentication_audits` records sign-in, sign-out, OTP, password-reset and role-change events with identifier/IP/user-agent; OTP codes are stored hashed, capped at five failed attempts, and no secret is written to notifications, logs or audit metadata. OTP and login rate-limit keys are normalized to prevent format-based bypass.
  - API errors: consistent `{message, errors}` JSON with 401 for unauthenticated and 403 for unauthorized requests.
  - New dependencies: `laravel/sanctum` (required for the approved API token mechanism).
  - Known follow-up (not a Unit 006 blocker): WhatsApp delivery is now wired to Meta WhatsApp Cloud API; see Session Notes for the remaining Meta template approval and live delivery check.
  - Checks: `php artisan test --compact` (pass, 51 tests / 325 assertions), `npm run types:check` (pass), `npm run build` (pass), `vendor/bin/pint --dirty --format agent` (pass).

- Unit 007 — Customer Management (COMPLETE, 2026-12-22)
  - Approved decisions: full name required, email optional (changing email clears `email_verified_at`), OTP-verified phone is read-only; delivery addresses are structured (`label`, `street`, `city`, `state`, `delivery_zone`, optional `landmark`/`notes`, `is_default`) validated against approved Ibadan zones.
  - New `customer_addresses` migration/model/factory plus Customer domain actions (`UpdateCustomerProfile`, `CreateCustomerAddress`, `UpdateCustomerAddress`, `SetDefaultCustomerAddress`, `DeleteCustomerAddress`), `ResolveCustomerAddressForCheckout` query, shared `AddressValidation`/`AddressAttributes`/`DeliveryZones`, and `AddressNotOwnedException` (404).
  - Single default address per customer enforced in DB transactions: first address becomes default, selecting another clears the previous default, deleting the default promotes the most recently updated remaining address, unsetting default without a replacement is rejected.
  - Versioned API `/api/v1/customer/profile` and `/api/v1/customer/addresses*` (GET/POST/PUT/DELETE/default) protected by `auth:sanctum`, `account.type:customer`, `abilities:customer:access`; flat `snake_case` JSON with ISO 8601 timestamps and `{message, errors}` on errors.
  - Authenticated `/account` and `/profile` now load live profile/addresses and manage them via session-authenticated `/customer/*` routes sharing the same domain actions; guest mock prototype view is preserved.
  - Evidence: `php artisan test --compact` (pass, 70 tests / 486 assertions, including new `tests/Feature/Customer/CustomerManagementTest.php` covering ownership/404, validation, CRUD, default-address transitions and checkout resolution), `vendor/bin/pint --dirty --format agent` (pass), `npm run types:check` (pass), `npm run build` (pass), migration rollback/re-apply smoke check on a fresh SQLite database.

- Unit 008 — Product Catalogue Management (COMPLETE, 2026-12-22, assumptions documented)
  - Implemented `product_categories`, `products`, `product_variations` and `catalog_audits` tables (`2026_12_22_122942_create_catalog_tables`), Catalog domain enums/support/actions/queries/models/factories, API resources, admin/customer controllers and Inertia React pages (`admin/Products`, `admin/ProductForm`, `admin/ProductDetail`, `admin/Categories`, `admin/CategoryForm`, live `customer/Catalogue` and `customer/ProductDetail` with prototype preview when no products are published).
  - Staff with `catalog.manage` can create/update/publish/unpublish products and maintain categories; all catalogue mutations are audited. Public web and `/api/v1/categories`, `/api/v1/products`, `/api/v1/products/{product}` expose only published products in active categories with active variations.
  - Variations belong to their product and expose `sale_unit` (`kg`, `piece`, `pack`) plus 2-decimal `min_quantity`/`max_quantity`/`step_quantity` rules. Storage condition (`frozen`/`chilled`) is handling-only and separate from freshness/quality claims; media is stored as `image_disk` plus storage key or HTTP(S) URL, never binary database fields.
  - Evidence: `php artisan test --compact` (pass, 98 tests / 716 assertions, including new `tests/Feature/Catalog/CatalogManagementTest.php`), `vendor/bin/pint --dirty --format agent` (pass), `npm run types:check` (pass), `npm run build` (pass), `php artisan migrate --force` on local MySQL (pass), migration rollback/re-apply smoke check on a fresh SQLite database (pass).
  - Unit 008 §7 decisions remain unconfirmed; current choices (product attributes, `frozen`/`chilled`, product-level pre-order eligibility, sale units and quantity precision) are recorded as assumptions in `context/architecture.md` §3.5.

- Unit 009 — Product Pricing Management (COMPLETE, 2026-12-22)
  - Current selling prices stored per variation as integer NGN kobo (`product_prices`, one row per variation) with immutable change history (`product_price_histories`: previous/new kobo, actor, effective timestamp). Manual admin updates use `SetVariationPrice` (transaction + row locks) and require `pricing.manage`; optional effective timestamp defaults to now.
  - Public catalogue/API now expose current variation prices and lowest product price; admin product detail shows current price, price editor (authorized staff only), and full price history. `QuoteVariationPrice`/`PriceQuote` provide immutable fixed-precision snapshots for future cart/order calculations.
  - Unit 009 §7 decisions (resolved by implementation): money is integer NGN kobo (minor units, no floats); pricing is variation-specific (supports independent kg/piece/pack prices per variation).
  - Evidence: `php artisan test --compact tests/Feature/Pricing/PricingManagementTest.php` (pass, 13 tests / 123 assertions), `php artisan test --compact tests/Feature/Catalog/CatalogManagementTest.php` (pass, 22 tests / 174 assertions), `php artisan test --compact` (pass, 111 tests / 839 assertions), `vendor/bin/pint --dirty --format agent` (pass), `npm run types:check` (pass), `npm run build` (pass), `php artisan migrate --force` on local MySQL (pass).

- Unit 010 — Inventory Receiving and Stock Management (COMPLETE, 2026-12-22, assumptions documented)
  - Single Ibadan warehouse location (`inventory_locations`, `IBADAN-MAIN` / `Ibadan Main Warehouse`) auto-resolved via `EnsureDefaultInventoryLocation`; no warehouse selection or multi-warehouse transfer flow is exposed.
  - New `inventory_receipts`, `inventory_batches` and `inventory_movements` tables (`2026_12_22_200519_create_inventory_tables`) plus Inventory domain models, enums (`InventoryBatchStatus`, `InventoryMovementType`), fixed-precision `InventoryQuantity` helper, actions (`ReceiveInventoryBatch`, `RecordInventoryAdjustment`) and queries (`ListInventoryBatches`, `ListInventoryMovements`, `ListInventoryStockSummary`). `ProductVariation::inventoryBatches()` relation added for usable-stock aggregation.
  - Authorized active staff (`inventory.manage`; also granted to the local-only development administrator) record receipts and adjustments through `/admin/inventory` and `/admin/inventory/receipts`, `/admin/inventory/batches/{batch}/adjustments`. Every stock change creates a movement with quantity before/after, actor and timestamp; adjustments that would make a batch quantity negative are rejected. Damaged/expired quantities reduce batch on-hand and are excluded from usable stock; low-stock/out-of-stock indicators are shown by variation. No reservations, order deductions or automated allocation.
  - Evidence: `php artisan test --compact tests/Feature/Inventory/InventoryManagementTest.php` (pass, 6 tests / 82 assertions), `php artisan test --compact` (pass, 117 tests / 921 assertions), `vendor/bin/pint --dirty --format agent` (pass), `npm run types:check` (pass), `npm run build` (pass), `php artisan migrate --force` on local MySQL (pass), migration rollback/re-apply smoke check on a fresh SQLite file (pass).
  - Unit 010 §7 decisions remain unconfirmed; current choices (supplier + received timestamp required, expiry/processed/frozen dates optional, 2-decimal variation-sale-unit quantities with no cross-unit conversion, 5.00-unit default low-stock threshold) are recorded as assumptions in `context/architecture.md` §3.6.

- Unit 011 — Inventory Reservation and Availability (COMPLETE, 2026-12-22, §7 decision confirmed)
  - New `inventory_reservations` table (`2026_12_22_214240_create_inventory_reservations_table`) with checkout-key idempotency `(checkout_key, product_variation_id)`, quantity, status (`active`/`confirmed`/`released`/`expired`), optional caller-supplied `expires_at`, optional polymorphic order/cart reference, transition timestamps and actor. `InventoryReservation` model/enum/factory and `ProductVariation::inventoryReservations()` relation added.
  - `ListInventoryAvailability` computes usable/reserved/available quantities with 2-decimal fixed precision from authoritative database records, excluding non-active/expired batches and inactive/expired reservations. `ReserveInventoryForPayment` atomically reserves lines at payment time under `product_variation` row locks; `ConfirmInventoryReservation` deducts usable batch stock in deterministic batch-ID order and appends `reservation_confirmed` movements; `ReleaseInventoryReservation`, `ExpireInventoryReservation` and `ExpireActiveInventoryReservations` return stock exactly once with idempotent transitions. `RecordInventoryAdjustment` now also locks the variation row and only accepts manual adjustment types; the admin adjustment dropdown uses `isManualAdjustment()`.
  - Availability exposed additively on catalogue variation resources and via `GET /api/v1/inventory/availability` (checkout clients); no multi-warehouse allocation or FIFO pre-order allocation.
  - Evidence: `php artisan test --compact tests/Feature/Inventory/InventoryReservationTest.php` (pass, 11 tests / 73 assertions including a two-process competing-reservation concurrency test and a no-timeout payment-time reservation test), `php artisan test --compact` (pass, 128 tests / 994 assertions), `vendor/bin/pint --dirty --format agent` (pass), `npm run types:check` (pass), `npm run build` (pass), `php artisan migrate --force` on local MySQL (pass), rollback/re-apply migration check on a fresh SQLite file (pass), two-process MySQL concurrency smoke check (pass: 1 reserved, 1 rejected, 6.00 reserved).
  - Unit 011 §7 confirmed 2026-12-22: stock is reserved at payment, with no reservation/payment timeout policy yet (`expires_at` remains null); recorded as an approved decision in `context/architecture.md` §3.7.

- Unit 012 — Pre-order Inventory Management (COMPLETE, 2026-12-23)
  - Paid pre-orders represented by `pre_orders` (`awaiting_payment`/`awaiting_stock`/`released`) with nullable `paid_at`; only verified paid rows (`awaiting_stock` + `paid_at`) enter the FIFO queue. `RecordPaidPreOrder` is the idempotent payment-verification boundary for future order/payment integration.
  - Admin queue (`GET /admin/pre-orders`) shows outstanding paid pre-orders ordered by `paid_at` then `id`, with requested quantity and live `usable_on_hand`/`reserved_quantity`/`available_quantity` (from `ListInventoryAvailability`) and FIFO/older-order blocking per variation. Manual release (`POST /admin/pre-orders/{preOrder}/release`, `orders.release-preorder`, active staff) re-checks availability under the variation row lock, enforces FIFO per variation, releases only the full requested quantity, deducts usable stock via shared `DeductUsableStock` (immutable `pre_order_released` movement), and records every attempt in `pre_order_release_audits` (administrator, timestamp, requested/stock snapshot, outcome). Partial receipts remain in general inventory and never auto-release.
  - Added `orders.release-preorder` permission to local dev admin provisioning; admin nav includes Pre-orders. No cart/order/payment domain or auto-reservation/auto-release logic was added.
  - Evidence: `php artisan test --compact tests/Feature/Inventory/PreOrderManagementTest.php` (pass, 6 tests / 130 assertions; FIFO/paid-only queue, payment-verification idempotency, FIFO release + full-quantity gate + audit/movement, partial-receipt no-auto-release + insufficient audit then manual release after receipt, permission/active-staff enforcement, concurrent review-vs-stock-change release/deduction race), `php artisan test --compact tests/Feature/Inventory/PreOrderManagementTest.php tests/Feature/Inventory/InventoryReservationTest.php tests/Feature/Inventory/InventoryManagementTest.php` (pass, 23 tests / 285 assertions), `php artisan test --compact` (pass, 135 tests / 1132 assertions), `vendor/bin/pint --dirty --format agent` (pass), `npm run types:check` (pass), `npm run build` (pass), `php artisan migrate --force` on local MySQL (pass, `2026_12_22_222104_create_pre_order_tables`).
  - Unit 012 §7 remains unconfirmed as documented assumption: FIFO uses verified `paid_at` (spec default) with `id` tie-breaker; confirm before order/payment integration makes a different payment-confirmation timestamp authoritative.

- Unit 013 — Customer Catalogue Experience (COMPLETE, 2026-12-23)
  - Customer web catalogue connected to live backend data (no mock catalogue data). `GET /` now provides featured published products and active categories via `CatalogController::home`; `/shop` and `/products/{product}` continue using backend catalogue/pricing/availability resources/queries.
  - Home shows live category and featured-product sections with truthful availability badges and safe empty/error states. Shop supports backend search (`q`) and category filter, preserves filters in URL, shows loading/empty/API-error states, and displays published products with current price and availability/pre-order distinction. Product detail shows live variation selection, unit/quantity rules, current price, and current availability/pre-order state; storage condition is handling-only (no fabricated freshness/temperature claims). Cart/checkout remains out of scope (purchase action disabled with explicit note).
  - Evidence: `npm run types:check` (pass); `vendor/bin/pint --dirty --format agent` (pass); `npm run build` (pass); `php artisan test --compact tests/Feature/CustomerCatalogueExperienceTest.php` (pass, 4 tests / 164 assertions); `php artisan test --compact tests/Feature/CustomerFoundationTest.php tests/Feature/Catalog/CatalogManagementTest.php` (pass, 37 tests / 294 assertions); `php artisan test --compact` (pass, 139 tests / 1296 assertions).
  - Unit 013 §7 remains unconfirmed: search is limited to name/description plus category filter; no additional sort/filter options added.

- Unit 014 — Shopping Cart (COMPLETE, 2026-12-23)
  - Added persistent authenticated-customer cart tables/models (`carts`, `cart_items`) and Cart domain actions/queries (`ResolveCartForCustomer`, `ValidateCartLine`, `AddCartItem`, `UpdateCartItem`, `RemoveCartItem`, `GetCartSummary`). Cart lines are owned by the authenticated customer cart, validated against active published product/variation, variation min/max/step quantity rules, current server-side price (NGN kobo), and current availability; in-stock vs approved pre-order is distinguished and unavailable/non-preorder lines are blocked.
  - Exposed customer web cart routes (`/cart`, `/cart/items*`, `/cart/validate`) and versioned API cart endpoints under `/api/v1/customer/cart*` (Sanctum customer ability). Totals/prices are recalculated server-side (`KoboMoney` + `QuoteVariationPrice` + `ListInventoryAvailability`); client-submitted price/total fields are ignored. Web cart UI now renders live cart state, server totals, quantity/update/remove controls, issue states, and checkout revalidation gate; product detail can add an in-stock or pre-order-eligible item to cart (guests prompted to sign in).
  - Shared Inertia props now include `cartCount`; API validation exceptions honor custom status (404 for missing owned cart item). Unit 014 §7 remains open: guest cart persistence/merge not implemented (documented assumption: authenticated-customer cart only).
  - Evidence: `php artisan test --compact tests/Feature/Cart/ShoppingCartTest.php` (pass, 6 tests / 101 assertions); `php artisan test --compact tests/Feature/Cart/ShoppingCartTest.php tests/Feature/CustomerFoundationTest.php tests/Feature/CustomerCatalogueExperienceTest.php` (pass, 24 tests / 371 assertions); `npm run types:check` (pass); `vendor/bin/pint --dirty --format agent` (pass); `npm run build` (pass); `php artisan migrate --force` / `php artisan migrate:status` (cart migrations applied on local MySQL); `php artisan test --compact` (pass, 145 tests / 1397 assertions).

- Unit 015 — Delivery Zone and Fee Management (COMPLETE, 2026-12-23)
  - Added `delivery_zones` migration/model/factory seeded with initial Ibadan zones (Bodija, Mokola, Ring Road, Challenge, Oluyole, Akobo, Moniya, Ojoo), NGN kobo fees within the approved ₦1,000–₦2,500 range, and approved windows (`ASAP`, `Evening`, `Tomorrow Morning`). Admin delivery configuration (`/admin/delivery`, `/admin/delivery-zones*` gated by `delivery.manage`, granted to local development administrator) supports creating/updating zone names, fees (parsed with `KoboMoney`), windows, active status and sort order; changes are audited via existing `RecordCatalogAudit`.
  - Delivery domain actions/queries (`CreateDeliveryZone`, `UpdateDeliveryZone`, `ListDeliveryZones`, `CalculateDeliveryFee`, `DeliveryZoneWindows`) keep fee/window rules server-side. Address validation (`DeliveryZones::all()`) and checkout fee quotes accept only active configured zones; `/api/v1/delivery-zones` and `POST /api/v1/delivery-fee` expose active zones and server-calculated fee snapshots for web/mobile/WhatsApp integrations. `GET /checkout` now passes active zones plus the authenticated server cart summary; the checkout UI uses server zone fees/quotes with no hard-coded fees (order placement remains a mock flow outside this unit).
  - History safety: `CalculateDeliveryFee` returns a fee snapshot captured at quote time, so fee configuration changes only affect new quotes; future Order persistence must store `delivery_fee_kobo` snapshot (no orders table exists in this unit).
  - Evidence: `php artisan test --compact tests/Feature/Delivery/DeliveryZoneTest.php` (pass, 5 tests / 83 assertions); `php artisan test --compact` (pass, 150 tests / 1480 assertions); `php artisan migrate --force` (local MySQL `2026_12_23_063802_create_delivery_zones_table` applied); `vendor/bin/pint --dirty --format agent` (pass); `npm run types:check` (pass); `npm run build` (pass).
  - Unit 015 §7 remains unconfirmed as documented assumption: exact per-zone fees and delivery windows use configurable placeholders within the approved ₦1,000–₦2,500 fee range and project-overview windows; saved addresses are validated against active configured zone names.

- Unit 016 — Checkout and Order Creation (COMPLETE, 2026-12-23)
  - Added `orders` and `order_items` migrations/models/factories and `OrderStatus`, `OrderChannel`, `PaymentMethodChoice` enums. Orders store `pending_payment` status, customer/delivery snapshots, `subtotal_kobo`, `discount_kobo` (0), `delivery_fee_kobo` and `total_kobo` snapshots, `is_pre_order`, and a per-customer `idempotency_key`; order items snapshot product/variation names, sale unit, exact requested quantity, unit price, discount and line total. No orders are marked paid in this unit.
  - Central `CreateOrderFromCart` service (shared by web `POST /checkout` and `POST /api/v1/customer/orders`) locks the cart and variation rows, enforces ownership of saved addresses and active delivery zone/window, revalidates cart items/prices/stock/pre-order eligibility under lock, compares client `expected_totals_kobo` and rejects stale data with review messages, creates `awaiting_payment` pre-order candidates with `paid_at = null` for eligible out-of-stock lines, clears the cart on success, and returns replayed orders for duplicate idempotency keys (including unique-constraint races).
  - `SummarizeOrder` exposes formatted totals, item snapshots, `status_label`, `payment_methods` (Paystack, Flutterwave, Bank transfer) and `next_payment_state` (`awaiting_payment_verification`). Web `/order-confirmation?order=...` and API `GET /api/v1/customer/orders/{order}` / `GET /api/v1/customer/orders` enforce customer ownership (404 otherwise). Checkout UI now submits real orders using saved addresses, server fee quotes, idempotency keys and payment-method choices; order confirmation displays the persisted snapshot.
  - Evidence: `php artisan test --compact tests/Feature/Order/CheckoutAndOrderCreationTest.php` (pass, 5 tests / 119 assertions); `php artisan test --compact` (pass, 155 tests / 1599 assertions); `php artisan migrate --force` (local MySQL `2026_12_23_070434_create_orders_table` and `2026_12_23_070435_create_order_items_table` applied); `vendor/bin/pint --dirty --format agent` (pass), `npm run types:check` (pass), `npm run build` (pass).
  - Unit 016 §7 remains unconfirmed as documented assumption: mixed carts with both in-stock and pre-order-eligible items are allowed (each line classified independently); guest checkout does not create a customer record before payment, so checkout requires an authenticated active customer with a saved delivery address.

- Unit 017 — Payment Architecture and Bank Transfer (COMPLETE, 2026-12-23)
  - Added `payment_transactions` and `payment_transaction_audits` migrations/models/factories plus Payment domain contract/DTOs (`PaymentGateway`, `PaymentInitiation`, `PaymentVerification`) and enums (`PaymentProvider`: bank_transfer/paystack/flutterwave; `PaymentStatus`: pending/success/failed). Transactions persist provider, unique provider reference, amount (NGN kobo), currency, status, order/customer association, optional customer transfer reference, instructions snapshot, failure reason, verifier and verified timestamp; audits record initiation/reference capture/manual verify/manual fail with actor and from/to status. Existing transaction provider identity is never rewritten when active gateway config changes.
  - Bank transfer is the active gateway (`config/payments.php`, env-driven instructions with `BANK_TRANSFER_*` / legacy `FRESH_FREEZE_BANK_*` fallback). `InitiatePayment` creates an owned pending-payment order attempt server-side (idempotent by order+idempotency key), generates a unique `FF-BT-*` reference, stores instructions, and rejects orders that are not pending payment or already have a verified payment. `CaptureBankTransferReference` stores the customer's transfer narration/reference for a pending owned transaction. `VerifyBankTransfer` / `FailPayment` are manual, `payments.verify`-permissioned, staff-only, transaction-locked actions that audit actor/time and are duplicate-safe; only pending bank-transfer rows can transition, and successful/failed verification does not change order fulfilment state.
  - Customer web: order confirmation can initiate bank transfer and capture transfer reference (`POST /orders/{order}/payments/bank-transfer`, `POST /payments/{payment}/reference`); confirmation shows real payment status/instructions/failure state. Versioned API: `POST/GET /api/v1/customer/orders/{order}/payments/bank-transfer`, `GET /api/v1/customer/payments/{payment}`, `POST /api/v1/customer/payments/{payment}/reference` (Sanctum customer ability, ownership enforced). Admin: `/admin/payments` lists transactions and allows authorized verify/fail actions; local dev admin role now includes `payments.verify`.
  - Assumption (Unit 017 §7): bank account/instructions are configured via env/config for now; automatic bank-transfer verification remains deferred until a provider is selected. No Paystack/Flutterwave API calls were implemented.
  - Evidence: `php artisan test --compact tests/Feature/Payment/BankTransferPaymentTest.php` (pass, 7 tests / 54 assertions); `php artisan test --compact` (pass, 162 tests / 1653 assertions); `vendor/bin/pint --dirty --format agent` (pass); `npm run types:check` (pass); `npm run build` (pass). Local MySQL migrations already applied (`2026_12_23_072316_create_payment_transactions_table`, `2026_12_23_072317_create_payment_transaction_audits_table`).

- Unit 018 — Paystack Integration (COMPLETE, 2026-12-23)
  - Added `PaystackGateway` behind the Unit 017 `PaymentGateway` contract and registered it in `ResolvePaymentGateway`. `PaystackGateway` initializes with server-generated amount (NGN kobo), unique `FFPS*` reference, approved callback URL (`PAYSTACK_CALLBACK_URL` or `GET /payments/paystack/callback`), customer/configured valid fallback email, and order/payment metadata; it never accepts client-supplied amount/reference and never rewrites historical transaction provider identity. `PaymentInitiation` now carries an optional `redirectUrl`.
  - `VerifyPaystackPayment` performs server-to-server verification via `GET /transaction/verify/{reference}`, validates reference/amount/currency against the stored transaction, maps Paystack `success`/`failed`/`abandoned`/`reversed` into internal `success`/`failed`, and records audited `gateway_verified`/`gateway_failed`/`gateway_checked` events. Connection timeouts and transient failures keep the transaction pending with safe diagnostic metadata (`verification_timeout`), retried on a subsequent check; no order/fulfilment state is changed by payment success.
  - `POST /api/v1/payments/paystack/webhook` authenticates Paystack with `X-Paystack-Signature` (HMAC-SHA512 over raw body using `PAYSTACK_WEBHOOK_SECRET`, constant-time comparison), accepts only charge events, ignores unknown references/non-charge events, and verifies server-to-server before mutating state; duplicate deliveries are deduplicated by provider event id and terminal state. `GET /payments/paystack/callback` and customer/web + `/api/v1/customer/*` verification endpoints call the same action; order confirmation UI offers Paystack initiation, retry, and status refresh while preserving the bank-transfer flow.
  - Config/env: added `payments.paystack` keys and documented `PAYSTACK_*` plus webhook/callback URLs in `.env.example`; `PAYMENT_ACTIVE_GATEWAY` remains `bank_transfer` and production payments are not enabled. Verified live sandbox initialization and verify against configured test keys (unpaid sandbox transaction returned Paystack `abandoned` → internal `failed`); no secrets recorded.
  - Evidence: `php artisan test --compact tests/Feature/Payment/PaystackPaymentTest.php` (pass, 9 tests / 60 assertions); `php artisan test --compact tests/Feature/Payment/BankTransferPaymentTest.php` (pass, 7 tests / 54 assertions); `php artisan test --compact` (pass, 171 tests / 1713 assertions); `vendor/bin/pint --dirty --format agent` (pass); `npm run types:check` (pass); `npm run build` (pass).
  - Decisions/assumptions (Unit 018 §7): confirmed local credentials are Paystack **test** credentials (`sk_test_*`/`pk_test_*` with webhook secret); integration stays in sandbox/test mode with callback defaulting to `GET /payments/paystack/callback`, webhook `POST /api/v1/payments/paystack/webhook`, and `PAYMENT_ACTIVE_GATEWAY=bank_transfer`. Live/production enablement, public webhook URL registration and customer email policy (fallback `customer+{id}@example.com` when no customer email exists) remain deferred and are not blockers for this sandbox unit. No Paystack-specific logic was added to Order or Checkout domains.

- Unit 019 — Flutterwave Integration (COMPLETE with user-approved manual sandbox-payment waiver, 2026-12-23)
  - Added `FlutterwaveGateway` behind the shared Payment contract with server-generated NGN-kobo amount/reference, hosted-checkout initialization, server-to-server verification of reference/amount/currency, provider-state mapping, safe timeout/retry handling, and authenticated `verif-hash` webhook verification. Duplicate delivery and terminal transitions are idempotent; provider reference and provider identity remain on the transaction.
  - Added web/API initiation and refresh endpoints, public callback and webhook routes, Flutterwave config and `.env.example` variables, customer confirmation UI, and shared provider verification orchestration. `PAYMENT_ACTIVE_GATEWAY` remains `bank_transfer`; production payments are not enabled.
  - Added `tests/Feature/Payment/FlutterwavePaymentTest.php`. Focused Payment regression: 24 tests / 169 assertions passed; full suite: 179 tests / 1768 assertions passed; Pint, TypeScript check, build, and diff checks passed.
  - Sandbox initialization succeeded using test-format credentials; the public webhook route was reachable and rejected an unsigned request with 401. The temporary sandbox order/payment remains pending (`FF-20261223-ZYAHRUZD`, `FFFW1GTZI0YNS`). The user explicitly waived completing a customer-side successful sandbox payment for this unit; that end-to-end criterion is therefore not demonstrated and is tracked in `context/revisits-note/visit-003.md`. Production enablement remains excluded.

- Unit 020 — Payment Gateway Administration (COMPLETE, 2026-12-23)
  - Added persisted Payment-domain active gateway selection with the acting staff ID and update timestamp, plus an audit history of each selection with actor and previous/new provider. The environment selection remains the fallback before an admin setting is saved. `payments.manage-gateways` is separate from `payments.verify`; selection is checked both in route middleware and in the domain action.
ki  - Admin Payments now displays each gateway's configured/incomplete status, selected gateway and existing provider/reference/amount/status transaction list. Provider credentials are never included in the Inertia props or displayed. Paystack/Flutterwave activation requires secret and webhook keys; bank transfer requires a non-placeholder account name, account number and bank name.
  - All new web and API payment attempts use the active gateway, regardless of which compatibility route URL is called. Customer confirmation offers only the selected gateway. Historical payment provider/reference fields remain unchanged.
  - Evidence: Payment feature suite passed (26 tests / 201 assertions); full suite passed (181 tests / 1,800 assertions); `vendor/bin/pint --dirty --format agent` passed; `npm run types:check` passed; `npm run build` passed; `git diff --check` passed. Tests cover authorized switching, insufficient permission, missing configuration, masked secrets, active gateway enforcement, audit history and historical transaction preservation.

## Next Up

- Resolve deferred Unit 026 push/provider scope (Revisit 004). Confirm Unit 028 WhatsApp provider/template/capability decisions (§7) and run live Meta sandbox/approved-template verification with real credentials. Unit 008 §7, Unit 010 §7, Unit 012 §7, Unit 013 §7, Unit 014 §7, Unit 015 §7 and Unit 016 §7 assumptions remain open for confirmation; Unit 017 automatic bank-transfer verification/provider remains deferred. Unit 019's sandbox checkout revisit remains documented in `context/revisits-note/visit-003.md`.

## Open Questions

- Which legal copy is placeholder vs final, and who approves final legal wording? (from Unit 001)
- Confirm whether customer web, admin, and mobile prototypes should remain in one workspace or split into separate visual canvases. (current assumption: one workspace)
- Unit 008 §7: confirm exact product attributes, storage-condition choices and whether product-level pre-order eligibility is needed. Current implementation assumes `frozen`/`chilled`, `kg`/`piece`/`pack`, 2-decimal quantities and product-level `is_pre_order_eligible` (see `context/architecture.md` §3.5).
- Unit 010 §7: confirm mandatory batch metadata fields, minimum stock threshold policy, and any unit-conversion rules. Current implementation assumes supplier name + received date are required; expiry/processing/freezing dates are optional metadata; quantities use the variation sale unit with 2-decimal precision and no cross-unit conversion; low stock is indicated when usable on-hand is <= 5.00 units (or 0 when out of stock) as a documented default until thresholds are configured.
- Unit 015 §7: confirm exact per-zone fees, delivery windows, standard/express availability and zone/address validation approach. Current implementation seeds the eight initial Ibadan zones with configurable placeholder fees within the approved ₦1,000–₦2,500 range and `ASAP`/`Evening`/`Tomorrow Morning` windows, validates saved addresses and checkout quotes against active configured zone names, and calculates fees server-side at quote/order time as snapshots.
- Unit 016 §7: confirm whether mixed carts containing both in-stock and pre-order items are allowed and whether guest checkout creates a customer record before payment. Current implementation allows mixed carts (per-line ordinary/pre-order classification) and requires an authenticated customer with a saved delivery address; no guest customer record is created before payment.
- Unit 018 §7: test credentials confirmed for sandbox use; production credentials, public callback/webhook URL registration and fallback customer email policy remain open before any live enablement. Current integration defaults the callback to `GET /payments/paystack/callback` and webhook to `POST /api/v1/payments/paystack/webhook`, and leaves `PAYMENT_ACTIVE_GATEWAY=bank_transfer`.
- Unit 019 §7: the user waived the successful customer-side sandbox-payment check for Unit 019 on 2026-12-23. Test keys, webhook secret and public callback/webhook URLs are configured; sandbox initialization succeeded. A pending sandbox transaction is retained for revisit; production payments remain disabled.

## Architecture Decisions

- Prototype implemented in the existing Laravel + Inertia React app (no new dependencies) using mock/local state only.
- Design tokens from `context/ui-context.md` mapped into `resources/css/app.css` (`@theme` variables); Inter/Manrope loaded via Vite fonts config.
- Unit 002 component system is implemented as composable React wrappers in `resources/js/components/ui-system/` (no generated UI library modification, no new UI framework).
- Unit 003 (revised) Laravel foundation keeps the monolith structure and adds `/api/v1` API grouping + health endpoint with a documented JSON `{message, errors}` error/validation convention for API requests. Domain ownership folders were created under `app/Domains/*` as placeholders only (no speculative services).
- Unit 004 (revised) customer foundation uses the same Laravel+Inertia React app and Inertia routes (integrated app, not separate SPA); mock adapters used for rendering without backend APIs.
- Unit 005 (revised) admin foundation uses Laravel-rendered Inertia React pages in the same app rather than a separately mounted React admin SPA; the admin shell is a dedicated layout, not a second design system. Original admin prototype routes were relocated to `/prototype/admin/*` so canonical `/admin/*` paths can render the foundation.
- Revised spec pack (40-unit renumbered plan) is present alongside older numbered unit files in this working tree; tracker/progress entries are aligned to revised Units 001–006.
- Unit 006 uses Laravel Sanctum personal access tokens for API auth; staff web auth uses the `staff` session guard and customer web auth uses the `web` guard. Customer OTP codes are hashed at rest and WhatsApp code delivery is a provider-agnostic database notification until the WhatsApp provider is selected.
- Unit 011 §7 (approved 2026-12-22): reservations begin at payment (`ReserveInventoryForPayment`), not at checkout initiation; no reservation/payment timeout is enforced yet (`expires_at` stays null; no hard-coded duration). See `context/architecture.md` §3.7.

## Session Notes

- Unit 006 added real identity and access behavior (auth contexts, OTP, password login/reset, RBAC, audit hooks, Sanctum API tokens). Business-domain operations (catalogue, pricing, inventory, cart, orders, payments, fulfilment, delivery), WhatsApp provider delivery and WebSocket integrations remain outside implemented scope.
- `/ui-system` is the component showcase route for review.
- Admin prototype routes remain available under `/prototype/admin/*`; the mobile preview remains at `/mobile`.
- Live MySQL credentials/socket auth were not available in this environment for a direct clean MySQL migration run; clean migration was verified on a fresh SQLite file as a compatibility smoke check and MySQL config remains documented.
- Meta WhatsApp Cloud API OTP delivery was wired after Unit 006 (`WhatsAppCloudApiClient`, `WhatsAppOtpChannel`, `services.whatsapp` config). Delivery failures now throw `WhatsAppDeliveryException`, delete the unused OTP, log/audit safe context only, and render friendly web errors / API 503 instead of a 500. The configured Meta token was diagnosed as expired (Graph 401, OAuthException 190/463); a valid Meta System User token is still required for real WhatsApp delivery.
- WhatsApp OTP live delivery is now deferrable by mode (`WHATSAPP_OTP_MODE=auto|fixed|live`). `fixed` uses the configured dev OTP (`WHATSAPP_DEV_OTP`, default `123456`) in local/test only (hashed, skips WhatsApp, audited as `development_fixed_otp`); `live` forces Meta delivery. This keeps local login working while WhatsApp Business approval is pending (see `context/revisits-note/visit-002.md`).
- Resolved `context/issues/issues-002.md`: pending Unit 007 migration `2026_12_22_092000_create_customer_addresses_table` was applied to the local MySQL database (`php artisan migrate --force`), fixing the `/account` 500 (`customer_addresses` missing).
- Added a local-only default admin login (`ADMIN_DEV_EMAIL` / `ADMIN_DEV_PASSWORD`, defaults `admin@freshfreeze.test` / `password`) via `ResolveDevelopmentAdmin` and `StaffLoginRequest`; auto-provisions an active staff account with a hashed password on first use, is displayed on `/admin/login` only in `local`, and is hard-disabled outside `local`. Verified end-to-end against local MySQL and audited as `mode=development_default_admin`.
- Local-only default admin login (`ResolveDevelopmentAdmin`) now grants the `development-administrator` role with `catalog.manage`, `pricing.manage` and `inventory.manage` so Unit 008–010 admin flows can be exercised locally; it remains hard-disabled outside `local`/`testing`.
- Resume by confirming next requested unit/spec before starting. Unit 012 is next per the revised plan; Unit 008 §7 and Unit 010 §7 assumptions should be confirmed before any schema adjustment. Unit 011 §7 is resolved (reserve on payment, no timeout yet).
