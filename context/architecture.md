# FRESH FREEZE — Architecture

**Status:** Approved architectural baseline  
**Scope:** Main Laravel monolith repository  
**Date:** 2026-12-21

---

## 1. Architecture Overview

FRESH FREEZE is built as a **Laravel modular monolith** using an API-first backend architecture.

The main repository contains one Laravel application and one deployable web/backend system. It owns the authoritative business logic, MySQL database, integrated React customer web frontend, administrative interface, versioned REST API and business integrations.

The NativePHP customer mobile application lives in a separate repository. It communicates with the main Laravel application through the versioned REST API and acts as a client, not a second backend.

WhatsApp ordering is an integration channel connected to the main Laravel application. WhatsApp-originated orders use the same central business services and validation rules as web-originated orders.

The initial business operation is limited to one FRESH FREEZE warehouse in Ibadan. The application manages stock owned by FRESH FREEZE; it is not a multi-vendor marketplace.

Business capabilities are separated into internal domains but deployed as one Laravel application rather than independently deployed microservices.

### Architectural priorities

1. Correct inventory, pricing, payment and order processing.
2. One authoritative source of business data.
3. Consistent business rules across web, mobile and WhatsApp.
4. Explicit repository and domain ownership.
5. Maintainability by a solo developer.
6. Secure customer and staff access.
7. Reliable fulfilment and delivery workflows.
8. Avoiding unnecessary infrastructure and premature complexity.

---

## 2. Confirmed Repository Architecture

### 2.1 Main repository — Laravel modular monolith

The main FRESH FREEZE repository owns one Laravel application and one deployable web/backend system.

It owns:

- Laravel application structure and domain/business logic.
- One authoritative MySQL database.
- Integrated React customer-facing web frontend.
- Administrative interface within the same application.
- Versioned REST API, initially `/api/v1/`.
- Customer and staff identity and authorization policies.
- Product catalogue, pricing and inventory rules.
- Cart, checkout and order processing.
- Payment integrations and payment state.
- Fulfilment and delivery rules.
- WhatsApp integration and webhook handling.
- Queue processing and notification infrastructure.
- Audit records and reporting.
- Monitoring and deployment configuration.

The React frontend is part of the Laravel monolith. It is not a separately owned or independently deployed customer web application.

Do not introduce:

- A separate React web repository.
- A second web backend.
- A separately deployed customer web application.
- A second authoritative database.
- Microservices for the initial architecture.

### 2.2 Separate repository — NativePHP mobile application

The NativePHP mobile application has its own Laravel project and its own repository.

It owns:

- NativePHP application runtime and mobile-specific Laravel project structure.
- Mobile navigation, screens and presentation.
- Device integration and platform-specific behaviour.
- Mobile API client.
- Mobile session handling and safe device credential storage.
- Mobile-side push-notification registration and handling.
- Local presentation cache within approved limits.
- Mobile tests.
- Android and iOS build, signing and release processes.

The mobile repository does not own:

- The authoritative business database.
- Product, pricing, inventory or availability rules.
- Cart totals or checkout authority.
- Payment verification.
- Order state transitions.
- Customer or staff authorization policies.
- Fulfilment or delivery business rules.
- Main application payment or inventory processing.

The mobile application communicates with the main monolith through its versioned API. It is a client, not a second backend.

### 2.3 WhatsApp integration

WhatsApp is an integration channel connected to the main Laravel monolith.

The main application is responsible for:

- Receiving and verifying inbound WhatsApp webhooks.
- Resolving customer and conversation identity according to approved authentication rules.
- Retrieving authoritative product, pricing and availability information.
- Processing WhatsApp-originated order requests.
- Invoking the same checkout, payment, inventory and order services used by the web application.
- Recording communication metadata and relevant message status.
- Dispatching outgoing WhatsApp messages.

WhatsApp does not own a separate:

- Product catalogue.
- Pricing implementation.
- Inventory database.
- Order database.
- Checkout workflow.
- Payment verification implementation.

The WhatsApp provider is an external integration. Its provider-specific behaviour must remain at the integration boundary rather than spreading into business domains.

### 2.4 Communication model

```text
                     MAIN REPOSITORY
                 FRESH FREEZE LARAVEL MONOLITH
       +------------------------------------------------+
       | Laravel domain services                        |
       | Authoritative MySQL database                   |
       |                                                |
       | Integrated React customer web frontend        |
       | Administrative interface                       |
       | Versioned REST API: /api/v1/                   |
       |                                                |
       | Payment, inventory, pricing, orders            |
       | Fulfilment, delivery and reporting             |
       | WhatsApp integration and webhooks              |
       | Queue and notification infrastructure         |
       +-----------------------+------------------------+
                               |
                       Authenticated API
                         /           \
                        /             \
       +-------------------------+  +----------------------+
       | SEPARATE MOBILE REPO    |  | WHATSAPP PROVIDER    |
       |                         |  |                      |
       | NativePHP Laravel app   |  | WhatsApp messages   |
       | Mobile screens          |  | Inbound webhooks     |
       | API client              |  | Outbound messages    |
       | Device integration      |  |                      |
       +-------------------------+  +----------------------+
```

### 2.5 Repository ownership rule

Use this rule when deciding where to implement a requirement:

- If it changes authoritative business data or business rules, implement it in the main Laravel monolith.
- If it concerns the native mobile experience, device lifecycle or platform-specific behaviour, implement it in the NativePHP repository.
- If it spans both repositories, define the main application's API contract first, then implement the coordinated mobile client changes.

A mobile requirement does not authorize duplicating server-side business logic in the mobile repository.

---

## 3. API Contract Ownership and Coordination

The main Laravel repository owns and versions the API contract.

The NativePHP repository consumes that contract. It must not silently invent endpoints, request fields, response fields or server-side behaviour.

The initial API prefix is:

```text
/api/v1/
```

### 3.1 API contract responsibilities

The main repository is responsible for defining, implementing, documenting and testing:

- Authentication and logout/revocation.
- Customer profile and address ownership.
- Catalogue, categories, product variations and media.
- Current pricing and quantity rules.
- Stock and pre-order availability.
- Cart operations and server-side recalculation.
- Checkout and delivery-zone validation.
- Order creation and customer order history.
- Payment initiation and provider handoff.
- Payment callback and status verification.
- Customer-safe order tracking.
- Notification preferences and device-token registration.
- Validation errors and authentication errors.
- Standard response envelopes.
- Pagination and filtering conventions.
- Rate limits and idempotency behaviour.

### 3.2 API compatibility rules

1. Do not silently change response fields, enum values, validation semantics or authentication requirements.
2. Prefer additive, backward-compatible API changes.
3. Breaking changes require an explicit compatibility and versioning plan.
4. Coordinate breaking API changes with the mobile release process.
5. Document the minimum supported API version for each mobile release.
6. Do not make the mobile application authoritative for prices, stock, payment status, order status or eligibility.
7. Do not treat cached mobile data as proof of current business state.

### 3.3 Open API contract decisions

The following remain to be defined:

- Exact endpoint paths and payload schemas.
- Response envelope and error-code conventions.
- Pagination and filtering conventions.
- Payment redirect/deep-link return and verification sequence.
- Device-token provider and server-side push dispatch provider.
- Offline cache scope and conflict policy.

These must be documented in the main repository before the relevant implementation is finalized.

### 3.6 Pricing contract (Unit 009)

- **Money convention (resolved):** integer NGN kobo (`unsignedBigInteger`) is the authoritative money representation for pricing; no floating-point money values. Conversion/formatting is centralized in `App\Domains\Pricing\Support\KoboMoney` (naira input with <=2 decimals -> kobo).
- **Current price records:** one `product_prices` row per `product_variation` (`product_variation_id` unique) with `price_kobo`, `effective_at`, `updated_by`. Pricing is variation-specific (supports independent kg/piece/pack prices).
- **Price history:** every manual change appends immutable `product_price_histories` (previous/new kobo, actor, effective timestamp).
- **Authorization:** only active staff with `pricing.manage` may change prices (`PUT /admin/variations/{variation}/price`).
- **Cart/order snapshot rule:** `QuoteVariationPrice`/`PriceQuote` capture immutable price snapshots for calculations; future order line items must persist quoted unit/line totals and must never be recomputed from current catalogue prices.

### 3.4 Implemented customer profile and address endpoints (Unit 007)

All endpoints below require a Sanctum personal access token with the `customer:access` ability and an active customer account (`auth:sanctum`, `account.type:customer`, `abilities:customer:access`). Responses use flat JSON with `snake_case` keys, ISO 8601 timestamps and `{message, errors}` on errors; writes include a `message` and the affected resource.

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/api/v1/customer/profile` | View own profile and saved addresses |
| `PUT` | `/api/v1/customer/profile` | Update own name and optional email |
| `GET` | `/api/v1/customer/addresses` | List own saved addresses (default first) |
| `POST` | `/api/v1/customer/addresses` | Create an address |
| `GET` | `/api/v1/customer/addresses/{address}` | View one own address |
| `PUT` | `/api/v1/customer/addresses/{address}` | Replace one own address |
| `DELETE` | `/api/v1/customer/addresses/{address}` | Delete one own address |
| `POST` | `/api/v1/customer/addresses/{address}/default` | Select own default address |

The customer web interface at `/account` and `/profile` uses the same domain actions through session-authenticated routes under `/customer/` and Wayfinder-generated route helpers.

### 3.5 Implemented catalogue endpoints and admin flows (Unit 008)

Public read endpoints (no authentication required) use flat `snake_case` JSON with ISO 8601 timestamps and `{message, errors}` on errors:

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/api/v1/categories` | List active categories with `published_products_count` |
| `GET` | `/api/v1/products` | Paginated published products in active categories; `category`, `q` and `per_page` (1–50, default 12) filters |
| `GET` | `/api/v1/products/{product}` | One published product by numeric ID or slug; active variations only; 404 when absent or unpublished |

Staff catalogue mutations under `/admin/products*` and `/admin/categories*` require an active staff session (`auth:staff`, `account.type:staff`) plus the `catalog.manage` permission on write routes (`store`, `update`, `publish`, `unpublish`, category `store`/`update`). Staff without the permission can view read-only admin pages. Public filtering excludes unpublished products, inactive categories and inactive variations.

Storage condition (`frozen` or `chilled`) describes handling only; the catalogue has no freshness, slaughter-date or verified-temperature fields or claims. Product media is referenced by `image_disk` plus storage key (`image_path`) or an external HTTP(S) URL; `image_url` is resolved through Laravel's filesystem abstraction, and no binary image data is stored in MySQL. Catalogue mutations are audited in `catalog_audits` with the acting staff member and metadata.

**Unresolved Unit 008 §7 decisions (implemented as documented assumptions, not approved decisions):** exact final product attribute set (name, description, storage condition, sort order, publication and pre-order eligibility flags), final storage-condition choices (`frozen`/`chilled`), and whether product-level pre-order eligibility is required. Sale units (`kg`, `piece`, `pack`) and 2-decimal variation quantities (`min_quantity`, `max_quantity`, `step_quantity`) are likewise provisional until confirmed.

### 3.6 Implemented inventory receiving and stock management (Unit 010)

The single Ibadan warehouse is represented by one default `inventory_locations` row (`IBADAN-MAIN`, `Ibadan Main Warehouse`), resolved automatically by `EnsureDefaultInventoryLocation`; no warehouse selection or multi-warehouse transfer flow is exposed.

Authorized staff (`inventory.manage` permission on an active staff account) record supplier receipts at `/admin/inventory/receipts`, creating an `inventory_receipts` header, one `inventory_batches` batch per receipt line, and a `received` `inventory_movements` row. Batch metadata includes supplier name, received timestamp and optional expiry/processed/frozen dates and notes. Stock adjustments (`adjustment_increase`, `adjustment_decrease`, `damaged`, `expired`) append immutable movements with before/after quantities, acting staff and timestamp, and reject any adjustment that would make a batch quantity negative.

Usable on-hand stock excludes non-active batches, expired statuses and batches whose expiry date is in the past. Low-stock indicators are derived from variation usable on-hand (`out of stock` at 0, `low stock` at or below the provisional 5.00-unit default threshold), and totals reconcile from movement sums. Reservation and confirmation deductions are introduced in §3.7; automated allocation and FIFO pre-order allocation remain excluded.

**Unresolved Unit 010 §7 decisions (implemented as documented assumptions, not approved decisions):** mandatory batch metadata (supplier name and received timestamp required; expiry/processed/frozen dates optional), minimum stock threshold policy (fixed 5.00 units until per-variation thresholds are approved), unit conversion (none — quantities are recorded in the variation's sale unit with 2-decimal precision), and weight precision (2 decimal places, consistent with catalogue variation quantities).

### 3.7 Implemented inventory reservation and availability (Unit 011)

Authoritative availability is computed from database records by `ListInventoryAvailability` using fixed 2-decimal arithmetic: `usable_on_hand` (active, unexpired batch on-hand), `reserved_quantity` (active, unexpired reservation quantities) and `available_quantity` (`max(0, usable_on_hand - reserved_quantity)`). Cache and client state never decide availability.

`inventory_reservations` records payment-time holds linked to the checkout/payment attempt by a required `checkout_key`, with variation, quantity, `active`/`confirmed`/`released`/`expired` status, optional caller-supplied `expires_at`, optional polymorphic order/cart `reference_type`/`reference_id`, and transition timestamps. `ReserveInventoryForPayment` reserves one or more lines atomically, is idempotent per `(checkout_key, product_variation_id)`, and rejects any attempt that would exceed available stock. `ConfirmInventoryReservation` deducts usable batch stock in deterministic batch-ID order and appends immutable `reservation_confirmed` movements so batch totals continue to reconcile with movements. `ReleaseInventoryReservation` and `ExpireInventoryReservation` (plus `ExpireActiveInventoryReservations` for due holds) transition active reservations once, returning the quantity to available stock exactly once. All stock-mutating actions lock the `product_variation` row inside a transaction before reading batches and reservations, serializing competing checkouts and manual adjustments.

Availability is exposed additively on catalogue variations (`usable_on_hand`, `reserved_quantity`, `available_quantity`, `in_stock`) in `GET /api/v1/products`, `GET /api/v1/products/{product}` and customer catalogue pages, and via `GET /api/v1/inventory/availability?variation_ids[]=...` for checkout clients. Batch deduction on confirmation is ordinary single-warehouse stock consumption, not FIFO pre-order allocation; multi-warehouse allocation and FIFO pre-order allocation remain excluded.

**Approved Unit 011 §7 decision (2026-12-22):** stock is reserved at payment (via `ReserveInventoryForPayment`), not when a checkout begins; no reservation/payment timeout policy is enforced yet, so `expires_at` remains `null`. Optional `expires_at` and the expiry actions remain available for when a timeout is approved; no expiry duration is hard-coded.

### 3.8 Implemented pre-order queue and manual release (Unit 012)

Paid pre-orders are represented by `pre_orders` with a status separate from ordinary in-stock fulfilment (`awaiting_payment` → `awaiting_stock` after verified payment → `released`). Only rows with `status=awaiting_stock` and a non-null verified `paid_at` enter the outstanding FIFO queue. `RecordPaidPreOrder` is the idempotent payment-verification boundary that stamps `paid_at` and moves an unpaid pre-order into the queue. Payment verification supplies the verified timestamp; Unit 021 order acceptance requires the pre-order release workflow to complete first.

The admin pre-order queue (`GET /admin/pre-orders`) lists outstanding paid pre-orders ordered by `paid_at` ascending with `id` as the deterministic tie-breaker. Each row shows the requested quantity and current usable stock for the relevant variation (`usable_on_hand`, `reserved_quantity`, `available_quantity` from `ListInventoryAvailability`), and flags rows blocked by an older paid pre-order for the same variation. Stock receipt never auto-releases pre-orders; partially received stock remains in general inventory.

Manual release (`POST /admin/pre-orders/{preOrder}/release`, `orders.release-preorder` permission) is performed by `ReleasePreOrder`. It locks the variation row, rejects non-eligible/unpaid/already-released rows, enforces FIFO priority per variation, re-checks current available stock from the database at release time, and releases only when the full requested quantity is available. A successful release deducts usable batch stock via `DeductUsableStock` and appends an immutable `pre_order_released` movement (`reference_type` = pre-order). Every manual release attempt records a `pre_order_release_audits` row with administrator, timestamp, requested quantity, stock snapshot (`usable_on_hand`/`reserved_quantity`/`available_quantity`) and outcome (`released` or `insufficient_stock`); insufficient attempts do not mutate stock or pre-order status.

**Unit 012 §7 decision resolved by Unit 023 (2026-12-23):** FIFO ordering uses the verified payment timestamp as `paid_at`, with `id` as tie-breaker. Payment integrations pass their authoritative verified timestamp to `RecordPaidPreOrder`.

### 3.9 Implemented order management (Unit 021; integrated with Unit 023)

The Order domain owns the explicit lifecycle `pending_payment` → `payment_confirmed` → `accepted` → `picking` → `weighing` → `packing` → `rider_assigned` → `dispatched` → `delivered`, plus terminal `cancelled`. Transitions are locked and validated in `TransitionOrderStatus`; arbitrary status assignment is not exposed. For pre-order orders, a verified successful payment advances the order to `payment_confirmed` and moves its associated pre-order records into the paid FIFO queue. A pre-order order can enter `accepted` only after all of its pre-order items have been manually released. The final manual release advances its payment-confirmed order to `accepted`; earlier releases leave the order outside normal fulfilment. Ordinary-order payment behavior remains unchanged.

Every order gets an initial status-history row at creation. Later transitions append an `order_status_histories` row with previous/new status, actor (nullable for system-created initial state), optional cancellation reason and timestamp. History is not edited as part of ordinary operations.

Customer cancellation is available only for the authenticated customer's own unpaid `pending_payment` order. Staff with `orders.manage` may cancel ordinary orders before dispatch; staff cancellation of pre-orders is blocked until stock/payment handling is defined. Staff transitions and cancellations are audited with the actor. This unit changes only order status: it does not initiate a refund or change payment state. The API order list/detail endpoints remain customer-owned; `POST /api/v1/customer/orders/{order}/cancel` applies the same customer cancellation rule.

Admin order management is available at `GET /admin/orders` (search by order number/customer/phone and filter by status) and `GET /admin/orders/{order}` (snapshot detail, payments and status history). `POST /admin/orders/{order}/status` and `POST /admin/orders/{order}/cancel` require `orders.manage`. The web customer cancellation endpoint is `POST /orders/{order}/cancel` and requires an authenticated customer session.

**Approved Unit 023 integration decision (2026-12-23):** when a payment becomes verified-success, the Order is advanced from `pending_payment` to `payment_confirmed` and its linked pre-order items are recorded as paid using the verified timestamp. Manual full-quantity/FIFO release remains protected by `orders.release-preorder`; when every pre-order item on that order is released, the same action advances the Order to `accepted` and records the releasing administrator in status history. This does not bypass the ordinary fulfilment checks or create a separate queue.

### 3.10 Implemented rider and delivery management (Unit 024)

External riders are stored separately from application users in `riders`, with name, phone, optional operational notes and active status. A rider has no staff account or administrative access. Staff with `delivery.manage` maintain rider records and operate the delivery queue at `/admin/delivery`.

Manual assignments are stored in `delivery_assignments`; reassignment closes the previous current assignment and creates a new current record while retaining delivery status/dispatch timestamps. `delivery_assignment_histories` append assignment, reassignment, ETA-change and status-change events with actor, rider, status and timestamp. ETA is optional. Only paid, released-eligible orders with at least one packed item can be assigned; dispatch rechecks payment/pre-order eligibility and confirms every order item remains packed.

Delivery progression is distinct from Order status: `assigned` → `dispatched` → `on_the_way` → `delivered`. Assignment advances a packed Order to `rider_assigned`; dispatch advances it to `dispatched`; delivery advances it to `delivered`. `on_the_way` remains a Delivery-only state while the Order remains `dispatched`. Delivery operations require `delivery.manage`; the Order transition action narrowly permits that permission for delivery-owned lifecycle states and verifies the matching current assignment state.

### 3.11 Customer order tracking (Unit 025)

Authenticated customer API clients can request `GET /api/v1/customer/orders/{order}/tracking` with the existing Sanctum customer middleware. The response is intentionally limited to order number, authoritative order status and label, chronologically ordered order/delivery status events with ISO 8601 timestamps, and current delivery details. A non-owned order returns 404. Rider name, phone and a WhatsApp link plus estimated delivery timestamp are returned only when a current rider assignment exists; an unrecorded ETA remains `null`. Order and delivery states remain distinct, including Delivery's `on_the_way` state, and the response makes no live-location claim.

The customer web `/orders` and `/track-order` pages use the authenticated customer's own persisted orders and the same tracking query. Tracking can be refreshed through an ordinary server request; Reverb subscriptions and GPS/map tracking are not part of this unit.

---

## 4. Technology Stack

| Layer | Technology | Role / notes |
|---|---|---|
| Main backend | Laravel | Main application, business rules, web routes, API endpoints, integrations and administrative workflows. |
| Architecture | Modular monolith; domain-oriented organization | Separates business capabilities inside one deployable application. |
| Backend language | PHP | Implementation language. Version must match the selected Laravel release and hosting environment. |
| Database | MySQL | Authoritative system of record for business data. |
| Customer web frontend | React integrated into Laravel | Customer-facing browser experience within the main repository and deployment. |
| Customer mobile application | NativePHP | Separate mobile application and repository consuming the main API. |
| Administrative interface | Laravel | Staff-facing administrative interface within the main application. Specific rendering/UI conventions remain to be selected. |
| HTTP API | Versioned REST API (`/api/v1/`) | Backend boundary for the NativePHP mobile app and supported external integrations. |
| Real-time updates | Laravel Reverb | Delivers selected real-time events. Not the source of truth for business state. |
| Background processing | Laravel Queues | Runs notifications, integration processing and other asynchronous work. |
| Cache | Laravel Cache abstraction | Temporary and derived data only. Backend remains undecided. |
| Payment integrations | Paystack and Flutterwave | Payment providers behind a shared payment contract. |
| Bank transfers | Manual and intended automatic verification | Exact automatic verification provider and workflow remain undecided. |
| WhatsApp integration | One selected WhatsApp Business/API provider initially | Connects WhatsApp conversations and orders to the main application. |
| File storage | Laravel filesystem | Stores product media and approved operational attachments. Production disk remains undecided. |
| Hosting | DigitalOcean VPS (intended) | Initial hosting target. Exact topology and server sizing remain undecided. |
| Monitoring and operations | Application monitoring, error tracking, queue monitoring and database backups | Production visibility and recovery. Specific service choices remain open. |

### 4.1 Approved authentication decisions

The following authentication decisions are approved and implemented in Unit 006:

- Customer authentication uses phone number with WhatsApp OTP.
- Staff authentication uses email and password through a separate staff login flow.
- API clients authenticate with Laravel Sanctum personal access tokens.
- Staff two-factor authentication is not mandatory in the current unit.

### 4.2 Technology decisions not yet finalized

The following decisions must not be treated as approved until explicitly resolved:

- Exact React/Laravel integration conventions.
- Administrative UI rendering approach.
- Queue backend/driver.
- Cache backend.
- WhatsApp provider and supported capabilities.
- Production file-storage disk and backup strategy.
- Mobile offline capabilities and local persistence.
- Push notification provider.
- Automated bank-transfer verification provider.
- Exact hosting and deployment topology.

The repository boundaries and ownership rules in Section 2 are approved and must not be reopened as unresolved decisions.

---

## 5. Main Laravel Application Structure

The main application uses a modular, domain-oriented structure.

A practical initial structure is:

```text
app/
├── Domains/
│   ├── Identity/
│   ├── Customer/
│   ├── Catalog/
│   ├── Pricing/
│   ├── Inventory/
│   ├── Cart/
│   ├── Order/
│   ├── Fulfillment/
│   ├── Delivery/
│   ├── Payment/
│   ├── Promotion/
│   ├── Loyalty/
│   ├── Referral/
│   ├── Communication/
│   └── Reporting/
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   └── V1/
│   │   └── Admin/
│   ├── Middleware/
│   ├── Requests/
│   └── Resources/
└── Support/

database/
├── migrations/
├── seeders/
└── factories/

routes/
├── api.php
├── web.php
├── channels.php
└── console.php

resources/
├── views/
└── js/

storage/
└── app/
```

The React frontend belongs within the main Laravel repository. Its exact asset and source organization should follow the selected Laravel/React integration conventions.

The NativePHP application structure belongs exclusively to the separate mobile repository. Do not place the NativePHP application inside the main repository as a second application.

Folder names establish responsibility, not a requirement to create separate Laravel packages.

---

## 6. Domain Ownership

Business rules belong to the domain responsible for them.

Controllers, API resources, React components, WhatsApp handlers and mobile screens should translate requests and responses. They must not become the primary location for business logic.

| Domain | Owns | Must not own |
|---|---|---|
| `Identity/` | Customer and staff identity, authentication concerns, roles, permissions and access policies. | Product, inventory or order business rules. |
| `Customer/` | Customer profiles, contact details, saved delivery addresses and customer-specific account data. | Staff role definitions or payment-gateway implementation. |
| `Catalog/` | Product categories, products, cuts/variations, sale units, descriptions, published status and product media references. | Current stock balances or payment transactions. |
| `Pricing/` | Current selling prices, price rules and price-change history. | Rewriting historical order prices. |
| `Inventory/` | Supplier stock receipts, batches, stock balances, reservations, adjustments, damaged/expired quantities and stock movement history. | Customer checkout presentation or payment gateway communication. |
| `Cart/` | Cart contents and pre-checkout quantity calculations. | Confirming payments or making stock permanently available. |
| `Order/` | Order creation, order items, order totals, order channel, order status and cancellation rules. | Direct communication with a particular payment or WhatsApp provider. |
| `Fulfillment/` | Picking, weighing, portioning, packing and internal fulfilment measurements/statuses. | Changing what the customer originally ordered or paid for. |
| `Delivery/` | Delivery zones and fees, external rider records, manual rider assignments, delivery status and estimated delivery details. | Rider app functionality; no rider application is planned for launch. |
| `Payment/` | Payment records, gateway selection for new transactions, gateway drivers, verification, bank-transfer records, refunds and reconciliation data. | Deciding product availability or independently changing order fulfilment state. |
| `Promotion/` | Discounts, promotional campaigns and configurable party/bulk packages. | Replacing base product price history. |
| `Loyalty/` | Qualifying-order counts, reward eligibility, reward issuance and redemption history. | Changing order payment amounts. |
| `Referral/` | Referral codes/links, referral attribution, qualifying conversions and referral rewards. | Authenticating customers or bypassing order/payment validation. |
| `Communication/` | WhatsApp integration, message handling, notification dispatch and communication records. | Owning order, payment or inventory state. |
| `Reporting/` | Read-oriented reports for sales, orders, inventory, payments, customers and rider performance. | Becoming a second source of truth or directly changing operational records. |
| `Support/` | Small shared technical utilities that are genuinely cross-cutting. | Becoming a general dumping ground for domain-specific business rules. |

### 6.1 Cross-domain interaction

- A customer checkout request enters through the relevant web or API controller and invokes the Cart/Order workflow.
- The Order workflow asks Inventory to validate availability and reserve eligible stock for an ordinary in-stock order.
- The Payment domain initiates and verifies the selected payment method.
- The Order domain records the resulting order state through an explicit application workflow.
- Fulfillment updates packing progress and records internal measurements.
- Inventory records the corresponding stock movement when fulfilment is completed.
- Delivery manages rider assignment and delivery progression after packing.
- Communication sends customer/staff messages in response to relevant domain events.
- Reporting reads authoritative domain records and does not maintain independent editable copies of operational data.

Domains may interact through clearly named application services/actions, contracts or domain events where useful.

Do not introduce a separate event bus or elaborate framework solely for abstraction.

### 6.2 Multiple sales channels, one business workflow

The web frontend, mobile application and WhatsApp integration must use the same authoritative business operations.

They must not implement separate versions of:

- Product pricing.
- Stock availability.
- Stock reservation.
- Cart total calculation.
- Checkout validation.
- Payment verification.
- Order state transitions.
- Pre-order eligibility and release.
- Fulfilment rules.

The main Laravel application validates and records all authoritative business changes.

---

## 7. Storage Model

### 7.1 MySQL — authoritative business data

MySQL is the system of record.

The following information belongs in relational tables:

| Data area | Examples |
|---|---|
| Identity and access | User identities, customer/staff account type, roles, permissions, role assignments, authentication metadata and account status. |
| Customer | Customer profiles, phone numbers, email addresses where collected and saved delivery addresses. |
| Catalogue | Categories, products, cuts/variations, units, product options, publication status and media references. |
| Pricing | Current product/variation prices, effective dates and price-change history. |
| Inventory | Supplier receipts, batches, received quantities, usable/on-hand quantities, reservations, adjustments, damaged/expired stock and stock movements. |
| Cart | Customer cart and cart-line data where persistence across sessions/devices is supported. |
| Orders | Order headers, order items, requested quantities, unit prices, discounts, delivery fees, totals, channel of origin and status history. |
| Fulfilment | Picking/packing progress, target quantities, measured quantities and staff actions. |
| Pre-orders | Paid pre-order status, creation/payment order, requested quantity, stock-waiting status and administrator release history. |
| Payments | Payment attempts, provider name, provider transaction reference, amount, currency, verification state, webhook/event identifiers and refund/reconciliation records. |
| Delivery | Delivery zones, fee rules, external rider contact records, order-to-rider assignments, estimated delivery details and delivery status history. |
| Promotions | Promotional rules, package definitions, package contents, discounts and validity periods. |
| Loyalty and referrals | Qualifying orders, reward eligibility, reward issuance/redemption, referral codes, attribution and conversion records. |
| Communication | WhatsApp conversation/message metadata, message status and references to stored attachments where required. |
| Audit | Important staff actions, inventory adjustments, price changes, order status changes, payment events and security/business audit events. |

Store monetary values using fixed-precision decimal values or integer minor units consistently. Do not use floating-point types for money.

Store weights and quantities using appropriate decimal precision and consistent units of measure.

Exact quantity precision and allowed increments must be defined before the relevant product migrations and fulfilment rules are finalized.

### 7.2 Historical order snapshots

Order items must preserve a snapshot of:

- Product and variation description.
- Requested quantity.
- Unit of measure.
- Unit price.
- Discount.
- Calculated line total.

These values represent what the customer ordered at the time of purchase.

Later catalogue or price changes must not rewrite historical orders.

### 7.3 File storage — binary content

Files belong in a configured Laravel filesystem disk, not directly in MySQL as binary blobs.

Examples include:

- Product photographs.
- Product videos.
- Optional batch or stock-receiving photographs.
- Optional customer-uploaded payment evidence, if that workflow is adopted.
- Other approved operational attachments.

The database stores file paths/keys, disk names, MIME types and relevant metadata. It does not store the file contents.

The production storage default remains undecided. Options include local server storage and Cloudinary.

Application code must use Laravel's filesystem/storage abstraction rather than depending on hard-coded filesystem paths or provider-specific URL formats.

The selected production storage solution must have an appropriate backup and recovery strategy.

### 7.4 Cache — temporary and derived data

Cache is not a source of truth.

It may be used for:

- Frequently requested catalogue/category data.
- Public product presentation data that changes infrequently.
- Short-lived integration/session data where appropriate.
- Rate-limit counters.
- Temporary coordination data.

The cache backend has not been selected. Redis is not an established project decision.

Begin with the simplest reliable Laravel-supported configuration for the deployment. Add a dedicated cache service only when an observed requirement justifies it.

Never rely on cached data alone to:

- Authorize a payment.
- Confirm an order.
- Allocate inventory.
- Decide that stock is available.
- Validate a final checkout total.

Critical stock changes must be protected by database transactions and appropriate row locking or atomic updates.

### 7.5 Mobile offline data

Limited mobile offline functionality is required, but exact offline use cases remain open.

Local mobile storage is a client-side cache for previously synchronized data.

It must not be authoritative for:

- Current prices.
- Stock availability.
- Payment status.
- Final order status.
- Checkout totals.
- Customer eligibility.

Before submitting an order or payment, the mobile application must reconnect and allow the server to validate current state.

The offline cache scope, retention and conflict policy must be explicitly defined before implementation.

---

## 8. Authentication, Authorization and Ownership

### 8.1 Customer and staff authentication

Customers and administrators/staff use separate authentication entry points and authorization contexts.

Approved mechanisms:

- Customers sign in with a phone number and a six-digit OTP delivered through the Meta WhatsApp Cloud API integration (`app/Services/WhatsApp/WhatsAppCloudApiClient.php` and `app/Notifications/Channels/WhatsAppOtpChannel.php`). The code is stored only as a hash and is never written to logs or notification payloads; provider failures produce safe user-facing errors and secret-free audit records. Live WhatsApp delivery can be deferred via `WHATSAPP_OTP_MODE` (`auto`, `fixed`, `live`): `fixed` uses a configured local/test-only OTP (`WHATSAPP_DEV_OTP`, default `123456`) and skips WhatsApp so sign-in works while the WhatsApp Business API is pending; fixed mode is hard-disabled outside `local`/`testing`.
- Staff sign in with email and password through a separate `/admin/login` flow. For local development only, a default admin login (`ADMIN_DEV_EMAIL` / `ADMIN_DEV_PASSWORD`, defaults `admin@freshfreeze.test` / `password`) is auto-provisioned on first successful sign-in via `ResolveDevelopmentAdmin` with a hashed password and audited as `mode=development_default_admin`; it is hard-disabled outside `APP_ENV=local` and never elevates an existing customer or inactive staff account.
- API clients authenticate with Laravel Sanctum personal access tokens; logout revokes the current token.
- Staff two-factor authentication is not mandatory in the current unit.

The implementation supports:

- Customer access through the integrated React web frontend.
- Staff access through the administrative interface.
- Authenticated API access for the NativePHP mobile application.
- Appropriate session/token lifecycle and revocation.
- Server-side authorization and customer record ownership.

Guards are separated by context: `web` (customers), `staff` (administrative staff) and `sanctum` (API tokens). Account type is enforced by middleware on protected routes.

### 8.2 Role-based access control

Use role-based access control (RBAC) for staff authorization.

Requirements:

- A staff user can hold multiple roles.
- Roles grant one or more permissions.
- Access checks are based on permissions/policies.
- Do not scatter hard-coded role-name comparisons through controllers.
- Sensitive actions must be auditable.

Examples of permissions include:

- Managing products.
- Receiving stock.
- Adjusting inventory.
- Processing orders.
- Releasing pre-orders.
- Assigning riders.
- Verifying bank transfers.
- Issuing refunds.
- Viewing financial reports.

Initial staff roles may include:

- Super Administrator.
- Business Owner.
- Operations Manager.
- Inventory Manager.
- Sales Representative.
- Packing Staff.
- Dispatcher.
- Customer Support.
- Accountant.

One person may perform several of these functions.

### 8.3 Customer ownership

Customer-facing endpoints must enforce record ownership on the server.

- Customers may view and manage their own profiles and saved addresses.
- Approved profile collection: full name is required, email is optional, and the OTP-verified phone is read-only identity. Changing the email clears `email_verified_at`; no separate email verification flow is part of this unit.
- Saved addresses store structured fields (`label`, `street`, `city`, `state`, `delivery_zone`, optional `landmark` and `notes`, `is_default`) validated against the approved Ibadan delivery zones.
- Each customer has at most one default address. The first address becomes default; selecting another default clears the previous one; deleting the default promotes the most recently updated remaining address; unsetting default on the current default without assigning another is rejected.
- Checkout resolves the default address from the authenticated customer via the Customer domain query rather than trusting client-submitted ownership IDs.
- Customers may view their own carts and orders only.
- Customers may request cancellation only for their own order and only before dispatch.
- Customers cannot set their own payment status, order status, discount amount, stock quantity or fulfilment measurement.
- Knowing or guessing an order ID must not grant access to another customer's order.

Ownership must be checked on every applicable read and write operation.

### 8.4 Staff authorization

Staff actions are authorized by their assigned roles and permissions.

Sensitive operations must record the acting staff identity and timestamp.

Examples include:

- Stock adjustments.
- Manual payment verification.
- Refunds.
- Pre-order release.
- Price changes.
- Rider assignments.
- Permission changes.
- Catalogue mutations (`catalog.manage`): creating/updating/publishing/unpublishing products and maintaining categories, with `catalog_audits` recording the acting staff member.

### 8.5 Riders

Independent dispatch riders are external delivery resources, not application users in the initial release.

The system stores necessary rider contact details and links a rider record to an order assignment.

Riders do not receive:

- A dedicated application.
- A staff login.
- Access to the administrative dashboard.

### 8.6 WhatsApp identity

A WhatsApp phone number can be used to associate a conversation with a customer record.

However, an incoming message alone must not be treated as proof of identity for sensitive account actions.

Account linking, identity verification and actions such as exposing order details or changing delivery information must follow the approved authentication and verification flow.

### 8.7 Mobile authorization boundary

The mobile application does not define its own authorization policy.

The main application authorizes access to customer records and protected business operations.

Mobile screens may hide unavailable actions for usability, but server-side authorization remains mandatory.

---

## 9. Payments and Order Processing

### 9.1 Payment boundary

The Payment domain provides a common contract for Paystack and Flutterwave.

Each payment record stores:

- Provider used.
- Provider transaction reference.
- Amount and currency.
- Payment status.
- Relevant verification metadata.
- Relevant webhook/event identifiers.

Changing the active gateway applies to new payment attempts only.

It must not change the provider identity or history of existing transactions.

**Unit 020 administration decision:** The active gateway selected by an administrator is persisted as a single Payment-domain setting with the acting staff member and timestamp, and overrides `PAYMENT_ACTIVE_GATEWAY` for new payment attempts. Every selection is also recorded in a Payment-domain audit history with actor and previous/new provider. The environment value remains the initial/default selection when no administrator setting exists. Paystack and Flutterwave require their secret and webhook keys; bank transfer requires a non-placeholder account name, number and bank name. Provider credentials and webhook secrets remain deployment environment secrets; the admin interface reports only whether required settings are present and never reads or writes their values.

Changing the active gateway requires the dedicated `payments.manage-gateways` staff permission. Payment verification remains controlled separately by `payments.verify`.

### 9.2 Payment verification

Payment confirmation must be based on server-side verification or a validated provider webhook.

Do not trust:

- A client redirect alone.
- A browser-supplied success value.
- A mobile-supplied payment status.
- A WhatsApp message claiming payment succeeded.

Webhook processing must be idempotent.

Duplicate delivery of the same event must not:

- Confirm the same payment twice.
- Duplicate payment effects.
- Trigger fulfilment more than once.
- Issue duplicate rewards.
- Duplicate inventory movements.

### 9.3 Bank transfers

Bank transfers support manual and intended automatic verification.

The automatic verification provider and exact reconciliation workflow remain undecided.

Manual verification must be restricted to appropriately authorized staff and recorded in the audit trail.

### 9.4 Payment and order state separation

Payment state and order state are distinct.

A successful payment does not by itself mean that an order is:

- Packed.
- Dispatched.
- Delivered.

Each state transition must follow the appropriate Order, Fulfillment or Delivery workflow.

---

## 10. Background Processing and Notifications

### 10.1 Background tasks

There is no AI model or AI-powered business decision feature in the initial project.

Laravel Queues are sufficient for the background work currently identified.

Suitable queued work includes:

- Sending WhatsApp, email, push or in-app notifications after relevant business events.
- Processing inbound WhatsApp messages and provider callbacks.
- Sending payment-related notifications after payment verification.
- Processing media uploads or image transformations where needed.
- Generating scheduled reports.
- Retrying transient external-provider requests.
- Processing notification delivery and related status updates.

Payment and inventory correctness must not depend on a queue job eventually running.

Persist the critical business transaction first, then queue external side effects.

Queue jobs that may be retried must be safe to run more than once.

The queue driver/backend remains undecided. Laravel Queues is the confirmed application-level approach.

### 10.2 Notifications

The main application owns server-side notification dispatch and notification records where persistence is required.

The mobile repository owns device-side push registration and handling.

For the Unit 026 launch slice, in-app database notifications and email are approved. In-app records are written after a supported business event commits; email delivery is queued through Laravel's configured mailer. Notification content is managed in the Communication domain and is mapped from order status changes, payment verification and rider assignment.

Push delivery and the provider-owned device-token API remain undecided and are not part of the approved launch slice. Do not register or store mobile device tokens until a push provider and token contract are approved. Deferred push/provider/device-token scope is recorded in `context/revisits-note/visit-004.md`.

The main repository must expose the necessary API contract for supported channels and, once push is approved:

- Registering device tokens.
- Updating device registrations.
- Removing/unregistering device tokens.
- Managing supported notification preferences.

The push provider and notification preferences remain undecided.

### 10.3 Real-time updates (Unit 027)

Laravel Reverb delivers selected updates over **authenticated private channels only**; no public event streaming is enabled. Channel authorization is defined in `routes/channels.php`:

| Private channel | Authorized subscribers | Purpose |
|---|---|---|
| `customers.{customerId}.orders` | Active customer on the `web` guard, matching own ID | Order status and delivery/rider updates for own orders |
| `staff.operations` | Active staff on the `staff` guard | Administrative order status and rider-assignment updates |
| `staff.{staffId}.notifications` | Active staff on the `staff` guard, matching own ID | Staff database-notification updates |

Broadcast events (`App\Domains\Realtime\Events`) are emitted only for selected facts: order status changes, rider assignments, and staff database notifications. Payloads are minimal identifiers (for example `order_id` or `staff_user_id`) with no customer contact details, order totals or payment secrets. Dispatch happens after the database transaction commits, and broadcast/dispatch failures are caught and logged so they never roll back or block persisted business state. Reverb and queued broadcast jobs are delivery mechanisms only.

Customer tracking and admin order/notification pages subscribe through Laravel Echo and treat each message as an invalidation hint, refetching authoritative state from Laravel (MySQL) after events and on WebSocket reconnect. Ordinary page refresh/polling remains available when disconnected.

**Assumption recorded for Unit 027 §7:** all real-time channels are private; deployment topology (Reverb server and queue worker placement/sizing) remains an open architecture decision (§14, #20).

---

## 11. Core Architectural Invariants

These rules are required system properties.

Controllers, jobs, integrations and user interfaces must not bypass them.

### 11.1 Server authority

Product prices, stock availability, discounts, order totals, payment status, fulfilment status and permissions are validated by Laravel.

A client application or WhatsApp message cannot directly declare these values valid.

### 11.2 Historical order preservation

After order placement, each order item retains the requested product/variation, exact requested quantity, applicable unit price and calculated totals.

Later product or price edits must not change historical order contents or amounts.

### 11.3 Exact quantity fulfilment

Customers receive the exact quantity they ordered.

Weighing is an internal fulfilment task.

Staff must portion the product to the requested quantity. An item cannot be marked as packed if its recorded measured quantity does not satisfy the approved quantity rule.

Customers are not charged for unrequested quantity differences.

**Unit 022 decision (2026-12-23):** measured quantities use two decimal places in the order item's sale unit, with no unit conversion or tolerance. Every staff measurement attempt is retained with actor and timestamp. An under/over reading is not eligible for packing; staff must record a corrected exact measurement. Staff fulfilment operations require `orders.manage`. Every item must be picked before an order enters weighing, every latest measurement must be exact before an order enters packing, and every item must be packed before the order can move to `rider_assigned`. This does not change the customer's requested quantity, line price or order totals.

### 11.4 Prevent stock overselling

Available-stock orders must be checked against current usable inventory and active reservations using transaction-safe database operations.

An active reservation must not cause the same stock quantity to be available to another order.

Physical stock is recorded as consumed through the fulfilment/inventory process, not by trusting a client-side cart value.

### 11.5 Paid pre-orders

A pre-order is paid at placement.

It is recorded as paid only after payment verification.

It remains in an awaiting-stock state and is not treated as ready for normal fulfilment merely because payment succeeded.

### 11.6 Manual pre-order release

Receiving stock does not automatically move pre-orders into fulfilment.

An authorized administrator must review and release an eligible pre-order.

### 11.7 FIFO and full-quantity pre-orders

Pre-orders are processed FIFO.

The oldest paid pre-order has priority.

A pre-order is not partially fulfilled. The full requested quantity must be available before it is released.

Partially received stock remains in general inventory and is not reserved for an incomplete pre-order under the agreed MVP workflow.

### 11.8 Separate payment and order states

Payment success does not automatically mean an order is packed, dispatched or delivered.

Each state transition must follow the order workflow.

### 11.9 Idempotent payment processing

Repeated webhooks, retries or duplicate provider callbacks must not record the same payment more than once, issue duplicate rewards or trigger fulfilment more than once.

### 11.10 Historical payment gateway identity

Switching the active gateway affects new payment attempts only.

Existing payment records retain the gateway and transaction reference that created them.

### 11.11 Cancellation restrictions

Customers may cancel their own order before dispatch.

A dispatched order cannot be cancelled through the ordinary customer cancellation flow.

Any exceptional resolution is handled by authorized staff.

### 11.12 Customer record ownership

Every customer-facing read or write involving profiles, addresses, carts and orders must enforce ownership on the server, regardless of the record identifier supplied by the client.

### 11.13 Staff authorization

Administrative actions require the relevant permission.

Multiple roles may be assigned to one staff account.

Sensitive actions must be attributable to the staff member who performed them.

### 11.14 Riders remain external resources

Riders are not staff accounts in the MVP.

A rider assignment records an external dispatch resource and contact details. It does not grant that rider access to the administrative application.

### 11.15 One authoritative business implementation

Web, mobile and WhatsApp must use the same central business operations.

No client or integration may create a separate authoritative implementation of pricing, inventory, checkout, payment verification or order processing.

### 11.16 Cache and real-time messages are not authoritative

Cached stock, prices or order status and WebSocket events are temporary/distribution data.

Critical decisions must use current persisted state.

### 11.17 Audit important business changes

Important changes to inventory, prices, orders, payments, refunds, pre-order release, rider assignments and staff permissions must record who performed the action and when.

### 11.18 Single-warehouse MVP

The MVP operates one warehouse in Ibadan.

Initial workflows must not assume multi-warehouse transfers, city-level stock allocation or marketplace vendor inventory.

---

## 12. Security and Operational Requirements

The main application is responsible for the security and operational integrity of the authoritative backend.

The implementation must:

- Validate all incoming requests at application boundaries.
- Enforce authorization and customer ownership on the server.
- Verify external webhook authenticity.
- Make payment and other retryable integration processing idempotent.
- Protect sensitive credentials and environment configuration.
- Avoid exposing secrets in logs, API responses or error messages.
- Record important staff and business operations in an audit trail.
- Use database transactions for critical multi-record business operations.
- Use appropriate database constraints and concurrency controls.
- Keep cache and client-side state separate from authoritative business data.
- Provide automated database backups and a documented recovery approach.
- Monitor application errors and failed background jobs.
- Keep production deployment configuration separate from source-controlled secrets.

Specific monitoring, backup, retention and deployment service choices remain open until approved.

---

## 13. Explicitly Out of Scope

The initial architecture does not include:

- Microservices or independently deployed business services.
- A second backend for the mobile application.
- A separate React customer web repository or deployment.
- A multi-vendor marketplace or supplier portal.
- Multiple operational cities or multi-warehouse allocation.
- A dedicated rider mobile application or rider self-service portal.
- Automated rider assignment or live GPS tracking.
- Recurring subscription orders or automatic recurring charges.
- Automated partial pre-order fulfilment.
- AI-driven pricing, stock allocation, product recommendations or customer support.
- Kubernetes or enterprise-scale distributed infrastructure.

These capabilities may be reconsidered when there is a demonstrated business need. They are not prerequisites for launching the Ibadan operation.

---

## 14. Decisions to Resolve Before Relevant Implementation

The following decisions remain open.

They must be resolved before implementing features that depend on them.

| # | Decision | Notes |
|---:|---|---|
| 5 | API contract details | Define exact endpoints, payloads, response envelopes, errors and pagination. |
| 6 | Payment handoff | Define provider handoff, mobile return/deep-link and server verification sequence. |
| 7 | React integration conventions | Define the specific React/Laravel integration and asset structure. The integrated repository/deployment boundary is already approved. |
| 8 | Admin UI implementation | Select the Laravel-compatible rendering/UI approach. |
| 9 | WhatsApp provider | Select the initial provider and confirm supported ordering/conversation capabilities. |
| 10 | Queue backend | Select the first production queue driver/backend. |
| 11 | Cache backend | Select the first production cache backend. |
| 12 | File storage | Select production storage and define backup/retention for uploaded media. |
| 13 | Mobile offline behaviour | Define offline use cases, cached data and conflict policy. |
| 14 | Push notifications | Select the provider and define server/mobile responsibilities. |
| 15 | Weight precision | Define quantity precision, units and allowed increments for variable-weight products. |
| 16 | Bank-transfer verification | Select an automatic verification provider and define manual reconciliation steps. |
| 17 | Refunds | Define refund approval, authorization and execution rules. |
| 18 | Audit and financial retention | Define retention requirements for payment, accounting, security and legal records. Review the proposed six-month retention period before implementation. |
| 19 | Notifications | Confirm MVP notification channels and notification-template administration requirements. |
| 20 | Deployment topology | Confirm server sizing, deployment process, backups and production services. |

Do not silently convert any of these unresolved decisions into an implementation requirement.

---

## 15. Architecture Change Control

The repository boundaries and ownership rules in this document are approved architectural decisions.

Any proposed change that introduces a second backend, changes repository ownership, moves authoritative business logic into the mobile application, creates a separate customer web deployment or introduces independently deployed business services requires explicit architectural approval.

Changes to unresolved technology decisions must be recorded in the relevant documentation once approved.

When architecture changes, review the affected:

- Feature specifications.
- API contract documentation.
- AI workflow rules.
- Code standards.
- Tests and implementation conventions.
- Main-to-mobile coordination requirements.

The implementation and documentation must describe the same approved architecture.
