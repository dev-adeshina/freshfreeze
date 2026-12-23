# Progress Tracker

Update this file after every meaningful implementation change.

## Current Phase

- Phase 1: UI Prototype & Foundations

## Current Goal

- Unit 015 implemented and verified: Ibadan delivery zones/fees/windows are admin-configurable, only active zones validate for addresses and checkout quotes, and checkout displays server-calculated fees.

## In Progress

- None.

## Completed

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

## Next Up

- Unit 016 per the revised plan (confirm its specification before starting); Unit 008 §7, Unit 010 §7, Unit 012 §7, Unit 013 §7, Unit 014 §7 and Unit 015 §7 assumptions remain open for confirmation.

## Open Questions

- Which legal copy is placeholder vs final, and who approves final legal wording? (from Unit 001)
- Confirm whether customer web, admin, and mobile prototypes should remain in one workspace or split into separate visual canvases. (current assumption: one workspace)
- Unit 008 §7: confirm exact product attributes, storage-condition choices and whether product-level pre-order eligibility is needed. Current implementation assumes `frozen`/`chilled`, `kg`/`piece`/`pack`, 2-decimal quantities and product-level `is_pre_order_eligible` (see `context/architecture.md` §3.5).
- Unit 010 §7: confirm mandatory batch metadata fields, minimum stock threshold policy, and any unit-conversion rules. Current implementation assumes supplier name + received date are required; expiry/processing/freezing dates are optional metadata; quantities use the variation sale unit with 2-decimal precision and no cross-unit conversion; low stock is indicated when usable on-hand is <= 5.00 units (or 0 when out of stock) as a documented default until thresholds are configured.
- Unit 015 §7: confirm exact per-zone fees, delivery windows, standard/express availability and zone/address validation approach. Current implementation seeds the eight initial Ibadan zones with configurable placeholder fees within the approved ₦1,000–₦2,500 range and `ASAP`/`Evening`/`Tomorrow Morning` windows, validates saved addresses and checkout quotes against active configured zone names, and calculates fees server-side at quote/order time as snapshots.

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
