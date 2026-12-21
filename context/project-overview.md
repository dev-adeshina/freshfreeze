# FRESH FREEZE — Project Overview

## 1. Project Overview

FRESH FREEZE is a frozen food e-commerce and order management application that enables customers in Ibadan, Nigeria, to purchase beef, chicken, turkey and fish online by selecting specific cuts, quantities and packaging options. Customers can discover available products, place orders, pay online or through bank transfer, and receive their purchases through independent dispatch riders. The application provides customer-facing web and mobile experiences, WhatsApp ordering, and an administrative dashboard for managing products, inventory, orders, payments and deliveries. FRESH FREEZE operates an owned-inventory business model, purchasing products from suppliers, storing them in its central cold room and selling directly to customers. Its primary competitive advantage is building customer trust through reliable product availability, accurate weighing, proper handling and fast delivery.

---

## 2. Project Goals

1. **Digitize product sales:** Allow customers to purchase frozen proteins through web, Android, iOS and WhatsApp channels.

2. **Build customer trust:** Give customers visibility into available products, prices, quantities and order progress.

3. **Simplify inventory management:** Enable staff to receive stock, record inventory batches, monitor available quantities and track stock movements.

4. **Prevent overselling:** Maintain accurate stock availability and reservation records so that customers cannot purchase quantities that are unavailable.

5. **Support pre-orders:** Allow customers to pay for currently unavailable products and receive their orders when sufficient stock becomes available.

6. **Improve order fulfilment:** Provide staff with an organized workflow for picking, weighing, packaging and preparing customer orders.

7. **Simplify delivery operations:** Allow administrators to manually assign independent dispatch riders and track delivery progress.

8. **Centralize payments:** Support Paystack, Flutterwave and bank transfers through a payment integration architecture that allows payment gateways to be switched without changing order-processing logic.

9. **Support WhatsApp commerce:** Enable customers to discover products, communicate with staff and place orders through WhatsApp, with orders managed centrally by the application.

10. **Encourage customer retention:** Implement loyalty rewards, referral incentives, promotional packages and repeat purchasing.

11. **Improve business visibility:** Provide administrators with sales, inventory, order, customer, rider and payment reports.

12. **Establish a maintainable foundation:** Build a modular Laravel application that supports future business growth without introducing unnecessary microservice or enterprise-level complexity.

---

## 3. Core User Flow

### 3.1 Customer Purchase Flow

1. Customer opens the FRESH FREEZE website or mobile application, or initiates a conversation through WhatsApp.

2. Customer browses available protein categories:
   - Beef
   - Chicken
   - Turkey
   - Fish

3. Customer searches for a product or filters products by category.

4. Customer opens a product to view its available cuts, packaging options, prices and stock availability.

5. Customer selects:
   - Product.
   - Product cut or variation.
   - Desired quantity or weight.
   - Applicable storage condition.
   - Packaging option, where applicable.

6. Customer adds the product to the shopping cart.

7. Customer reviews the cart and proceeds to checkout.

8. Customer provides their account information and delivery address. Customers can browse before registering, with registration or customer details collected during checkout.

9. Customer selects a delivery option:
   - ASAP.
   - Evening.
   - Tomorrow morning.

10. The system calculates the delivery fee based on the delivery zone.

11. Customer selects a payment method:
    - Paystack.
    - Flutterwave.
    - Bank transfer.

12. Customer completes payment.

13. The system verifies payment and creates or confirms the order.

14. Customer receives an order confirmation.

15. Customer can view the order status through their account or the available notification channels.

### 3.2 Internal Order Fulfilment Flow

1. The administrator or order processing staff receives the confirmed order.

2. The system displays the order in the administrative order management interface.

3. Inventory is checked and the appropriate stock is made available for fulfilment.

4. Packing staff receive the picking instructions.

5. Staff retrieve the ordered products from the warehouse.

6. Staff weigh and portion products to match the exact quantities requested by the customer.

7. Staff package the products.

8. Staff mark the order as packed.

9. An administrator or dispatcher manually assigns an independent dispatch rider.

10. Rider contact information and estimated delivery details are associated with the order.

11. The order is marked as dispatched.

12. Customer receives delivery progress updates and rider contact information.

13. Rider delivers the order to the customer.

14. The order is marked as delivered.

15. The transaction and fulfilment records remain available for reporting and order history.

**Important weighing rule:** Customers pay for the exact quantities they order. Weighing and portioning are internal staff responsibilities. Customers must not receive more or less than the quantity they purchased. No customer-facing additional payment or refund adjustment is required for ordinary weighing operations.

### 3.3 Pre-order Flow

1. Customer browses the product catalogue.

2. Customer identifies a product that is currently unavailable but available for pre-order.

3. Customer selects the required quantity and proceeds to checkout.

4. Customer pays the full order amount immediately.

5. The system records the order as a paid pre-order with an `awaiting_stock` status.

6. The order remains outside the normal fulfilment queue.

7. Inventory staff receive new stock from suppliers and record the received quantities.

8. The administrator reviews outstanding pre-orders.

9. Pre-orders are considered in FIFO (First In, First Out) order.

10. An administrator checks whether sufficient stock is available to fulfil the oldest pre-order completely.

11. When the complete quantity is available, the administrator manually releases the order.

12. The order enters the normal fulfilment workflow.

13. Staff pick, weigh, package and prepare the order for delivery.

14. The administrator manually assigns a dispatch rider.

15. The order is delivered and marked as completed.

**Pre-order rules:**

- Pre-orders are paid immediately.
- Pre-orders are processed in FIFO order.
- Partial fulfilment is not supported.
- An order is not released until its entire requested quantity is available.
- Partially received stock remains in general inventory rather than being reserved for an incomplete pre-order.
- Administrators manually handle supplier delays, exceptional situations and refund decisions.

---

## 4. Features

### 4.1 Customer Management

- Customer registration and authentication.
- Guest browsing.
- Customer profiles.
- Customer contact information.
- Saved delivery addresses.
- Customer order history.
- Order receipts.
- One-tap reorder.
- Customer account management.

### 4.2 Product Catalogue

- Product categories.
- Product listings.
- Product search.
- Category filtering.
- Product details.
- Product images and videos.
- Product variations and cuts.
- Product weight selection.
- Pre-packaged products.
- On-demand measured products.
- Product pricing.
- Product availability indicators.
- Out-of-stock indicators.
- Freshness and storage information where applicable.

Initial product categories:

**Beef**
- Boneless.
- With bone.
- Assorted.
- Shaki.
- Cow leg.

**Chicken**
- Full chicken.
- Laps.
- Wings.
- Breast.
- Gizzard.

**Fish**
- Titus.
- Croaker.
- Catfish.
- Hake.
- Panla.

**Turkey**
- Full turkey.
- Wings.
- Laps.
- Gizzard.

Supported predefined weight options:

- 0.5kg.
- 1kg.
- 2kg.
- 5kg.
- 10kg.

The system must also support customer-requested quantities outside the predefined packaging options.

### 4.3 Inventory Management

- Stock receiving from suppliers.
- Inventory recording.
- Product stock quantities.
- Inventory adjustments.
- Stock availability tracking.
- Stock reservations.
- Inventory batches.
- Batch receiving dates.
- Product expiry tracking.
- Damaged and spoiled stock recording.
- Inventory movement history.
- Low-stock identification.
- Stock valuation.
- Manual stock correction.
- Product availability management.

The initial implementation operates from one central warehouse in Ibadan.

### 4.4 Pricing Management

- Manual product price updates by administrators.
- Price per kilogram.
- Price per packaging option.
- Product variation pricing.
- Daily price updates.
- Historical price records.
- Promotional pricing.
- Configurable package discounts.

Historical orders must retain the prices applicable when the orders were placed.

### 4.5 Shopping Cart and Checkout

- Add products to cart.
- Remove products from cart.
- Update product quantities.
- Calculate order subtotal.
- Calculate delivery fees.
- Calculate discounts.
- Display order totals.
- Select delivery address.
- Select delivery time.
- Add delivery instructions.
- Select payment method.
- Confirm order.

Initial delivery zones include:

- Bodija.
- Mokola.
- Ring Road.
- Challenge.
- Oluyole.
- Akobo.
- Moniya.
- Ojoo.

Delivery fees are initially expected to range between ₦1,000 and ₦2,500, depending on the delivery zone.

### 4.6 Order Management

- Create customer orders.
- Create orders originating from WhatsApp.
- Order confirmation.
- Payment confirmation.
- Order processing.
- Order cancellation.
- Order status management.
- Order history.
- Order search and filtering.
- Order fulfilment tracking.
- Pre-order management.
- Order status audit history.

Order lifecycle:

`Order Placed → Payment Confirmed → Order Accepted → Picking → Weighing → Packing → Rider Assigned → Dispatched → Delivered`

Customers can cancel orders before dispatch.

### 4.7 Pre-order Management

- Allow purchases of unavailable products.
- Collect full payment immediately.
- Record outstanding pre-orders.
- Display pending pre-orders.
- Track expected and received stock.
- List pre-orders by payment/creation order.
- Apply FIFO processing.
- Require full stock availability before fulfilment.
- Require manual administrator approval before releasing pre-orders.
- Allow administrators to handle delayed or unavailable stock manually.

### 4.8 Fulfilment and Packaging

- View orders requiring fulfilment.
- Display product picking instructions.
- Record fulfilment progress.
- Weigh and portion ordered products.
- Record internal measurement information.
- Validate measured quantities against requested quantities.
- Track packaging status.
- Prevent completion of packing until the required quantity is prepared.
- Mark orders as packed.

### 4.9 Delivery Management

- Manage independent dispatch riders.
- Store rider names and contact information.
- Manually assign riders to orders.
- Record rider assignments.
- Track delivery status.
- Record estimated delivery time.
- Make rider contact information available to customers.
- Provide WhatsApp contact links.
- Track completed and outstanding deliveries.
- Generate rider performance reports.

Riders do not require a dedicated application in the initial implementation.

### 4.10 Payment Management

- Paystack integration.
- Flutterwave integration.
- Bank transfer payment.
- Payment initialization.
- Payment verification.
- Payment confirmation.
- Payment transaction references.
- Payment status tracking.
- Payment webhook processing.
- Failed payment handling.
- Payment history.
- Payment reports.
- Payment gateway configuration.

Payment gateways must implement a common payment contract.

Administrators should be able to select the active payment gateway through the administrative interface.

Switching the active gateway must not alter existing transactions or their historical gateway references.

### 4.11 WhatsApp Integration

- WhatsApp contact button.
- Human-assisted ordering.
- Automated customer interactions.
- Product discovery through WhatsApp.
- Product availability enquiries.
- Order placement through WhatsApp.
- Customer order confirmation.
- Order import into the central application.
- WhatsApp conversation management through the admin dashboard.
- Order status notifications.
- Customer support communication.

WhatsApp orders must use the same central order and inventory management processes as orders originating from the website and mobile applications.

### 4.12 Loyalty Programme

- Track qualifying customer orders.
- Count distinct orders.
- Award a reward after 10 qualifying orders.
- Provide 1kg of chicken as the initial loyalty reward.
- Track reward eligibility.
- Record reward redemption.

Loyalty rules should be manageable without changing the core order-processing logic.

### 4.13 Referral Programme

- Generate unique referral codes.
- Generate referral links.
- Associate new customers with referral sources.
- Track referral conversions.
- Prevent self-referrals.
- Validate minimum qualifying purchase amounts.
- Automatically credit referral rewards.

Initial referral rule:

A customer receives ₦1,000 off their next order when someone they refer completes a qualifying purchase of at least ₦20,000.

### 4.14 Bulk Orders and Party Packages

- Bulk product purchases.
- Dedicated quotation requests.
- Configurable party packages.
- Package product selection.
- Package quantity configuration.
- Package pricing.
- Discounts on selected packages.
- Administrative package management.

Example package:

**Owambe Pack**
- 10kg assorted beef.
- 5kg chicken.
- 5kg turkey.

Administrators can configure the contents and selling price.

### 4.15 Administrative Dashboard

The administrative dashboard provides centralized business management.

Features include:

**Sales and Revenue**
- Total sales.
- Daily revenue.
- Sales reports.
- Payment reports.

**Orders**
- Total orders.
- Pending orders.
- Completed orders.
- Cancelled orders.
- Orders awaiting fulfilment.
- Outstanding pre-orders.

**Products and Inventory**
- Best-selling products.
- Low-stock products.
- Stock valuation.
- Inventory movements.
- Damaged and expired stock.

**Customers**
- Customer statistics.
- Customer purchase history.
- Repeat customer activity.
- Referral activity.

**Delivery**
- Rider assignments.
- Delivery status.
- Rider performance.

**Payments**
- Payment transactions.
- Payment verification.
- Payment reports.
- Active payment gateway configuration.

### 4.16 Authentication and Access Control

- Separate customer and administrative authentication flows.
- Staff user management.
- Role-based access control (RBAC).
- Permission management.
- Multiple roles assigned to one staff member.
- Restricted administrative access.
- Login history.
- Administrative activity records.

Potential staff roles include:

- Super Administrator.
- Business Owner.
- Operations Manager.
- Inventory Manager.
- Sales Representative.
- Packing Staff.
- Dispatcher.
- Customer Support.
- Accountant.

One staff member can perform multiple business roles.

External dispatch riders do not need administrative accounts or dedicated rider applications.

### 4.17 Notifications and Real-Time Updates

- Order status updates.
- Payment confirmation notifications.
- Admin dashboard notifications.
- Inventory availability updates where necessary.
- Customer order progress updates.
- Rider assignment notifications.
- Background notification processing.

Laravel Reverb will provide real-time communication where required.

Laravel Queues will handle asynchronous operations.

### 4.18 Reporting and Audit Trail

- Daily sales reports.
- Order reports.
- Product performance reports.
- Inventory reports.
- Payment reports.
- Customer activity reports.
- Rider performance reports.
- Product price history.
- Inventory adjustment history.
- Order status history.
- Administrative activity history.
- Important business transaction records.

---

## 5. In Scope

The initial project includes the following:

### Business Operations

- Owned-inventory business model.
- One central warehouse in Ibadan.
- Supplier stock receiving.
- Product catalogue management.
- Manual product pricing.
- Inventory tracking.
- Product reservations.
- Paid pre-orders.
- FIFO pre-order processing.
- Manual pre-order release.
- Order fulfilment and packaging.
- Manual rider assignment.
- Delivery management.

### Customer Applications

- Customer-facing web application.
- Android application.
- iOS application.
- WhatsApp ordering.

### Administrative Applications

- Laravel administrative dashboard.
- Customer management.
- Staff management.
- Role and permission management.
- Product management.
- Inventory management.
- Order management.
- Payment management.
- Delivery management.
- Loyalty management.
- Referral management.
- Promotional package management.
- Business reporting.

### Technical Implementation

- Laravel modular monolith.
- Domain-driven code organization.
- API-first backend.
- Versioned REST API, beginning with `/api/v1/`.
- MySQL database.
- Laravel Reverb for WebSockets.
- Laravel Queues for background processing.
- Driver-based payment gateway integration.
- Paystack integration.
- Flutterwave integration.
- Bank transfer support.
- Product media storage using local storage and/or Cloudinary.
- Limited offline functionality for mobile applications.
- DigitalOcean VPS deployment.

### Operational Reliability

- Database backups.
- Application monitoring.
- Error tracking.
- Queue monitoring.
- Payment webhook retries.
- API rate limiting.
- Disaster recovery procedures.
- Audit trails for important business activities.

---

## 6. Out of Scope

The following features and architectural approaches are deliberately excluded from the initial implementation.

### Business Expansion

- Multi-city operations.
- Lagos operations.
- Abuja operations.
- Multiple operational branches.
- Franchise management.
- Multi-tenant business management.

FRESH FREEZE will initially operate in Ibadan.

### Marketplace Features

- Independent vendor registration.
- Third-party vendor dashboards.
- Multi-vendor product listings.
- Vendor commissions.
- Vendor payouts.
- Vendor inventory management.

FRESH FREEZE owns and manages its inventory.

### Delivery Features

- Dedicated rider mobile application.
- Automated rider assignment.
- Live GPS rider tracking.
- Automated dispatch optimization.
- Independent rider self-service portal.

Delivery assignments will be managed manually.

### Recurring Commerce

- Weekly subscriptions.
- Monthly subscriptions.
- Automatic recurring orders.
- Automatic recurring customer charges.
- Subscription management.

Subscriptions are deliberately deferred.

### Advanced Inventory Operations

- Multi-warehouse stock allocation.
- Automated cross-city inventory distribution.
- Automated partial pre-order fulfilment.
- Complex enterprise stock allocation algorithms.

The initial system uses a straightforward inventory workflow appropriate for one warehouse.

### Architectural Complexity

- Microservices architecture.
- Independently deployed business services.
- Kubernetes-based infrastructure.
- Distributed business transactions.
- Enterprise-scale infrastructure.
- Premature horizontal scaling.

The application will remain a modular Laravel monolith.

### Other Exclusions

- Automated supplier marketplace.
- Supplier self-service portal.
- AI-powered recommendations.
- Advanced enterprise ERP.
- IoT-based automated cold-room temperature monitoring.

---

## 7. Success Criteria

The FRESH FREEZE application will be considered successful when the following conditions are met.

### 7.1 Customer Experience

- Customers can browse products without registering.
- Customers can search and filter products.
- Customers can select product cuts and quantities.
- Customers can view product prices and availability.
- Customers can place orders through the web and mobile applications.
- Customers can initiate and complete supported WhatsApp ordering workflows.
- Customers can pay using supported payment methods.
- Customers can view their order history.
- Customers can track order progress.
- Customers can access assigned rider contact information.
- Customers can reorder previous purchases.

### 7.2 Inventory Accuracy

- Administrators can receive and record new stock.
- Inventory managers can adjust stock quantities.
- Product availability reflects recorded inventory.
- Stock reservations prevent overselling.
- Inventory movements are traceable.
- Damaged and expired stock can be recorded.
- Stock adjustments are auditable.
- Historical inventory information remains accessible.

### 7.3 Order Fulfilment

- Orders move through the defined fulfilment lifecycle.
- Staff can see products and quantities required for each order.
- Staff can record fulfilment progress.
- Staff prepare exactly the quantities customers ordered.
- The system does not allow an item to be marked as packed when its measured quantity does not match the requested quantity.
- Orders cannot be marked as delivered before dispatch.
- Customer cancellations are restricted to orders that have not been dispatched.

### 7.4 Pre-order Management

- Customers can pay immediately for unavailable products.
- Pre-orders are clearly separated from ordinary available-stock orders.
- Pre-orders are displayed in FIFO order.
- Administrators can review outstanding pre-orders.
- Pre-orders cannot enter normal fulfilment until an administrator releases them.
- Complete requested quantities must be available before an order is released.
- Partial stock receipts do not automatically trigger partial fulfilment.

### 7.5 Payment Reliability

- Customers can initiate payments through the configured gateway.
- Successful transactions are correctly associated with their orders.
- Payment webhooks are processed securely.
- Duplicate webhook delivery cannot cause duplicate order fulfilment.
- Failed payments do not incorrectly mark orders as paid.
- Bank transfers can be verified manually or automatically through an available verification integration.
- Existing payment records remain associated with the gateway through which they were processed.
- Administrators can switch the active payment gateway for new transactions.

### 7.6 Administrative Operations

- Administrators can manage products and prices.
- Inventory managers can manage stock.
- Staff can access functions according to their assigned roles and permissions.
- One staff account can hold multiple roles.
- Administrators can manually assign dispatch riders.
- Administrators can monitor outstanding orders.
- Administrators can review daily sales and payment reports.
- Important administrative operations are recorded in the audit trail.

### 7.7 Loyalty and Referrals

- The system correctly counts qualifying distinct customer orders.
- Eligible customers receive their 1kg chicken loyalty reward after 10 qualifying orders.
- Referral codes and links are generated successfully.
- Referral conversions are tracked.
- Self-referrals are prevented.
- A qualifying referral purchase of at least ₦20,000 triggers the ₦1,000 referral reward.

### 7.8 Technical Reliability

- The customer web application communicates successfully with the Laravel backend.
- Android and iOS applications communicate through the versioned API.
- WhatsApp orders are integrated into the central order management system.
- Real-time order updates work through Laravel Reverb where implemented.
- Background jobs are processed through Laravel Queues.
- Database backups execute successfully.
- Application errors can be monitored.
- Queue failures can be identified.
- Payment webhook failures can be retried safely.
- API endpoints have appropriate rate limits.

### 7.9 Initial Business Capacity

The initial business target is approximately:

- 100 daily customers.
- 100 daily orders.

The system should be tested against this expected operating volume before production launch.

### 7.10 Operational Success

The application must enable FRESH FREEZE to manage its core business activities without depending on disconnected spreadsheets or manually maintained order records.

At minimum, the business should be able to:

1. Receive products from suppliers.
2. Record available inventory.
3. Publish products for sale.
4. Accept and process customer orders.
5. Receive and verify payments.
6. Manage pre-orders.
7. Pick, weigh and package products.
8. Assign dispatch riders.
9. Track deliveries.
10. Review sales and operational reports.

**The ultimate definition of success is that FRESH FREEZE can run its daily sales, inventory, payment and delivery operations through one centralized application while customers enjoy a reliable and transparent purchasing experience.**

---

## 8. Technical Architecture Summary

The application will use a modular monolithic architecture built with Laravel.

Business functionality will be separated into internal domains rather than independently deployed services.

Proposed high-level domain organization:

```text
app/
    Domains/
        Identity/
        Customer/
        Catalog/
        Inventory/
        Pricing/
        Cart/
        Order/
        Fulfillment/
        Delivery/
        Payment/
        Promotion/
        Loyalty/
        Referral/
        Communication/
        Reporting/
```

### Technology Stack

| Component | Technology |
|---|---|
| Backend | Laravel |
| Architecture | Modular Monolith |
| Code Organization | Domain-Driven Design |
| Database | MySQL |
| Customer Web | React + Laravel |
| Customer Mobile | NativePHP |
| Admin Dashboard | Laravel |
| API | Versioned REST API |
| Real-Time Communication | Laravel Reverb |
| Background Processing | Laravel Queues |
| Payment Integration | Driver-based architecture |
| Payment Providers | Paystack, Flutterwave |
| Media Storage | Local Storage / Cloudinary |
| Hosting | DigitalOcean VPS |

### Payment Integration Principle

Only the payment gateway integration will use interchangeable drivers initially.

Each gateway will implement a common payment contract.

This allows payment providers to be changed without modifying the core order-processing functionality.

Other integrations will use their respective initial implementations without introducing unnecessary abstraction.

### Architecture Philosophy

- Prefer straightforward implementations over unnecessary complexity.
- Keep business logic inside its appropriate domain.
- Avoid tightly coupled business modules.
- Use APIs as the communication boundary for mobile applications and external integrations.
- Introduce abstractions where they solve an actual business or technical problem.
- Keep infrastructure and operational requirements appropriate for a startup.
- Design for maintainability and sensible future expansion.

---

## 9. Outstanding Decisions Before Implementation

The following details still require final decisions and should not be silently assumed during development.

1. **Authentication:** Choose between phone number with WhatsApp OTP and phone number with password.

2. **Administrator security:** Decide whether administrators must use two-factor authentication.

3. **Notification channels:** Confirm the required combination of push notifications, WhatsApp, email and in-app notifications.

4. **Notification templates:** Decide whether administrators need to manage notification templates.

5. **Refund management:** Define full and partial refund workflows, approval requirements and payment gateway refund handling.

6. **Offline functionality:** Specify exactly which mobile application features must remain available without an internet connection.

7. **Product condition:** Define how product freshness, storage condition, slaughter date, freezing date and expiry information should be represented.

8. **Trust evidence:** Confirm whether customers should receive weighing photographs or other product/batch evidence.

9. **Frontend structure:** Finalize whether the React customer web application will be a separate SPA or integrated into the Laravel application.

10. **Launch sequence:** Confirm which platforms must be released together and which can follow in subsequent releases.

11. **Data retention:** The initial requirement is six months. Confirm whether financial, payment and audit records require longer retention.

12. **Delivery SLA:** Confirm the final delivery time commitments and delivery fee for each Ibadan delivery zone.

These decisions should be finalized before implementing the affected functionality.

---

## 10. Project Guiding Principle

FRESH FREEZE is a startup application, not an enterprise resource planning platform.

The implementation should prioritize solving real operational problems: selling products, managing stock, processing orders, receiving payments and delivering frozen proteins reliably.

The application should be simple enough for one developer to build and maintain, while its internal domain boundaries allow individual business areas to evolve as FRESH FREEZE grows.

**Build what the business needs today. Structure it sensibly for tomorrow.**