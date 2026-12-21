# FRESH FREEZE — Spec-Driven Development

## 1. Development Approach

Build FRESH FREEZE as a modular Laravel monolith using incremental, specification-driven development.

Complete the units in the order listed below.

Every unit must:
- Produce a visible, independently verifiable result.
- Remain within one primary system boundary.
- Introduce only the dependencies required for that unit.
- Include the necessary automated tests.
- Respect the project's architecture and code standards.
- Update relevant documentation when implementation changes an established decision.

Do not begin a dependent unit until its prerequisites are complete and verified.

The application must remain functional throughout development.

---

# Phase 1: Application Foundation

### Unit 01 — Laravel Application Foundation

**What it builds:**
- Initialize the Laravel application.
- Establish the initial project directory structure.
- Configure environment variables.
- Configure MySQL connectivity.
- Establish the modular domain directory structure.
- Configure application logging.
- Create a basic application health endpoint.
- Establish the initial development environment.

**Dependencies:** None.

**Visible result:** The Laravel application starts successfully, connects to MySQL and responds to its health endpoint.

### Unit 02 — API Foundation and Versioning

**What it builds:**
- Establish the REST API structure.
- Configure the `/api/v1/` route namespace.
- Establish API response conventions.
- Establish consistent validation error responses.
- Configure API exception handling.
- Establish API request and response testing conventions.

**Dependencies:** Unit 01.

**Visible result:** A working versioned API with a test endpoint and consistent JSON responses.

### Unit 03 — Administrative Application Shell

**What it builds:**
- Establish the Laravel administrative interface.
- Create the internal application layout.
- Create the administrative navigation.
- Create the dashboard page shell.
- Establish the administrative page structure.
- Apply the approved FRESH FREEZE design tokens.

**Dependencies:** Unit 01.

**Visible result:** A navigable administrative interface with a consistent visual identity.

### Unit 04 — Staff Authentication

**What it builds:**
- Staff login.
- Staff logout.
- Session management.
- Password hashing.
- Authentication middleware.
- Protected administrative routes.
- Account status checks.

**Dependencies:** Units 01 and 03.

**Visible result:** Staff can authenticate and access protected administrative pages.

### Unit 05 — Staff Roles and Permissions

**What it builds:**
- Role management.
- Permission management.
- Multiple roles per staff account.
- Permission-based authorization.
- Administrative staff management.
- Authorization policies and middleware.

Initial roles:
- Super Administrator.
- Business Owner.
- Operations Manager.
- Inventory Manager.
- Sales Representative.
- Packing Staff.
- Dispatcher.
- Customer Support.
- Accountant.

**Dependencies:** Unit 04.

**Visible result:** Administrators can create staff accounts, assign multiple roles and restrict access according to permissions.

---

# Phase 2: Product and Business Configuration

### Unit 06 — Product Categories and Catalogue Management

**What it builds:**
- Product category management.
- Product creation and editing.
- Product descriptions.
- Product publication status.
- Product identification and SKU.
- Initial protein categories.
- Product cut and variation management.

Initial categories:
- Beef.
- Chicken.
- Turkey.
- Fish.

**Dependencies:** Units 01 and 05.

**Visible result:** Authorized staff can create, edit, publish and organize products from the administrative interface.

### Unit 07 — Product Media Management

**What it builds:**
- Product image uploads.
- Product video uploads where supported.
- Media association with products.
- Media deletion and replacement.
- File validation.
- Laravel filesystem integration.

Use the selected storage disk through Laravel's filesystem abstraction.

**Dependencies:** Unit 06.

**Visible result:** Staff can upload and manage product photographs and videos, which appear on product records.

### Unit 08 — Pricing Management

**What it builds:**
- Product pricing.
- Variation-specific pricing.
- Price per kilogram.
- Pre-packaged product pricing.
- Manual price updates.
- Price-change history.
- Effective pricing records.

**Dependencies:** Unit 06.

**Visible result:** Administrators can update product prices and inspect historical price changes.

### Unit 09 — Business and Delivery Configuration

**What it builds:**
- Business configuration.
- Delivery zone management.
- Delivery fee configuration.
- Delivery time-slot configuration.
- Supported delivery areas.
- Configurable business contact information.

Initial delivery zones:
- Bodija.
- Mokola.
- Ring Road.
- Challenge.
- Oluyole.
- Akobo.
- Moniya.
- Ojoo.

**Dependencies:** Units 01 and 05.

**Visible result:** Administrators can configure delivery areas, delivery charges and available delivery options.

---

# Phase 3: Inventory Management

### Unit 10 — Inventory Receiving and Stock Batches

**What it builds:**
- Supplier records where required for stock receiving.
- Stock receiving interface.
- Inventory batch creation.
- Received quantities.
- Batch receiving dates.
- Initial warehouse identification.
- Staff attribution for stock receipts.

**Dependencies:** Units 06 and 05.

**Visible result:** Inventory staff can receive products and record incoming stock against product batches.

### Unit 11 — Inventory Balances and Stock Movements

**What it builds:**
- Available stock calculations.
- On-hand stock tracking.
- Inventory movement records.
- Stock adjustments.
- Damaged stock recording.
- Spoiled and expired stock recording.
- Manual stock correction.
- Low-stock identification.

**Dependencies:** Unit 10.

**Visible result:** Staff can inspect current stock balances and view the complete movement history of a product.

### Unit 12 — Inventory Reservations and Availability

**What it builds:**
- Inventory reservation records.
- Reservation expiration.
- Available-to-sell calculations.
- Reservation release.
- Transaction-safe stock allocation.
- Protection against overselling.
- Concurrent reservation handling.

**Dependencies:** Units 10 and 11.

**Visible result:** The system can reserve available inventory and prevent two customers from purchasing the same stock.

---

# Phase 4: Customer Identity and Shopping

### Unit 13 — Customer Authentication and Accounts

**What it builds:**
- Customer registration.
- Customer login.
- Customer logout.
- Customer profile management.
- Customer account status.
- API authentication for customer applications.
- Customer authentication and authorization policies.

Implement the authentication method selected for the project.

**Dependencies:** Unit 02.

**Visible result:** Customers can create accounts, authenticate and manage their profiles through the API.

### Unit 14 — Customer Address Management

**What it builds:**
- Customer delivery addresses.
- Address creation and editing.
- Address deletion.
- Default delivery address.
- Address ownership validation.
- Delivery location information.

**Dependencies:** Unit 13 and Unit 09.

**Visible result:** Customers can manage multiple delivery addresses and select a default address.

### Unit 15 — Public Product Catalogue API

**What it builds:**
- Product listing endpoints.
- Product detail endpoints.
- Category listing endpoints.
- Product search.
- Category filtering.
- Product variation information.
- Product pricing information.
- Product availability presentation.

**Dependencies:** Units 06, 08 and 12.

**Visible result:** Customer applications can retrieve and browse the published product catalogue.

### Unit 16 — Customer Web Application Foundation

**What it builds:**
- React customer application foundation.
- Customer-facing layout.
- Navigation.
- Responsive page structure.
- API communication layer.
- Shared UI components.
- Customer-facing design tokens.

Follow the approved mobile and web UI context.

**Dependencies:** Unit 02.

**Visible result:** A functioning React customer application connected to the Laravel backend.

### Unit 17 — Customer Landing Page

**What it builds:**
- Landing page.
- Hero section.
- Hero animations and interactive elements.
- Product promotional sections.
- How It Works section.
- Featured products.
- Customer testimonials.
- Calls to action.
- Footer.

**Dependencies:** Units 15 and 16.

**Visible result:** Customers can visit a complete FRESH FREEZE landing page and navigate to the shopping experience.

### Unit 18 — Product Discovery and Shopping Interface

**What it builds:**
- Product category pages.
- Product listing pages.
- Search interface.
- Category filtering.
- Product detail pages.
- Product photographs and videos.
- Product variation selection.
- Weight selection.
- Fresh/frozen information where applicable.
- Stock availability indicators.

**Dependencies:** Units 15 and 16.

**Visible result:** Customers can browse products, inspect product details and select their desired cuts and quantities.

### Unit 19 — Shopping Cart

**What it builds:**
- Add to cart.
- Remove from cart.
- Update cart quantities.
- Cart persistence.
- Product variation handling.
- Cart validation.
- Cart subtotal calculation.
- Server-side cart ownership.

**Dependencies:** Units 13, 15 and 18.

**Visible result:** Customers can add multiple products to their cart, update quantities and review their selections.

---

# Phase 5: Checkout and Payments

### Unit 20 — Checkout and Order Preparation

**What it builds:**
- Checkout interface.
- Delivery address selection.
- Delivery zone validation.
- Delivery time selection.
- Delivery fee calculation.
- Delivery instructions.
- Order summary.
- Discount calculation integration.
- Server-side order total validation.

**Dependencies:** Units 09, 14 and 19.

**Visible result:** Customers can review their cart, select delivery details and see the final amount payable.

### Unit 21 — Order Management Foundation

**What it builds:**
- Order creation.
- Order records.
- Order items.
- Order numbering.
- Order channel identification.
- Historical product and price snapshots.
- Order status management.
- Order status history.
- Customer order ownership.

Establish the initial order lifecycle:

`Order Placed → Payment Confirmed → Order Accepted → Picking → Weighing → Packing → Rider Assigned → Dispatched → Delivered`

**Dependencies:** Units 12 and 20.

**Visible result:** The backend can create and persist customer orders with their original product quantities and prices.

### Unit 22 — Payment Integration Architecture

**What it builds:**
- Common payment contract.
- Payment driver structure.
- Payment gateway configuration.
- Payment transaction records.
- Payment initialization.
- Payment verification interface.
- Payment status management.
- Gateway transaction references.

Implement the abstraction only when the first gateway is integrated.

**Dependencies:** Unit 21.

**Visible result:** The application can initialize a payment through a common payment interface without coupling order processing to a specific gateway.

### Unit 23 — Paystack Integration

**What it builds:**
- Paystack payment driver.
- Payment initialization.
- Server-side transaction verification.
- Webhook endpoint.
- Webhook signature validation.
- Idempotent webhook processing.
- Failed payment handling.

**Dependencies:** Unit 22.

**Visible result:** Customers can pay through Paystack, and verified payment results are reflected correctly in their orders.

### Unit 24 — Flutterwave Integration

**What it builds:**
- Flutterwave payment driver.
- Payment initialization.
- Server-side transaction verification.
- Webhook handling.
- Idempotent payment processing.
- Provider-specific error handling.

**Dependencies:** Unit 22.

**Visible result:** Customers can pay through Flutterwave using the same payment workflow as Paystack.

### Unit 25 — Bank Transfer Payments

**What it builds:**
- Bank transfer payment option.
- Transfer instructions.
- Transfer reference recording.
- Pending transfer records.
- Administrative transfer verification.
- Payment confirmation.
- Transfer verification history.

Implement automatic transfer verification only if the selected provider and integration requirements have been finalized.

**Dependencies:** Unit 22.

**Visible result:** Customers can select bank transfer, and authorized staff can verify transfers and confirm payments.

### Unit 26 — Payment Gateway Administration

**What it builds:**
- Active payment gateway selection.
- Gateway configuration interface.
- Secure credential management.
- Gateway status visibility.
- Historical gateway identification.
- Protection against changing existing transactions when switching gateways.

**Dependencies:** Units 23 and 24.

**Visible result:** Authorized administrators can select which payment gateway handles new transactions.

---

# Phase 6: Order Fulfilment and Delivery

### Unit 27 — Administrative Order Management

**What it builds:**
- Order listing.
- Order details.
- Order search.
- Order filtering.
- Payment status visibility.
- Order acceptance.
- Order cancellation.
- Order processing actions.
- Order status history interface.

**Dependencies:** Units 21, 23 and 25.

**Visible result:** Staff can view, search and manage incoming customer orders through the administrative dashboard.

### Unit 28 — Picking and Weighing Workflow

**What it builds:**
- Picking instructions.
- Picking progress.
- Product quantity verification.
- Internal weighing records.
- Requested quantity validation.
- Staff measurement records.
- Fulfilment progress.

Enforce the exact-quantity invariant.

Staff must prepare the quantity ordered by the customer. They must not change the customer's purchased quantity or introduce additional customer charges.

**Dependencies:** Units 21 and 27.

**Visible result:** Packing staff can view order requirements, record measurements and verify that the requested quantities have been prepared.

### Unit 29 — Packaging and Fulfilment Completion

**What it builds:**
- Packaging workflow.
- Packing progress.
- Packing completion validation.
- Fulfilment status updates.
- Optional weighing photographs.
- Optional packaging photographs.
- Order readiness confirmation.

**Dependencies:** Unit 28.

**Visible result:** Staff can complete packaging and mark an order ready for dispatch only after the fulfilment requirements are satisfied.

### Unit 30 — Dispatch Rider Management

**What it builds:**
- Rider records.
- Rider names and phone numbers.
- Rider availability/status.
- Manual rider assignment.
- Rider assignment history.
- Assignment validation.

Riders remain external delivery resources and do not receive application accounts.

**Dependencies:** Units 05 and 09.

**Visible result:** Administrators can register independent dispatch riders and assign them to orders.

### Unit 31 — Delivery Management

**What it builds:**
- Delivery records.
- Rider assignment association.
- Dispatch confirmation.
- Delivery status updates.
- Estimated delivery time.
- Delivered confirmation.
- Delivery history.
- Rider contact information.

**Dependencies:** Units 29 and 30.

**Visible result:** Staff can dispatch packed orders, update delivery progress and mark completed deliveries.

### Unit 32 — Customer Order History and Tracking

**What it builds:**
- Customer order history.
- Order details.
- Order status timeline.
- Delivery progress.
- Assigned rider information.
- Rider phone contact.
- WhatsApp contact link.
- Order cancellation before dispatch.

**Dependencies:** Units 13, 21, 30 and 31.

**Visible result:** Customers can inspect previous purchases and follow the progress of their current orders.

---

# Phase 7: Pre-order Management

### Unit 33 — Pre-order Purchasing

**What it builds:**
- Product pre-order availability.
- Unavailable-product purchase handling.
- Pre-order identification.
- Full payment requirement.
- Paid pre-order records.
- Awaiting-stock status.
- Separation from ordinary fulfilment orders.

**Dependencies:** Units 15, 20, 21 and 23.

**Visible result:** Customers can pay for eligible unavailable products and receive a recorded pre-order.

### Unit 34 — Pre-order Administration and FIFO Release

**What it builds:**
- Outstanding pre-order listing.
- FIFO ordering.
- Pre-order stock availability checks.
- Full-quantity availability validation.
- Manual administrator release.
- Release history.
- Pre-order exception visibility.

Do not automatically release pre-orders when stock is received.

Do not partially fulfil pre-orders.

**Dependencies:** Units 10, 12 and 33.

**Visible result:** Administrators can inspect outstanding pre-orders and manually release the oldest eligible order when its complete quantity is available.

---

# Phase 8: Promotions and Customer Retention

### Unit 35 — Promotional Packages and Bulk Orders

**What it builds:**
- Package creation.
- Package product selection.
- Package quantities.
- Package pricing.
- Configurable package discounts.
- Package publication.
- Bulk purchase support.

Initial example:

Owambe Pack:
- 10kg assorted beef.
- 5kg chicken.
- 5kg turkey.

**Dependencies:** Units 06, 08, 19 and 20.

**Visible result:** Administrators can create promotional packages, and customers can purchase them.

### Unit 36 — Customer Reordering

**What it builds:**
- Previous order retrieval.
- One-tap reorder.
- Previous product and variation restoration.
- Current price validation.
- Current stock validation.
- Cart population from previous purchases.

**Dependencies:** Units 19 and 32.

**Visible result:** Customers can quickly add the products from a previous order to their current cart.

### Unit 37 — Loyalty Programme

**What it builds:**
- Qualifying order tracking.
- Distinct completed order counting.
- Reward eligibility.
- Reward issuance.
- Reward history.
- Reward redemption.
- Initial 10-order qualification rule.
- 1kg chicken reward.

**Dependencies:** Units 21 and 32.

**Visible result:** Customers can earn and redeem their loyalty rewards after completing qualifying purchases.

### Unit 38 — Referral Programme

**What it builds:**
- Referral code generation.
- Referral links.
- Referral attribution.
- Referral conversion tracking.
- Self-referral prevention.
- Minimum purchase validation.
- ₦1,000 reward issuance.
- Referral reward history.

Initial qualification rule: The referred customer must complete a purchase of at least ₦20,000.

**Dependencies:** Units 13, 21 and 23.

**Visible result:** Customers can refer others and receive their ₦1,000 reward when the referral conditions are satisfied.

---

# Phase 9: Communication and Integrations

### Unit 39 — Background Processing Foundation

**What it builds:**
- Laravel queue configuration.
- Queue job structure.
- Failed job handling.
- Retry configuration.
- Job monitoring.
- Idempotent job processing conventions.

Introduce the selected queue backend at this stage.

**Dependencies:** Unit 01.

**Visible result:** Background jobs can be dispatched, processed, retried and monitored.

### Unit 40 — Notification System

**What it builds:**
- Notification infrastructure.
- Customer notifications.
- Staff notifications.
- Order confirmation notifications.
- Payment confirmation notifications.
- Rider assignment notifications.
- Order status notifications.
- Notification history.

Implement the notification channels selected for the MVP.

**Dependencies:** Units 21, 31 and 39.

**Visible result:** Relevant business events trigger notifications to the appropriate customers or staff.

### Unit 41 — Real-Time Communication

**What it builds:**
- Laravel Reverb configuration.
- WebSocket authentication.
- Order status broadcasting.
- Administrative order notifications.
- Rider assignment broadcasting.
- Customer order progress updates.

**Dependencies:** Units 32 and 39.

**Visible result:** Customers and authorized staff can receive live updates without manually refreshing the application.

### Unit 42 — WhatsApp Business Integration

**What it builds:**
- WhatsApp provider integration.
- Incoming message handling.
- Outgoing message handling.
- Webhook verification.
- Customer phone association.
- Conversation records.
- Message history.
- WhatsApp contact entry point.

Use the selected WhatsApp Business/API provider.

**Dependencies:** Units 13, 15 and 39.

**Visible result:** Customers can communicate with FRESH FREEZE through WhatsApp, and conversations are connected to the central application.

### Unit 43 — WhatsApp Ordering

**What it builds:**
- Product enquiries through WhatsApp.
- Product availability enquiries.
- Customer-assisted product selection.
- Quantity collection.
- Delivery information collection.
- Order creation through WhatsApp.
- Order association with customer records.
- Central order management integration.

WhatsApp orders must use the same pricing, inventory, payment and order validation rules as other sales channels.

**Dependencies:** Units 19, 20, 21 and 42.

**Visible result:** Customers can place orders through WhatsApp, and staff can manage those orders from the administrative dashboard.

---

# Phase 10: Business Intelligence and Reporting

### Unit 44 — Sales and Order Reporting

**What it builds:**
- Daily sales report.
- Revenue summary.
- Order volume.
- Completed orders.
- Pending orders.
- Cancelled orders.
- Sales by product.
- Sales by date range.

**Dependencies:** Units 21 and 23.

**Visible result:** Administrators can inspect sales and order performance through the dashboard.

### Unit 45 — Inventory Reporting

**What it builds:**
- Current stock report.
- Low-stock report.
- Inventory movement report.
- Stock adjustment report.
- Damaged and expired stock report.
- Inventory valuation.

**Dependencies:** Units 10 and 11.

**Visible result:** Inventory managers can inspect stock levels, stock movements and inventory valuation.

### Unit 46 — Payment and Delivery Reporting

**What it builds:**
- Payment transaction reports.
- Successful and failed payments.
- Bank transfer reports.
- Refund reports where implemented.
- Outstanding deliveries.
- Completed deliveries.
- Rider performance reports.

**Dependencies:** Units 23, 25 and 31.

**Visible result:** Administrators can inspect payment and delivery performance.

### Unit 47 — Customer and Retention Reporting

**What it builds:**
- Customer statistics.
- Repeat customer activity.
- Customer purchase history summaries.
- Loyalty performance.
- Referral conversions.
- Referral reward reporting.

**Dependencies:** Units 32, 37 and 38.

**Visible result:** Administrators can inspect customer activity and retention performance.

---

# Phase 11: Mobile Applications

### Unit 48 — NativePHP Mobile Foundation

**What it builds:**
- NativePHP project setup.
- Android application configuration.
- iOS application configuration.
- Mobile navigation structure.
- API communication layer.
- Authentication integration.
- Mobile environment configuration.

**Dependencies:** Units 02 and 13.

**Visible result:** The NativePHP application launches on supported development platforms and communicates with the Laravel API.

### Unit 49 — Mobile Shopping Experience

**What it builds:**
- Mobile home screen.
- Product categories.
- Product listings.
- Product detail screens.
- Product search.
- Product variation selection.
- Weight selection.
- Mobile shopping cart.

Follow the approved FRESH FREEZE mobile UI references.

**Dependencies:** Units 15, 18, 19 and 48.

**Visible result:** Customers can browse products and manage their shopping carts through the mobile application.

### Unit 50 — Mobile Checkout and Payments

**What it builds:**
- Mobile checkout.
- Address selection.
- Delivery selection.
- Order summary.
- Paystack integration.
- Flutterwave integration.
- Bank transfer instructions.
- Payment result handling.

**Dependencies:** Units 20, 23, 24, 25 and 48.

**Visible result:** Customers can complete purchases through the mobile application.

### Unit 51 — Mobile Orders and Tracking

**What it builds:**
- Mobile order history.
- Order details.
- Order tracking.
- Order status timeline.
- Rider contact.
- WhatsApp contact.
- Mobile notifications.

**Dependencies:** Units 32, 40, 41 and 48.

**Visible result:** Customers can manage and track their orders through the mobile application.

---

# Phase 12: Production Readiness

### Unit 52 — Application Security and Reliability

**What it builds:**
- API rate limiting.
- Authentication security review.
- Authorization review.
- Webhook security review.
- Input validation review.
- Sensitive configuration protection.
- Upload security.
- Database transaction review.
- Critical business workflow testing.

**Dependencies:** All implemented business units.

**Visible result:** The application passes its security and critical workflow verification tests.

### Unit 53 — Automated Backups and Recovery

**What it builds:**
- Automated database backups.
- Backup retention configuration.
- Backup verification.
- Recovery procedures.
- Media backup strategy.
- Disaster recovery documentation.

**Dependencies:** Unit 01 and the selected production storage configuration.

**Visible result:** Database and required application data can be backed up and restored successfully.

### Unit 54 — Production Deployment and Monitoring

**What it builds:**
- DigitalOcean VPS configuration.
- Production environment configuration.
- Web server configuration.
- HTTPS.
- Application deployment.
- Queue worker deployment.
- Reverb deployment.
- Scheduled task configuration.
- Error tracking.
- Application monitoring.
- Queue monitoring.

**Dependencies:** Units 39, 41, 52 and 53.

**Visible result:** FRESH FREEZE is deployed to a production environment with operational monitoring.

### Unit 55 — Production Acceptance Testing

**What it builds:**
- End-to-end customer purchase testing.
- Payment verification testing.
- Inventory reservation testing.
- Pre-order workflow testing.
- Fulfilment workflow testing.
- Delivery workflow testing.
- WhatsApp ordering testing.
- Administrative permission testing.
- Mobile application acceptance testing.
- Performance testing against the initial target of approximately 100 daily customers and 100 daily orders.

**Dependencies:** All launch-critical units and Unit 54.

**Visible result:** The complete business workflow passes production acceptance testing and is ready for launch.

---

# 2. Recommended Implementation Order

Follow the phases in sequence:

| Phase | Focus | Units |
|---|---|---|
| 1 | Application Foundation | 01–05 |
| 2 | Product and Business Configuration | 06–09 |
| 3 | Inventory Management | 10–12 |
| 4 | Customer Identity and Shopping | 13–19 |
| 5 | Checkout and Payments | 20–26 |
| 6 | Fulfilment and Delivery | 27–32 |
| 7 | Pre-order Management | 33–34 |
| 8 | Promotions and Customer Retention | 35–38 |
| 9 | Communication and Integrations | 39–43 |
| 10 | Reporting | 44–47 |
| 11 | Mobile Applications | 48–51 |
| 12 | Production Readiness | 52–55 |

# 3. Important Execution Rules

1. Complete one unit before starting another, except where independent units have explicitly been identified as parallelizable.

2. Do not create database tables for future features before their implementation unit requires them.

3. Do not install Laravel Reverb, configure queues, or introduce additional infrastructure until the corresponding units require them.

4. Do not implement payment gateway abstraction before the first payment integration is needed.

5. Do not introduce Redis simply because the project might eventually need it.

6. Do not build a dedicated rider application.

7. Do not introduce AI functionality into the initial application.

8. Do not bypass domain boundaries to implement features faster.

9. Do not place business rules inside controllers, UI components or external integration handlers.

10. Implement automated tests alongside each unit, not after the entire application has been built.

11. Update `project-overview.md`, `architecture.md`, `code-standards.md`, `ui-context.md` and other affected documentation whenever an implementation decision changes their established requirements.

12. Update `progress-tracker.md` immediately after completing and verifying each unit.

13. Do not mark a unit complete simply because its interface exists. Its underlying functionality and acceptance criteria must also work.

14. Do not silently resolve outstanding architectural or business decisions. Record unresolved decisions and request clarification when they affect the current unit.

15. Preserve all established business invariants, especially exact customer quantities, inventory accuracy, payment verification, pre-order FIFO and customer data ownership.

# 4. Definition of a Completed Unit

A unit is complete only when:

- Its specified functionality has been implemented.
- Its system boundary has been respected.
- Required database changes and migrations work.
- Relevant authorization rules are enforced.
- Validation and error handling are implemented.
- Automated tests pass.
- The visible result can be demonstrated.
- Relevant documentation is updated.
- No unrelated functionality has been introduced.
- The progress tracker has been updated.

**Final development principle: Build one working business capability at a time. Do not build the entire application in anticipation of future features.**