# FRESH FREEZE — Code Standards

## 1. Purpose

This document defines the coding conventions and implementation rules for FRESH FREEZE. It is intended to keep the codebase understandable and reliable for a small team or a solo developer.

FRESH FREEZE is a Laravel modular monolith with domain-oriented code organization. The initial system serves one FRESH FREEZE warehouse in Ibadan and supports customer web/mobile applications, an administrative interface and WhatsApp ordering. The standards prioritize correct inventory, orders and payments over unnecessary abstraction.

These standards apply to backend code, API contracts, web/mobile client code, database changes, integrations, tests and operational code.

### Guiding principles

1. Put business rules in the domain that owns them.
2. Keep controllers, UI components and integration callbacks thin.
3. Prefer the simplest implementation that preserves correctness.
4. Make important state changes explicit, validated and auditable.
5. Treat MySQL as the authoritative source for business state.
6. Do not introduce frameworks, packages or abstraction layers without a clear current requirement.
7. Keep external providers replaceable only where the project has an established need. Payment gateways are the confirmed driver-based integration; do not build generic driver frameworks for every integration by default.

## 2. Technology and Tooling Standards

| Area | Standard | Notes |
|---|---|---|
| Backend | PHP with Laravel | Use the PHP and Laravel versions selected for the project. Keep versions consistent across local, test and production environments. |
| PHP style | PSR-12 and Laravel conventions | Run Laravel Pint before merging or releasing changes. |
| Architecture | Modular monolith with domain-oriented boundaries | Do not split domains into separately deployed services for the MVP. |
| Database | MySQL | Use migrations as the source of schema changes. |
| Customer web | React | Components communicate with Laravel through the defined API or approved server integration. |
| Customer mobile | NativePHP | Treat mobile as a client of the Laravel backend. Offline data is a local cache, not business authority. |
| Admin | Laravel-based web interface | The specific UI rendering approach remains to be selected. |
| API | Versioned REST API under `/api/v1/` | Mobile clients and external integrations use documented API contracts. |
| Real-time | Laravel Reverb | Use for timely delivery of selected updates, not as the source of truth. |
| Background work | Laravel Queues | Queue backend/driver remains to be selected. Jobs must tolerate retries. |
| Payment | Paystack and Flutterwave behind a shared contract | Preserve provider identity and transaction references on every payment. |
| File storage | Laravel filesystem abstraction | Production disk choice between local storage and Cloudinary remains to be finalized. |
| Automated tests | Laravel/PHP test suite and client-side tests where applicable | Critical business invariants must be covered by automated tests. |

Do not assume a particular PHP/Laravel version, queue backend, cache backend, API authentication package, React build tool or WhatsApp provider until it has been selected and recorded in the project documentation.

## 3. Repository and System Boundaries

The backend should follow the domain layout defined in `architecture.md`:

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
│   │   ├── Api/V1/
│   │   └── Admin/
│   ├── Middleware/
│   ├── Requests/
│   └── Resources/
└── Support/

database/
├── migrations/
├── factories/
└── seeders/

routes/
├── api.php
├── web.php
├── channels.php
└── console.php
```

The React and NativePHP code may live in the same repository or in separate client repositories. That repository/deployment decision is still open. Regardless of physical location, clients must follow the API and ownership rules in this document.

### 3.1 Domain ownership

| Domain | Owns | Examples |
|---|---|---|
| `Identity` | Authentication identities, staff roles, permissions and access policies | Staff access, customer authentication, role assignment |
| `Customer` | Customer profile and address data | Contact details, saved addresses |
| `Catalog` | Product information and product options | Categories, cuts, product descriptions, media references |
| `Pricing` | Current selling prices and price history | Price per kg, package price, price changes |
| `Inventory` | Physical stock and its movements | Receipts, batches, availability, reservations, adjustments, damaged stock |
| `Cart` | Pre-order cart contents and cart calculations | Cart lines, selected variants and requested quantities |
| `Order` | Customer purchase records and order lifecycle | Order creation, immutable order-item details, cancellation, order status |
| `Fulfillment` | Internal preparation of ordered items | Picking, weighing, target quantity, measured quantity, packing status |
| `Delivery` | Dispatch resources and delivery progress | Independent rider records, manual assignment, delivery status and ETA |
| `Payment` | Payment attempts and provider interactions | Gateway drivers, verification, bank transfer records, refunds |
| `Promotion` | Discounts and packages | Owambe packs, package contents and promotional rules |
| `Loyalty` | Repeat-purchase rewards | Ten-order eligibility and reward redemption |
| `Referral` | Referral attribution and rewards | Referral codes, qualifying purchases, ₦1,000 reward |
| `Communication` | External customer communication | WhatsApp messages, notifications, message provider callbacks |
| `Reporting` | Read-oriented summaries | Sales, inventory, payment, customer and rider reports |

### 3.2 Domain folder conventions

Create only the folders a domain actually needs. Do not create empty layers just to make every domain look identical. A domain may use the following structure where useful:

```text
app/Domains/Inventory/
├── Actions/       # Use-case orchestration and state-changing operations
├── Data/          # DTOs or validated data objects crossing application boundaries
├── Enums/         # Domain states and finite value sets
├── Events/        # Facts that have already occurred
├── Exceptions/    # Domain-specific exceptions
├── Models/        # Eloquent persistence models
├── Policies/      # Domain resource authorization, where appropriate
├── Queries/       # Read-oriented queries and reporting views
└── Rules/         # Reusable domain validation rules
```

Use these names consistently, but do not add a class to a folder merely to satisfy a template.

### 3.3 Dependency direction

- HTTP controllers call application actions/services and return API resources or views.
- Domain actions coordinate their domain's rules and persistence.
- A domain may use another domain's public action, query or contract when required.
- Avoid reaching into another domain's internal models, repositories or private implementation details.
- Avoid circular domain dependencies. If two domains need to coordinate, put the workflow in the domain that owns the use case and expose a narrow public operation from the other domain.
- Shared code belongs in `Support/` only when it is genuinely cross-domain and has no clear business-domain owner.
- Do not create a generic repository layer around every Eloquent model. Use Eloquent directly where it is clear and sufficient.

## 4. PHP and Laravel Coding Conventions

### 4.1 Naming

| Item | Convention | Example |
|---|---|---|
| Classes, enums and interfaces | `StudlyCase` | `CreateOrder`, `PaymentGatewayInterface` |
| Methods and variables | `camelCase` | `reserveStock()`, `$requestedQuantity` |
| Constants | `SCREAMING_SNAKE_CASE` | `MAX_PAYMENT_ATTEMPTS` |
| Database tables | plural `snake_case` | `order_items`, `inventory_batches` |
| Database columns | `snake_case` | `requested_quantity`, `paid_at` |
| Foreign keys | `{singular_model}_id` | `customer_id`, `order_id` |
| Routes | kebab-case paths and resource-oriented names | `/api/v1/pre-orders` |
| React components | `PascalCase` | `ProductCard.tsx` |
| React hooks | `use` + `camelCase` | `useCart()` |

Use names that describe the business meaning. Prefer `releasePreOrder()` to `processItem()` and `reserveAvailableStock()` to `updateQuantity()`.

### 4.2 Types and method design

- Add parameter and return types to application/domain methods wherever practical.
- Use PHP enums for finite, well-defined domain states when they improve clarity.
- Use dedicated value objects or DTOs when they make a meaningful boundary clearer; do not create one for every scalar value.
- Keep methods focused on one operation and avoid long methods with multiple unrelated responsibilities.
- Prefer explicit method names over generic methods such as `handle()`, `process()` or `manage()` when the operation has a specific business meaning.
- Avoid boolean parameters that make calls ambiguous. Prefer separate named operations or a small options object when needed.
- Do not use magic strings for order, payment, inventory or fulfilment states. Centralize and validate state values.

### 4.3 Controllers and request handling

Controllers must remain thin. A controller should:

1. Receive the HTTP request.
2. Apply authentication and authorization middleware/policies.
3. Use a Form Request or equivalent request validator.
4. Call the appropriate application action.
5. Return a response through an API Resource, redirect or view.

Controllers must not contain inventory allocation algorithms, payment verification logic, order state machines or complex pricing calculations.

Use Form Requests for HTTP input validation. Domain rules must also be enforced inside the domain operation so that they cannot be bypassed by another entry point such as WhatsApp, a queue job or an admin action.

### 4.4 Models and mass assignment

- Define explicit relationships and casts on Eloquent models.
- Protect sensitive and server-controlled fields from mass assignment.
- Do not pass an unfiltered request payload directly to `Model::create()` or `update()`.
- Do not allow clients to set calculated totals, payment status, stock balance, order status, internal measured quantity or audit actor fields.
- Keep model methods focused on persistence-related behaviour and simple domain behaviour. Put multi-step use cases in domain actions.
- Avoid hiding important business workflows in model observers. Use explicit actions for critical state changes.

### 4.5 Comments and documentation

- Write code that explains itself through names and structure.
- Comment why a non-obvious business rule exists, not what the next line does.
- Document public integration contracts and non-obvious calculations.
- Update `architecture.md`, this document or the relevant feature specification when a change alters an established boundary or invariant.

## 5. Business Logic and Data Integrity

### 5.1 Orders and prices

- Calculate product prices, discounts, delivery fees and order totals on the server.
- Never trust totals or unit prices submitted by a browser, mobile app or WhatsApp message.
- Store a snapshot of the purchased product/variation, requested quantity, unit price, discount and line total on each order item.
- Do not recalculate historical orders using today's catalogue price.
- Use explicit order state transitions. Do not let a generic update endpoint set any status supplied by a client.
- Customer cancellation is allowed only for that customer's order and only before dispatch. Exceptions after dispatch are staff-managed workflows.

### 5.2 Money and quantity

- Never use PHP floating-point values for money.
- Use one consistent money representation throughout the database, domain layer and payment adapters. Integer minor units (kobo for NGN) are preferred; if a different representation is selected, document it and apply it consistently.
- Convert to the payment provider's required amount format only inside the relevant payment adapter.
- Never mix naira and kobo in the same field or method contract.
- Do not use floating-point types for weights or stock quantities. Use MySQL `DECIMAL` or a documented integer base unit and perform decimal-safe arithmetic.
- Define the supported weight precision, unit conversion and permitted increments before finalizing inventory/order migrations. Do not invent rounding behaviour in individual features.
- Make rounding rules explicit and centralized. Do not round weights or money differently in the web app, mobile app and backend.

### 5.3 Inventory

- Inventory changes must be performed through Inventory-domain operations.
- Record stock receipts, reservations, releases, fulfilment consumption, adjustments, damage and expiry as traceable movements.
- Protect concurrent stock changes with database transactions and appropriate row-level locking or atomic updates.
- Calculate availability from authoritative stock records and active reservations; a cached stock figure is display-only.
- An ordinary in-stock order must not reserve more than the available quantity.
- Do not let cart creation alone permanently consume physical stock.
- Do not silently edit historical inventory movements. Correct mistakes with a new adjustment/movement and an audit record.

### 5.4 Fulfilment measurements

- Preserve the customer's requested quantity separately from staff's target and measured quantities.
- Weighing and portioning are internal operations.
- Staff must prepare exactly the quantity ordered. An item must not be marked packed until its recorded measurement satisfies the agreed quantity and unit precision.
- Do not modify the customer's requested quantity or paid order amount to hide a packing discrepancy.
- The measurement precision and permitted tolerance must be explicitly defined before implementation; do not introduce an undocumented tolerance.

### 5.5 Pre-orders

- A pre-order is paid at placement and is recorded as awaiting stock only after payment has been verified.
- A pre-order does not enter normal fulfilment automatically when stock is received.
- An authorized administrator must manually release an eligible pre-order.
- Process eligible pre-orders FIFO using one consistent, persisted ordering timestamp. Define the timestamp used for FIFO before implementation and use a deterministic tie-breaker such as the order primary key.
- Release a pre-order only when its entire requested quantity is available.
- Do not partially fulfil pre-orders in the MVP.
- Under the agreed MVP workflow, partial receipts remain general inventory and are not reserved for an incomplete pre-order.
- Supplier delays and exceptional pre-order cases are handled manually by administrators.

## 6. Database and Migration Standards

- Every schema change must be made through a migration committed to source control.
- Migrations must be safe to run in a clean environment and must not depend on production-only data.
- Add foreign keys and indexes for important relationships and commonly queried fields, especially order number, customer, status, payment reference, product, batch and timestamps.
- Use unique constraints for identifiers that must be unique, such as provider transaction references within the appropriate provider scope and referral codes.
- Use database transactions for operations that update multiple related records and must succeed or fail together.
- Use row locking or another transaction-safe strategy for concurrent stock reservations and other contention-sensitive updates.
- Avoid storing relational business data in JSON columns. JSON is suitable for bounded provider payload snapshots or metadata that is not used as the primary relational model.
- Do not store binary images or videos in MySQL. Store them through the configured file storage disk and keep metadata/path references in the database.
- Do not hard-delete orders, payments, inventory movements or audit records as a routine way of correcting mistakes. Use explicit statuses, reversal records or adjustments where appropriate.
- Use soft deletes only when there is a clear business need and when they do not undermine financial, stock or audit history.
- Use factories for repeatable test data and seeders for required reference data. Do not use production customer/order data in development fixtures.

## 7. API Standards

### 7.1 Versioning and boundaries

- Place supported API endpoints under `/api/v1/`.
- Keep API controllers separate from admin/web controllers.
- Mobile clients and WhatsApp integrations must use the same central business rules as web and admin workflows.
- Do not expose internal Eloquent models directly. Use API Resources or explicit response DTOs.
- Treat the API as a public boundary: validate every input and authorize every operation on the server.

### 7.2 Request and response conventions

- Use consistent JSON field naming. The API should use `snake_case` keys unless the API contract explicitly documents an exception.
- Use ISO 8601 timestamps with timezone information in API responses. Store timestamps consistently in the database (prefer UTC) and present business-facing times in the `Africa/Lagos` timezone.
- Return appropriate HTTP status codes for validation errors, unauthenticated requests, forbidden actions, missing records and conflicts.
- Use a consistent error response shape with a stable machine-readable code and a safe human-readable message.
- Paginate collection endpoints that can grow, such as products, orders, inventory movements and reports.
- Do not return secrets, internal provider credentials, stack traces or unnecessary personal data.
- Document request fields, response fields, authorization requirements and important side effects for each endpoint.

### 7.3 Idempotency and retries

- Protect order creation and payment initialization against accidental duplicate submissions where retries or double taps are possible. Use an idempotency key or an equivalent server-side duplicate prevention strategy.
- Provider webhook endpoints must verify signatures/authenticity and process each provider event idempotently.
- A retry must not duplicate a payment, stock movement, referral reward, loyalty reward or fulfilment transition.

## 8. Authentication, Authorization and Security

- Keep customer and staff authentication flows separate as agreed for the product.
- The concrete authentication mechanism and Laravel guard/token package remain decisions to finalize; do not assume them in domain code.
- Use RBAC for staff access. A staff account may have multiple roles, and permissions should be checked through policies or a centralized authorization mechanism.
- Prefer permission checks such as `inventory.adjust` or `orders.release-preorder` over scattered checks for role names.
- Enforce customer ownership on the server for profiles, addresses, carts and orders. An ID supplied by a client is never proof of ownership.
- Staff actions require the permission appropriate to the operation. Sensitive operations must record the staff actor and timestamp.
- Riders are external dispatch resources in the MVP, not staff users and not authenticated application users.
- Do not treat an incoming WhatsApp phone number as sufficient authentication for disclosure of private order details or sensitive account changes.
- Store secrets in environment configuration or an approved secret store. Never commit API keys, passwords, OTP secrets, signing keys or database credentials.
- Never log passwords, OTP values, access tokens, payment credentials, full bank details or provider secrets.
- Validate and sanitize uploaded files. Enforce allowed MIME types, file size limits and safe storage names. Do not trust client-supplied file extensions.
- Apply rate limits to authentication, OTP requests, public checkout, sensitive endpoints and provider callback routes as appropriate.
- Verify payment webhook signatures using the provider's documented method before acting on the payload.
- Use HTTPS in production for customer, admin, API and webhook traffic.

## 9. Payment Integration Standards

- Payment provider-specific code belongs inside `Payment` drivers/adapters.
- Define one shared payment contract for supported gateways. Keep the contract focused on operations actually required by FRESH FREEZE, such as initiating a payment, verifying a transaction and handling provider-specific capabilities.
- Do not leak Paystack or Flutterwave response formats into Order, Cart or Fulfillment domains.
- Every payment attempt must retain its provider, provider reference, amount, currency, status and relevant timestamps.
- Changing the active gateway applies to new payment attempts only. Historical payments must retain their original provider and reference.
- A client redirect or client-side success message is not proof of payment. Verify payment server-side or through an authenticated provider webhook.
- Treat webhooks as untrusted input until their authenticity is verified.
- Make webhook processing idempotent and persist enough event/reference information to safely recognize duplicates.
- Keep payment status separate from order, fulfilment and delivery status.
- Bank transfer manual verification must record the staff member who verified it. Automatic verification must use a trusted provider/integration and follow the same payment-recording rules.
- Do not add a generic plugin system for non-payment integrations unless an actual provider-switching requirement is approved.

## 10. Queues, Events and Real-Time Updates

### 10.1 Queued jobs

Use Laravel Queues for work that can happen after the main request, such as notifications, WhatsApp message processing, media processing, scheduled reports and retryable external-provider calls.

- Persist the critical business change before dispatching external side effects.
- Dispatch jobs after the database transaction commits when they depend on committed data.
- Jobs must be safe to retry and must not repeat irreversible effects.
- Make job payloads small. Pass record identifiers rather than large Eloquent object graphs where practical, then reload current state when the job runs.
- Handle permanent failures and exhausted retries visibly through logging/monitoring; do not silently discard failed payment or customer communication work.
- Do not rely on a queue job to enforce stock availability, verify the payment amount or authorize a user.

### 10.2 Domain events

- Use events to communicate that a meaningful business fact has occurred, such as `OrderPlaced`, `PaymentVerified` or `OrderDispatched`.
- Name events in past tense and do not use events as a substitute for a direct use-case method when an immediate result is required.
- Event listeners that send notifications or call external providers should be retry-safe.
- Keep event payloads limited to identifiers and necessary immutable context; do not include secrets or unnecessary personal data.

### 10.3 Reverb and client state

- Broadcast only updates that improve the customer or staff experience, such as order status changes and relevant admin alerts.
- Persist state changes in MySQL before broadcasting.
- A WebSocket message is a notification that state may have changed; clients should retrieve the current authoritative record through the API.
- Handle disconnected clients and missed broadcasts. The application must still work through ordinary API refresh/polling.

## 11. React and NativePHP Client Standards

- Keep UI components focused on rendering and user interaction.
- Keep API communication in a shared API client/service layer rather than scattering raw HTTP calls throughout components.
- Keep server-side business rules on Laravel. The client may provide immediate convenience validation, but the backend must repeat all important validation and authorization.
- Do not calculate authoritative prices, discounts, delivery fees, available stock or payment status only on the client.
- Treat API responses as the source for current price, inventory, order and payment state.
- Keep loading, empty, error, offline and retry states explicit in customer-facing screens.
- Prevent accidental duplicate submissions during checkout/payment initiation, while still relying on server-side idempotency.
- Do not store gateway secrets or privileged credentials in client code or mobile application bundles.
- Mobile offline storage may keep previously fetched catalogue or other approved display data. Revalidate stock, price, account ownership and order/payment state with the server before committing an action.
- Keep React components, hooks and API types named consistently. Use `PascalCase` for components and `camelCase` for functions and variables.
- The chosen JavaScript/TypeScript tooling and exact formatting/lint rules should be recorded when the frontend setup is finalized.

## 12. File Upload and Media Standards

- Use Laravel's filesystem abstraction; do not hard-code local filesystem paths or provider-specific URLs in domain logic.
- Store file references and metadata in MySQL; store the actual binary content on the configured disk.
- Use generated storage names rather than trusting user-supplied filenames.
- Validate file size and MIME type server-side.
- Make uploads private by default where they contain operational or customer information. Product media intended for public catalogue display may be publicly readable.
- Do not make a customer-facing trust claim (such as a batch photograph or storage label) unless the associated information has been recorded and verified by the business workflow.

## 13. Testing Standards

Tests are required for business behaviour, not just for whether a route returns a successful response.

### 13.1 Test levels

| Test type | Use for |
|---|---|
| Unit tests | Pure calculations, value objects, pricing rules, quantity conversions and small domain rules |
| Feature tests | HTTP endpoints, authentication, authorization, checkout, order transitions and admin workflows |
| Integration tests | MySQL transactions, inventory reservation concurrency where practical, payment adapter behaviour and webhook processing |
| Client tests | Important React UI behaviour, API error handling and checkout interaction |

Use factories and controlled fake providers. Tests must not call live payment gateways, WhatsApp accounts or production storage.

### 13.2 Required high-value test cases

At minimum, automated tests must cover:

1. A customer cannot read or modify another customer's address, cart or order.
2. A customer cannot cancel an order after it has been dispatched.
3. A client cannot submit its own trusted order total, discount, payment status or stock balance.
4. Two concurrent checkout attempts cannot reserve the same stock quantity twice.
5. A stock reservation reduces availability for other orders and is released correctly when the order is cancelled under the permitted workflow.
6. An order item cannot be marked packed unless its recorded measured quantity satisfies the requested quantity under the configured unit precision.
7. A paid pre-order remains awaiting stock and is not automatically released when inventory is received.
8. Pre-orders are considered FIFO and are released only when the full requested quantity is available and an authorized administrator approves release.
9. Duplicate payment webhooks do not duplicate payment effects, stock consumption, fulfilment, loyalty rewards or referral rewards.
10. Switching the active payment gateway does not change the provider recorded on historical payments.
11. A user with multiple roles receives the combined permissions granted by those roles, without gaining unrelated permissions.
12. Unauthorized staff cannot adjust inventory, verify transfers, issue refunds or release pre-orders.

### 13.3 Test data and environment

- Tests must be repeatable and independent of execution order.
- Do not depend on real current time; freeze/mock time for time-sensitive rules such as FIFO, promotions and cancellation windows.
- Do not use live credentials in test configuration.
- Add a regression test when fixing a production bug that could recur.

## 14. Error Handling, Logging and Observability

- Use domain-specific exceptions or explicit result types for expected business failures, such as insufficient stock, invalid order transition or unauthorized pre-order release.
- Convert exceptions to safe HTTP/API responses at the application boundary.
- Do not expose stack traces, SQL errors, provider secrets or internal implementation details to customers.
- Log unexpected failures with useful context such as order ID, payment ID, provider reference, job ID or correlation/request ID.
- Avoid logging full customer records, OTPs, access tokens, bank details or payment secrets.
- Use appropriate log levels: expected validation/business conflicts should not be reported as unexplained application crashes.
- Monitor failed jobs, payment webhook errors, integration failures and application exceptions in production.
- Important state-changing actions must create audit records with actor, action, affected record and timestamp.

## 15. Git and Change Management

Use small, focused commits that describe the change. A lightweight commit format is recommended:

```text
feat(inventory): add stock receiving
fix(payment): ignore duplicate webhook events
test(order): cover cancellation after dispatch
refactor(catalog): simplify product query
```

Before considering a change complete:

1. Run the relevant automated tests.
2. Run PHP formatting/linting configured for the repository.
3. Check authorization and ownership for every new read/write endpoint.
4. Check database transaction and retry behaviour for state-changing operations.
5. Check that logs and responses do not expose secrets or unnecessary personal data.
6. Update documentation when a business rule, API contract, domain boundary or deployment requirement changes.

Do not combine unrelated features, formatting-only changes and database refactors in one large commit unless there is a clear reason.

## 16. Invariants — Rules the Codebase Must Never Violate

These rules apply to every entry point: web, mobile, admin, WhatsApp, queue jobs, webhooks and scheduled tasks.

1. **Laravel is authoritative.** Clients and external messages cannot set trusted prices, discounts, stock balances, payment status, order status, permissions or fulfilment completion without server-side validation.
2. **Order history is immutable in its commercial meaning.** The product/variation, requested quantity, unit price, discount and totals agreed at purchase must remain historically accurate even when the catalogue changes.
3. **Customers receive exactly what they ordered.** Weighing is internal. Staff must prepare the requested quantity, and an item cannot be marked packed when its recorded measurement fails the configured exact-quantity rule.
4. **The same stock cannot be reserved or sold twice.** Availability checks and reservations must be transaction-safe and based on current persisted inventory and reservations.
5. **A paid pre-order is not automatically fulfilable.** It remains awaiting stock until sufficient stock exists and an authorized administrator manually releases it.
6. **Pre-orders follow FIFO and full-quantity release.** The oldest eligible paid pre-order has priority; no partial pre-order fulfilment is permitted in the MVP.
7. **Payment status is not order fulfilment status.** Payment success does not mean an order is packed, dispatched or delivered.
8. **Payment callbacks are idempotent.** Duplicate webhooks or retries must not create duplicate payments, stock movements, order transitions or rewards.
9. **Historical payments retain their original gateway identity.** Changing the active gateway affects new payment attempts only.
10. **Customer ownership is always enforced server-side.** Knowing another customer's order ID, address ID or cart ID must not grant access.
11. **Staff permissions are checked for every privileged action.** Multiple roles may grant combined permissions, but no operation may rely solely on a hidden UI button for security.
12. **Dispatched orders cannot be customer-cancelled through the normal flow.** Any exceptional resolution after dispatch is an authorized staff process.
13. **WhatsApp messages do not bypass domain rules.** Orders or requests received through WhatsApp must pass the same validation, pricing, inventory, payment and authorization rules as other channels.
14. **Cache and WebSocket messages are never business authority.** Critical decisions use current persisted state; clients can refresh from the API after missed or delayed updates.
15. **Important operational changes are auditable.** Inventory adjustments, price changes, payment verification/refunds, pre-order release, order transitions, rider assignments and permission changes record who acted and when.
16. **Riders are external delivery resources in the MVP.** A rider record or assignment does not create staff access or imply a rider application exists.
17. **The initial operating model is one warehouse in Ibadan.** Do not implement marketplace vendor stock, multi-city allocation or multi-warehouse transfers as hidden assumptions in MVP code.
18. **No AI system makes business decisions in the MVP.** Pricing, inventory allocation, order acceptance and fulfilment are governed by explicit application rules and authorized staff actions.

## 17. Decisions to Finalize Before Implementation

The following details are not fully decided and must be confirmed rather than guessed in code:

- PHP and Laravel versions.
- Exact React/NativePHP repository and build structure.
- Admin UI implementation approach.
- Customer and staff authentication methods and API guard/token mechanism.
- Administrator two-factor authentication.
- Queue driver and cache backend.
- Production file-storage disk and media backup policy.
- WhatsApp Business/API provider and supported workflow.
- Money representation in database and API (integer kobo is recommended).
- Weight precision, unit conversion and permitted increments.
- Exact FIFO timestamp and tie-breaking rule for pre-orders.
- API response/error envelope and API documentation format.
- Refund approval and reconciliation workflow.
- Required notification channels and notification-template management.
- Exact mobile offline use cases.
- Audit, payment and financial record retention periods.

When any of these decisions is made, update this file and `architecture.md` so implementation follows one documented standard.