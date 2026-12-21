# FRESH FREEZE — Unit Index

This directory contains one Markdown specification per build unit. Execute units in the listed order unless a dependency is explicitly changed and documented.

| Unit | Name | System boundary | Dependencies | Visible result |
|---:|---|---|---|---|
| 001 | [Overall UI Prototype](units/001-overall-ui-prototype.md) | UI/UX prototype boundary | Project brief / design references | One navigable, high-fidelity FRESH FREEZE prototype showing the agreed customer, admin and mobile experiences using mock data. |
| 002 | [UI Component System](units/002-ui-component-system.md) | Customer/admin web UI component boundary | 001 | A reusable web component set with documented variants and states, used by the customer and admin web interfaces. |
| 003 | [Customer Web Application Foundation](units/003-customer-web-application-foundation.md) | Customer web application boundary | 001, 002 | A runnable React customer web application with route structure, public/customer layouts and placeholder pages wired to the UI system. |
| 004 | [Administrative Dashboard Foundation](units/004-administrative-dashboard-foundation.md) | Admin web interface boundary | 001, 002 | A runnable admin interface shell with navigation, page layout and placeholder management pages. |
| 005 | [NativePHP Mobile Application Foundation](units/005-nativephp-mobile-application-foundation.md) | Customer mobile client boundary | 001 | A runnable NativePHP mobile shell for Android and iOS with the agreed navigation and placeholder customer screens. |
| 006 | [Laravel Application Foundation](units/006-laravel-application-foundation.md) | Laravel backend foundation boundary | Project brief / design references | A bootable Laravel application with a tested MySQL connection, versioned API skeleton and domain-oriented folder structure. |
| 007 | [Identity and Access Management](units/007-identity-and-access-management.md) | Identity and access boundary | 006 | Working customer/staff authentication and permission enforcement for the selected authentication methods. |
| 008 | [Customer Management](units/008-customer-management.md) | Customer domain boundary | 006, 007 | Customers can create/manage their profile and saved delivery addresses through authorized APIs and the customer interface. |
| 009 | [Product Catalogue Management](units/009-product-catalogue-management.md) | Catalog domain boundary | 006, 007 | Administrators can maintain products, categories, cuts/variations and customer-facing product details. |
| 010 | [Product Pricing Management](units/010-product-pricing-management.md) | Pricing domain boundary | 009 | Administrators can set selling prices for products/variations and inspect price history. |
| 011 | [Inventory Receiving and Stock Management](units/011-inventory-receiving-and-stock-management.md) | Inventory domain boundary | 006, 007, 009 | Staff can record received stock and maintain traceable on-hand inventory batches and adjustments for the single Ibadan warehouse. |
| 012 | [Inventory Reservation and Availability](units/012-inventory-reservation-and-availability.md) | Inventory availability/reservation boundary | 011 | The application can calculate sellable stock and reserve it safely for ordinary orders without overselling. |
| 013 | [Pre-order Inventory Management](units/013-pre-order-inventory-management.md) | Pre-order queue and inventory eligibility boundary | 011, 012 | Administrators can view paid pre-orders in FIFO order and determine whether the oldest order can be released in full. |
| 014 | [Customer Catalogue Experience](units/014-customer-catalogue-experience.md) | Customer web catalogue UI boundary | 003, 009, 010 | The customer web catalogue is connected to live product and price APIs and supports discovery through product detail. |
| 015 | [Shopping Cart](units/015-shopping-cart.md) | Cart domain and customer cart UI boundary | 010, 012, 014 | Customers can add, update and remove products from a persistent cart with server-recalculated totals. |
| 016 | [Delivery Zone and Fee Management](units/016-delivery-zone-and-fee-management.md) | Delivery configuration boundary | 006, 007 | Administrators can configure Ibadan delivery zones, fees and available delivery windows, and checkout can calculate the applicable fee. |
| 017 | [Checkout and Order Creation](units/017-checkout-and-order-creation.md) | Checkout and order creation boundary | 008, 010, 012, 015, 016 | A customer can submit a validated checkout and receive a persisted pending-payment order with immutable item/price/fee snapshots. |
| 018 | [Payment Architecture and Bank Transfer](units/018-payment-architecture-and-bank-transfer.md) | Payment domain boundary | 006, 007, 017 | A payment record/state model and common gateway contract exist, with a working bank-transfer payment and manual verification workflow. |
| 019 | [Paystack Integration](units/019-paystack-integration.md) | Paystack adapter boundary | 018 | Paystack can initialize and verify a payment through the shared payment contract in a sandbox/test environment. |
| 020 | [Flutterwave Integration](units/020-flutterwave-integration.md) | Flutterwave adapter boundary | 018 | Flutterwave can initialize and verify a payment through the shared payment contract in a sandbox/test environment. |
| 021 | [Payment Gateway Administration](units/021-payment-gateway-administration.md) | Payment configuration/admin boundary | 019, 020 | Authorized administrators can choose the active gateway for new transactions and inspect gateway/payment configuration status. |
| 022 | [Order Management](units/022-order-management.md) | Order domain/admin boundary | 017, 018 | Staff can search, inspect and manage order lifecycle states through an auditable admin interface. |
| 023 | [Order Fulfilment and Weighing](units/023-order-fulfilment-and-weighing.md) | Fulfilment domain boundary | 011, 012, 022 | Packing staff can pick, weigh and package order items, with the system enforcing exact requested quantities before packing completion. |
| 024 | [Pre-order Fulfilment Integration](units/024-pre-order-fulfilment-integration.md) | Pre-order-to-fulfilment boundary | 013, 023 | An administrator can release a fully available FIFO pre-order into the same normal fulfilment queue used by ordinary orders. |
| 025 | [Rider and Delivery Management](units/025-rider-and-delivery-management.md) | Delivery domain boundary | 007, 016, 022 | Administrators can maintain independent rider contact records, assign riders manually and update delivery progression. |
| 026 | [Customer Order Tracking](units/026-customer-order-tracking.md) | Customer tracking presentation/API boundary | 022, 025 | Customers can view a live/current order timeline, delivery estimate and assigned rider contact details for their own order. |
| 027 | [Notification Infrastructure](units/027-notification-infrastructure.md) | Notification domain boundary | 006, 007 | The backend can create, queue, record and display notifications triggered by supported business events. |
| 028 | [Laravel Reverb Integration](units/028-laravel-reverb-integration.md) | Real-time event delivery boundary | 022, 026, 027 | Selected customer/admin screens receive backend order and operational updates over authenticated Reverb channels. |
| 029 | [WhatsApp Integration](units/029-whatsapp-integration.md) | WhatsApp communication/commerce boundary | 008, 009, 017, 022, 027 | Customers can make supported product enquiries and place WhatsApp-originated orders that are recorded in the central FRESH FREEZE system. |
| 030 | [Promotional Packages and Bulk Orders](units/030-promotional-packages-and-bulk-orders.md) | Promotion/package boundary | 009, 010, 014, 017 | Administrators can configure party/bulk packages and customers can purchase configured packages or request a quotation. |
| 031 | [Loyalty Programme](units/031-loyalty-programme.md) | Loyalty/reward boundary | 008, 022, 027 | Customers earn one 1kg chicken reward after ten qualifying distinct completed orders, with issuance and redemption history. |
| 032 | [Referral Programme](units/032-referral-programme.md) | Referral/reward boundary | 008, 022, 027 | Customers can share referral codes/links and receive a ₦1,000 next-order discount after a referred customer completes a qualifying purchase of at least ₦20,000. |
| 033 | [Customer Order History and Reordering](units/033-customer-order-history-and-reordering.md) | Customer order history boundary | 008, 017, 022 | Customers can inspect their own past orders, access receipts and recreate a cart from a previous order using current catalogue rules. |
| 034 | [Administrative Business Dashboard](units/034-administrative-business-dashboard.md) | Admin dashboard read-model boundary | 009, 011, 022, 025 | Staff see an at-a-glance dashboard for sales, orders, inventory, pre-orders and delivery operations based on authoritative records. |
| 035 | [Staff Management and Administrative Audit](units/035-staff-management-and-administrative-audit.md) | Staff administration/audit boundary | 007 | Authorized administrators can manage staff access and inspect an auditable history of sensitive administrative actions. |
| 036 | [Business Reporting](units/036-business-reporting.md) | Reporting/read-only reporting boundary | 011, 022, 025, 034 | Administrators can generate date-filtered sales, order, product, inventory, payment, customer and rider reports. |
| 037 | [NativePHP API Integration](units/037-nativephp-api-integration.md) | Customer mobile API client boundary | 005, 007, 008, 009, 010, 015, 017, 018, 022, 026 | The NativePHP customer app uses live Laravel APIs for authentication, catalogue, cart, checkout, payments, orders and tracking. |
| 038 | [Mobile Push Notifications](units/038-mobile-push-notifications.md) | Mobile push delivery boundary | 027, 037 | Registered customer devices receive approved push notifications for order/payment/delivery updates. |
| 039 | [Application Security and Reliability Hardening](units/039-application-security-and-reliability-hardening.md) | Cross-cutting application security boundary | 006, 007, 008, 009, 010, 011, 012, 013, 017, 018, 019, 020, 022, 023, 024, 025, 027, 029, 035 | A recorded security/reliability hardening pass closes critical vulnerabilities in the implemented launch scope. |
| 040 | [Automated Testing Suite](units/040-automated-testing-suite.md) | Automated verification boundary | 006, 007, 008, 009, 010, 011, 012, 013, 017, 018, 019, 020, 022, 023, 024, 025, 027, 029, 031, 032 | A repeatable automated test suite covers critical domain rules and customer/staff journeys. |
| 041 | [Background Processing and Monitoring](units/041-background-processing-and-monitoring.md) | Production operations/background processing boundary | 006, 027, 028 | Background jobs, workers, scheduled tasks and operational monitoring can be observed and recovered in a production-like environment. |
| 042 | [Production Deployment](units/042-production-deployment.md) | Deployment/infrastructure boundary | 039, 040, 041 | The application is deployed to the approved DigitalOcean VPS environment with HTTPS, database, queue workers and required services configured. |
| 043 | [Final Integration and Launch Validation](units/043-final-integration-and-launch-validation.md) | End-to-end business workflow/integration boundary | 001, 002, 003, 004, 005, 006, 007, 008, 009, 010, 011, 012, 013, 014, 015, 016, 017, 018, 019, 020, 021, 022, 023, 024, 025, 026, 027, 028, 029, 030, 031, 032, 033, 034, 035, 036, 037, 038, 039, 040, 041, 042 | A signed-off launch validation report demonstrates that the complete approved MVP works across customer, staff, payment, inventory, fulfilment, delivery and mobile channels. |

## Phase Map

| Phase | Units | Outcome |
|---|---:|---|
| UI prototype | 001 | Complete navigable mock-data prototype |
| Frontend foundations | 002–005 | Web components, customer web, admin shell and NativePHP shell |
| Backend foundation | 006–008 | Laravel, identity/access and customer records |
| Catalogue and pricing | 009–010 | Product catalogue and price history |
| Inventory | 011–013 | Stock receiving, reservations and pre-order queue |
| Shopping and checkout | 014–017 | Live catalogue, cart, delivery fees and order creation |
| Payments | 018–021 | Payment contract, bank transfer, Paystack, Flutterwave and gateway administration |
| Orders and fulfilment | 022–024 | Order lifecycle, exact weighing and pre-order release |
| Delivery | 025–026 | Manual rider assignment and customer tracking |
| Communication | 027–029 | Notifications, Reverb and WhatsApp |
| Retention and packages | 030–033 | Packages, loyalty, referrals and reorder |
| Admin and reports | 034–036 | Dashboard, staff audit and reports |
| Mobile integration | 037–038 | NativePHP live API and push notifications |
| Production readiness | 039–043 | Hardening, automated tests, operations, deployment and launch validation |

## Dependency Notes

- Unit 001 is the only initial UI prototype unit. It uses mock data and must not introduce backend infrastructure.
- Add tests alongside each feature unit. Unit 040 consolidates coverage and closes gaps; it does not postpone testing until the end.
- Unit 037 has many prerequisites because the mobile client must consume existing backend capabilities. Do not build a parallel mobile backend.
- Unit 043 is a release-validation unit, not a place to add features.
- “Dependencies” in each unit are hard prerequisites. Optional future capabilities are not dependencies.

## Definition of a Completed Unit

A unit is complete only when its visible result exists, all acceptance criteria pass, relevant tests pass, documentation/progress tracking is updated, and unresolved decisions/blockers are recorded.
