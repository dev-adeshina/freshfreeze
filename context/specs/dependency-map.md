# Dependency Map

Dependencies are hard prerequisites. A unit may have additional runtime/configuration prerequisites noted in its own specification.

| Unit | Depends on |
|---:|---|
| 001 — Overall UI Prototype | None |
| 002 — UI Component System | 001 |
| 003 — Customer Web Application Foundation | 001, 002 |
| 004 — Administrative Dashboard Foundation | 001, 002 |
| 005 — NativePHP Mobile Application Foundation | 001 |
| 006 — Laravel Application Foundation | None |
| 007 — Identity and Access Management | 006 |
| 008 — Customer Management | 006, 007 |
| 009 — Product Catalogue Management | 006, 007 |
| 010 — Product Pricing Management | 009 |
| 011 — Inventory Receiving and Stock Management | 006, 007, 009 |
| 012 — Inventory Reservation and Availability | 011 |
| 013 — Pre-order Inventory Management | 011, 012 |
| 014 — Customer Catalogue Experience | 003, 009, 010 |
| 015 — Shopping Cart | 010, 012, 014 |
| 016 — Delivery Zone and Fee Management | 006, 007 |
| 017 — Checkout and Order Creation | 008, 010, 012, 015, 016 |
| 018 — Payment Architecture and Bank Transfer | 006, 007, 017 |
| 019 — Paystack Integration | 018 |
| 020 — Flutterwave Integration | 018 |
| 021 — Payment Gateway Administration | 019, 020 |
| 022 — Order Management | 017, 018 |
| 023 — Order Fulfilment and Weighing | 011, 012, 022 |
| 024 — Pre-order Fulfilment Integration | 013, 023 |
| 025 — Rider and Delivery Management | 007, 016, 022 |
| 026 — Customer Order Tracking | 022, 025 |
| 027 — Notification Infrastructure | 006, 007 |
| 028 — Laravel Reverb Integration | 022, 026, 027 |
| 029 — WhatsApp Integration | 008, 009, 017, 022, 027 |
| 030 — Promotional Packages and Bulk Orders | 009, 010, 014, 017 |
| 031 — Loyalty Programme | 008, 022, 027 |
| 032 — Referral Programme | 008, 022, 027 |
| 033 — Customer Order History and Reordering | 008, 017, 022 |
| 034 — Administrative Business Dashboard | 009, 011, 022, 025 |
| 035 — Staff Management and Administrative Audit | 007 |
| 036 — Business Reporting | 011, 022, 025, 034 |
| 037 — NativePHP API Integration | 005, 007, 008, 009, 010, 015, 017, 018, 022, 026 |
| 038 — Mobile Push Notifications | 027, 037 |
| 039 — Application Security and Reliability Hardening | 006, 007, 008, 009, 010, 011, 012, 013, 017, 018, 019, 020, 022, 023, 024, 025, 027, 029, 035 |
| 040 — Automated Testing Suite | 006, 007, 008, 009, 010, 011, 012, 013, 017, 018, 019, 020, 022, 023, 024, 025, 027, 029, 031, 032 |
| 041 — Background Processing and Monitoring | 006, 027, 028 |
| 042 — Production Deployment | 039, 040, 041 |
| 043 — Final Integration and Launch Validation | 001, 002, 003, 004, 005, 006, 007, 008, 009, 010, 011, 012, 013, 014, 015, 016, 017, 018, 019, 020, 021, 022, 023, 024, 025, 026, 027, 028, 029, 030, 031, 032, 033, 034, 035, 036, 037, 038, 039, 040, 041, 042 |
