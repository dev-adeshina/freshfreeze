# FRESH FREEZE — Architecture

## 1. Architecture Overview

FRESH FREEZE will be built as a **Laravel modular monolith** using an API-first approach. The application will serve a React customer web experience, NativePHP customer mobile applications for Android and iOS, and a Laravel-based administrative interface. WhatsApp ordering will connect to the same backend and use the same product, inventory, order and payment rules as other sales channels.

The initial business operation is limited to one FRESH FREEZE warehouse in Ibadan. The application manages stock owned by FRESH FREEZE; it is not a multi-vendor marketplace. Business capabilities are separated into internal domains, but they are deployed as one Laravel application rather than as independently deployed microservices.

The key architecture priorities are correctness of inventory and payments, understandable fulfilment workflows, maintainability by a solo developer, and avoiding infrastructure that the startup does not currently need.

## 2. Stack

| Layer | Technology | Role / notes |
|---|---|---|
| Backend application | Laravel | Main application, business rules, web routes, API endpoints, integrations and administrative workflows. |
| Architecture | Modular monolith; domain-oriented organization | Keeps business capabilities separated inside one deployable application. Microservices are not part of the initial design. |
| Backend language | PHP | Implementation language used by Laravel. The PHP version is to be selected to match the chosen Laravel release and hosting environment. |
| Database | MySQL | Primary system of record for customers, products, inventory, orders, payments, delivery assignments, permissions and audit records. |
| Customer web application | React | Customer-facing browser experience. It communicates with the Laravel backend. Whether it is deployed as a separate SPA or built into the Laravel repository is not yet decided. |
| Customer mobile applications | NativePHP | Customer-facing Android and iOS applications. They use the versioned Laravel API for server-side data and actions. |
| Administrative interface | Laravel | Staff use a web-based administrative interface to manage products, inventory, orders, payments and deliveries. The specific UI approach (for example, Blade or another Laravel-compatible frontend) is still to be selected. |
| HTTP API | Versioned REST API (`/api/v1/`) | Serves the mobile applications and external integrations such as WhatsApp. The API is the supported backend boundary for these clients. |
| Real-time updates | Laravel Reverb | Delivers selected real-time events, especially order progress and relevant administrative notifications. It is not the source of truth for business state. |
| Background processing | Laravel Queues | Runs work that does not need to block a customer or staff request, such as notifications and integration processing. The queue backend/driver is not yet selected. |
| Cache | Laravel Cache abstraction; backend TBD | Holds temporary or derived data only. No cache backend, including Redis, has been selected. Cached values must never be treated as authoritative inventory, payment or order state. |
| Payment integrations | Paystack and Flutterwave drivers behind a shared payment contract | Allows the active gateway for new transactions to be changed without rewriting order-processing logic. Bank transfer is also supported, with manual and automatic verification paths to be defined. |
| WhatsApp integration | One selected WhatsApp Business/API provider initially | Receives and sends WhatsApp messages and connects WhatsApp orders to the central application. Provider selection is still open. The integration should not be treated as an interchangeable-driver platform unless that need is established. |
| File storage | Laravel filesystem; local storage and/or Cloudinary | Stores product images and videos and other uploaded media. The production default and backup strategy are still to be selected. |
| Hosting | DigitalOcean VPS (intended) | Initial application hosting target. Exact server sizing, deployment topology and managed services remain to be decided. |
| Monitoring and operations | Application monitoring, error tracking, queue monitoring and automated database backups | Provides visibility into production failures and supports recovery. The specific service/tool choices are still open. |

### Technology decisions not yet finalized

The following choices are intentionally left open rather than assumed:

- Phone-number authentication method: WhatsApp OTP or phone number and password.
- Administrator two-factor authentication.
- Authentication/session/token implementation for the API and separate staff/customer entry points.
- React deployment structure and the administrative UI rendering approach.
- Queue backend/driver and cache backend.
- WhatsApp provider and the exact supported WhatsApp ordering capabilities.
- Production file-storage default: local storage, Cloudinary or another supported disk.
- Exact mobile offline capabilities and local persistence approach.
- Automated bank-transfer verification provider.

## 3. System Boundaries and Code Ownership

Business rules belong to the domain responsible for them. Controllers, API resources and UI components should translate requests and responses; they should not become the primary location for business logic.

A practical initial Laravel structure is:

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
├── seeders/
└── factories/

routes/
├── api.php
├── web.php
├── channels.php
└── console.php

resources/
├── views/                 # Laravel-rendered admin pages, if selected
└── js/                    # React assets, if kept in the Laravel repository

storage/
└── app/                   # Local uploads, if local storage is selected
```

The exact physical location of the React and NativePHP codebases can be finalized when the repository and deployment structure are chosen. The folder names above establish responsibility, not a requirement to create separate Laravel packages.

### Domain ownership

| Domain / folder | Owns | Must not own |
|---|---|---|
| `Identity/` | Staff and customer authentication concerns, user identities, roles, permissions and access policies. | Product, inventory or order business rules. |
| `Customer/` | Customer profile, contact details, saved delivery addresses and customer-specific account data. | Staff role definitions or payment-gateway implementation. |
| `Catalog/` | Product categories, products, cuts/variations, sale units, descriptions, published status and product media references. | Current stock balances or payment transactions. |
| `Pricing/` | Current selling prices, price rules and price-change history. | Editing historical order prices after an order has been placed. |
| `Inventory/` | Supplier stock receipts, batches, stock balances, reservations, adjustments, damaged/expired quantities and stock movement history. | Customer checkout presentation or payment gateway communication. |
| `Cart/` | Cart contents and pre-checkout quantity calculations. | Confirming payments or making stock permanently available. |
| `Order/` | Order creation, order items, order totals, order channel, order status and cancellation rules. | Direct communication with a particular payment provider or WhatsApp provider. |
| `Fulfillment/` | Picking, weighing, portioning, packing and internal fulfilment measurements/statuses. | Changing what the customer originally ordered or paid for. |
| `Delivery/` | Delivery zones and fees, external rider records, manual rider assignments, delivery status and estimated delivery details. | Rider app functionality; no rider application is planned for launch. |
| `Payment/` | Payment records, gateway selection for new transactions, gateway drivers, verification, bank-transfer records, refunds and reconciliation data. | Deciding product availability or independently changing order fulfilment state. |
| `Promotion/` | Discounts, promotional campaigns and configurable party/bulk packages. | Replacing the base product price history. |
| `Loyalty/` | Qualifying-order counts, reward eligibility, reward issuance and redemption history. | Changing order payment amounts. |
| `Referral/` | Referral codes/links, referral attribution, qualifying conversions and referral rewards. | Authenticating a customer or bypassing order/payment validation. |
| `Communication/` | WhatsApp integration, message handling, notification dispatch and communication records. | Owning order, payment or inventory state. It requests those actions through the relevant domains. |
| `Reporting/` | Read-oriented business reports for sales, orders, inventory, payments, customers and rider performance. | Becoming a second source of truth or directly changing operational records. |
| `Support/` | Small shared technical utilities that are genuinely cross-cutting. | Becoming a general dumping ground for domain-specific business rules. |

### Cross-domain interaction

- A customer checkout request enters through an HTTP controller and invokes the Cart/Order workflow.
- The Order workflow asks Inventory to validate availability and reserve eligible stock for an ordinary in-stock order.
- The Payment domain initiates and verifies the selected payment method. The Order domain records the resulting order state through an explicit application workflow.
- Fulfillment updates packing progress and records internal measurements. Inventory records the corresponding stock movement when fulfilment is completed.
- Delivery manages the rider assignment and delivery progression after packing.
- Communication sends customer/staff messages in response to relevant domain events; message delivery does not itself change business state.
- Reporting reads from the authoritative domain records and does not maintain independent editable copies of operational data.

Domains may call one another through clearly named application services/actions, contracts or domain events where useful. Do not introduce a separate event bus or elaborate framework solely for abstraction.

## 4. Storage Model

### 4.1 MySQL database — authoritative business data

MySQL is the system of record. The following information belongs in relational tables:

| Data area | Examples of records |
|---|---|
| Identity and access | User identities, customer/staff account type, roles, permissions, role assignments, authentication metadata and account status. |
| Customer | Customer profiles, phone numbers, email addresses where collected, and saved delivery addresses. |
| Catalogue | Categories, products, cuts/variations, units, product options, publication status and references to media files. |
| Pricing | Current product/variation prices, effective dates and price-change history. |
| Inventory | Supplier receipts, batches, received quantities, usable/on-hand quantities, reservations, adjustments, damaged/expired stock and stock movements. |
| Cart | Customer cart and cart-line data, where persistence across sessions/devices is supported. |
| Orders | Order headers, order items, requested quantities, unit prices, discounts, delivery fees, totals, channel of origin and status history. |
| Fulfillment | Picking/packing progress, target quantities, measured quantities and staff actions. Measurement records are internal operational data. |
| Pre-orders | Paid pre-order status, creation/payment order, requested quantity, stock-waiting status and administrator release history. |
| Payments | Payment attempts, provider name, provider transaction reference, amount, currency, verification state, webhook/event identifiers and refund/reconciliation records. |
| Delivery | Delivery zones, fee rules, external rider contact records, order-to-rider assignments, estimated delivery details and delivery status history. |
| Promotions | Promotional rules, package definitions, package contents, discounts and validity periods. |
| Loyalty and referrals | Qualifying order records or references, reward eligibility, reward issuance/redemption, referral codes, attribution and conversion records. |
| Communication | WhatsApp conversation/message metadata, message status and references to stored attachments where conversation management requires persistence. |
| Audit | Important staff actions, inventory adjustments, price changes, order status changes, payment events and other security/business audit events. |

Store monetary values as fixed-precision decimal values or integer minor units consistently; do not use floating-point types for money. Store weights/quantities using an appropriate decimal precision and a consistent unit of measure. The exact precision and allowed quantity increments need to be defined for the products before migrations are finalized.

Order items must preserve a snapshot of the product description/variation, requested quantity, unit price, discount and calculated line total at the time of purchase. Later catalogue or price changes must not rewrite historical orders.

### 4.2 File storage — binary content

Files belong in a configured Laravel filesystem disk, not directly in MySQL as binary blobs.

Examples:

- Product photographs.
- Product videos.
- Optional batch or stock-receiving photographs.
- Optional customer-uploaded payment evidence, if that workflow is adopted.
- Other approved operational attachments.

The database stores file paths/keys, disk names, MIME types and relevant metadata. It does not store the file contents.

The brief proposes local server storage and Cloudinary. The production default is not yet decided. Whichever option is selected must be accessed through Laravel's filesystem/storage abstraction so application code does not depend on a hard-coded filesystem path or Cloudinary URL format.

### 4.3 Cache — temporary and derived data

Cache is not a source of truth. It may be used for data that can be safely rebuilt, such as:

- Frequently requested catalogue/category data.
- Public product presentation data that changes infrequently.
- Short-lived integration/session data where appropriate.
- Rate-limit counters and temporary coordination data, using the facilities selected for the deployment.

The cache driver has not been selected. Redis is not an established project decision. Begin with the simplest reliable Laravel-supported configuration for the deployment and add a dedicated cache service only when an observed requirement justifies it.

Never rely on a cached value alone to authorize a payment, confirm an order, allocate inventory or decide that stock is available. Critical stock changes must be protected by database transactions and appropriate row locking/atomic updates.

### 4.4 Mobile offline data

Limited mobile offline functionality is required, but the exact offline use cases are still open. Any local mobile storage should be treated as a client-side cache for previously synchronized data. It must not be authoritative for current prices, stock availability, payment status or final order status. Before submitting an order or payment, the application must reconnect and have the server validate the current state.

## 5. Authentication, Access and Ownership

### 5.1 Separate customer and staff access

Customers and administrators/staff use separate authentication entry points and authorization contexts. The exact authentication mechanism remains to be chosen:

- Customer option: phone number with WhatsApp OTP, or phone number and password.
- Staff option: a separate staff login flow; password and administrator two-factor requirements are to be finalized.

The authentication implementation must support the web application and authenticated API access for NativePHP clients. The specific Laravel guard/token mechanism is not yet a confirmed decision.

### 5.2 Role-based access control

Use RBAC for staff authorization:

- A staff user can hold multiple roles.
- Roles grant one or more permissions.
- Access checks should be based on permissions/policies, not on hard-coded role-name comparisons scattered through controllers.
- Examples of permissions include managing products, receiving stock, adjusting inventory, processing orders, releasing pre-orders, assigning riders, verifying bank transfers, issuing refunds and viewing financial reports.
- A high-privilege administrator role can be given broad permissions, but privileged actions should still be auditable.

Initial staff roles may include Super Administrator, Business Owner, Operations Manager, Inventory Manager, Sales Representative, Packing Staff, Dispatcher, Customer Support and Accountant. The same person may perform several of these functions.

### 5.3 Customer ownership

Customer-facing endpoints must enforce record ownership on the server:

- A customer may view and manage their own profile and saved addresses.
- A customer may view their own carts and orders only.
- A customer may request cancellation only for their own order and only before it is dispatched.
- A customer cannot set their own payment status, order status, discount amount, stock quantity or fulfilment measurement.
- Knowing or guessing an order ID must not grant access to another customer's order.

### 5.4 Staff authorization

Staff actions are authorized by their roles and permissions. Sensitive operations—such as stock adjustments, manual payment verification, refunds, pre-order release, price changes and rider assignment—must record the acting staff identity and timestamp in the audit trail.

### 5.5 Riders

Independent dispatch riders are external delivery resources, not application users in the initial release. The system stores the rider's necessary contact details and links a rider record to an order assignment. Riders do not receive a dedicated app, staff login or access to the administrative dashboard in this scope.

### 5.6 WhatsApp identity

A WhatsApp phone number can be used to associate a conversation with a customer record, but an incoming message alone must not be treated as proof of identity for sensitive account actions. Account linking, identity verification and actions such as exposing order details or changing delivery information must follow the selected authentication/verification flow.

## 6. Payments, Orders and Background Processing

### 6.1 Payment boundary

The Payment domain provides a common contract for Paystack and Flutterwave. Each payment record stores the provider used and its provider transaction reference. Changing the active gateway applies to new payment attempts; it must not change the provider identity or history of existing transactions.

Payment confirmation must be based on server-side verification or a validated provider webhook, not on a client redirect or a value supplied by the browser/mobile app. Webhook processing must be idempotent so duplicate delivery of the same event cannot create duplicate payment effects or fulfil an order more than once.

Bank transfers support both manual and automatic verification in the intended scope. The automatic verification provider and exact reconciliation workflow remain to be selected.

### 6.2 Background tasks

There is no AI model or AI-powered business decision feature in the initial project. Laravel Queues are sufficient for the background work currently identified.

Suitable queued work includes:

- Sending WhatsApp, email, push or in-app notifications after relevant business events.
- Processing inbound WhatsApp messages and provider callbacks.
- Sending payment-related notifications after payment verification.
- Processing media uploads or image transformations where needed.
- Generating scheduled reports.
- Retrying transient external-provider requests.

Payment and inventory correctness must not depend on a queue job eventually running. Persist the critical business transaction first, then queue external side effects. Queue jobs that may be retried must be safe to run more than once. The queue driver/backend is still to be selected; Laravel Queues is the confirmed application-level approach.

### 6.3 Real-time tasks

Laravel Reverb may broadcast events such as order status changes, rider assignment and relevant admin notifications. Reverb is a delivery mechanism for updates only. The authoritative status is always read from MySQL through the backend API.

## 7. Core Invariants

These rules are required system properties. Controllers, jobs, integrations and user interfaces must not bypass them.

1. **The server is authoritative.** Product prices, stock availability, discounts, order totals, payment status, fulfilment status and permissions are validated by Laravel. A client application or WhatsApp message cannot directly declare these values to be valid.

2. **An order preserves what the customer bought.** After order placement, the order item retains the requested product/variation, exact requested quantity, applicable unit price and calculated totals. Later product or price edits must not change historical order contents or amounts.

3. **Customers receive the exact quantity they ordered.** Weighing is an internal fulfilment task. Staff must portion the product to the requested quantity, and an item cannot be marked as packed if its recorded measured quantity does not satisfy the requested quantity. Customers are not charged for unrequested quantity differences.

4. **Stock cannot be sold twice.** Available-stock orders must be checked against current usable inventory and active reservations using transaction-safe database operations. An active reservation must not cause the same stock quantity to be available to another order. Physical stock is recorded as consumed through the fulfilment/inventory process, not by trusting a client-side cart value.

5. **Pre-orders are paid at placement.** A pre-order is recorded as paid only after payment verification. It remains in an awaiting-stock state and is not treated as ready for normal fulfilment merely because payment succeeded.

6. **Pre-orders require manual release.** Receiving stock does not automatically move pre-orders into fulfilment. An administrator must review and release an eligible pre-order.

7. **Pre-orders are processed FIFO and in full.** The oldest paid pre-order has priority. A pre-order is not partially fulfilled; the full requested quantity must be available before it is released. Partially received stock remains in general inventory and is not reserved for an incomplete pre-order under the agreed MVP workflow.

8. **Payment state and order state are distinct.** A payment being successful does not by itself mean an order is packed, dispatched or delivered. Each state transition must follow the order workflow.

9. **Payment callbacks are idempotent.** Repeated webhooks, retries or duplicate provider callbacks must not record the same payment more than once, issue duplicate rewards or trigger fulfilment more than once.

10. **Historical payments retain their original gateway identity.** Switching the active gateway only affects new payment attempts. Existing payment records retain the gateway and transaction reference that created them.

11. **Cancellation is limited to the agreed window.** Customers may cancel their own order before dispatch. A dispatched order cannot be cancelled through the ordinary customer cancellation flow; any exceptional resolution is handled by authorized staff.

12. **Customers can access only their own records.** Every customer-facing read or write involving profiles, addresses, carts and orders must enforce ownership on the server, regardless of the record identifier supplied by the client.

13. **Staff can perform only authorized actions.** Administrative actions require the relevant permission. Multiple roles may be assigned to one staff account, and sensitive actions must be attributable to the staff member who performed them.

14. **Riders are not staff accounts in the MVP.** A rider assignment records an external dispatch resource and contact details. It does not grant that rider access to the admin application.

15. **Messages do not change business state by themselves.** A WhatsApp or notification send/receive event may request an operation, but the corresponding Order, Payment or Inventory domain must validate and record the operation.

16. **Cache and real-time messages are never authoritative.** Cached stock, prices or order status and WebSocket events are temporary/distribution data. Critical decisions must use current persisted state.

17. **Business changes leave an audit trail.** Important changes to inventory, prices, orders, payments, refunds, pre-order release, rider assignments and staff permissions must record who performed the action and when.

18. **The MVP operates one warehouse in Ibadan.** The initial workflows must not assume multi-warehouse transfers, city-level stock allocation or marketplace vendor inventory. Those capabilities are outside the initial scope.

## 8. Explicitly Out of Scope for This Architecture

The initial architecture does not include:

- Microservices or independently deployed business services.
- A multi-vendor marketplace or supplier portal.
- Multiple operational cities or multi-warehouse allocation.
- A dedicated rider mobile application or rider self-service portal.
- Automated rider assignment or live GPS tracking.
- Recurring subscription orders or automatic recurring charges.
- Automated partial pre-order fulfilment.
- AI-driven pricing, stock allocation, product recommendations or customer support.
- Kubernetes or enterprise-scale distributed infrastructure.

These may be reconsidered when there is a demonstrated business need; they are not prerequisites for launching the Ibadan operation.

## 9. Decisions to Resolve Before Implementation

1. Select the customer and staff authentication methods and the Laravel guard/token strategy.
2. Decide whether staff accounts require two-factor authentication.
3. Select the WhatsApp Business/API provider and confirm which ordering and conversation-management features it supports.
4. Decide how the React customer web application and Laravel admin interface will be organized and deployed.
5. Select the Laravel queue driver and cache backend for the first production deployment.
6. Select the production file-storage disk and define backup/retention for uploaded media.
7. Define mobile offline use cases and the exact data that may be cached locally.
8. Define weight precision and allowed increments for variable-weight products.
9. Define the automatic bank-transfer verification provider and manual reconciliation steps.
10. Define refund approval and execution rules.
11. Define audit and financial record retention. The initial six-month retention answer needs review for payment, accounting and legal records before implementation.
12. Confirm the exact MVP notification channels and notification-template administration requirements.