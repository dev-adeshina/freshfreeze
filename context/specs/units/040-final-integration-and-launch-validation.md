# Unit 040: Final Integration and Launch Validation

- **Status:** Not started
- **Build order:** 40 of 40
- **System boundary:** End-to-end business workflow/integration boundary
- **Visible result:** A signed-off launch validation report demonstrates that the complete approved MVP works across the integrated web experience, staff workflows, payment, inventory, fulfilment, delivery and WhatsApp, with a separate NativePHP release gate.
- **Unit type:** Verification / release

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.


> **Repository boundary:** This specification belongs to the main FRESH FREEZE Laravel monolith repository. The Laravel application, integrated React frontend, admin experience, central database, business rules and versioned API remain within this repository. NativePHP mobile implementation belongs to the separate mobile repository. WhatsApp is an integration channel connected to this monolith, not a second backend.

## 2. Scope

- Run end-to-end ordinary purchase: browse, cart, checkout, payment, fulfilment, rider assignment, dispatch, delivery and customer history.
- Run end-to-end paid pre-order: payment, awaiting stock, receive stock, FIFO review, manual release, full fulfilment and delivery.
- Run WhatsApp-originated order through shared validation and fulfilment.
- Verify customer ownership, staff permissions, cancellation cutoff and audit trail.
- Verify loyalty/referral flows if included in launch scope.
- Verify the integrated Laravel/React monolith, its versioned API and WhatsApp integration. Record defects, release blockers, approved exclusions and launch sign-off.
- Confirm the separate NativePHP repository has passed its own release gate against the published API contract before overall product launch. Do not implement or release the mobile app from this repository.

## 3. Dependencies

1. Unit 001: Overall UI Prototype
2. Unit 002: UI Component System
3. Unit 003: Laravel Application Foundation
4. Unit 004: Customer Web Application Foundation
5. Unit 005: Administrative Dashboard Foundation
6. Unit 006: Identity and Access Management
7. Unit 007: Customer Management
8. Unit 008: Product Catalogue Management
9. Unit 009: Product Pricing Management
10. Unit 010: Inventory Receiving and Stock Management
11. Unit 011: Inventory Reservation and Availability
12. Unit 012: Pre-order Inventory Management
13. Unit 013: Customer Catalogue Experience
14. Unit 014: Shopping Cart
15. Unit 015: Delivery Zone and Fee Management
16. Unit 016: Checkout and Order Creation
17. Unit 017: Payment Architecture and Bank Transfer
18. Unit 018: Paystack Integration
19. Unit 019: Flutterwave Integration
20. Unit 020: Payment Gateway Administration
21. Unit 021: Order Management
22. Unit 022: Order Fulfilment and Weighing
23. Unit 023: Pre-order Fulfilment Integration
24. Unit 024: Rider and Delivery Management
25. Unit 025: Customer Order Tracking
26. Unit 026: Notification Infrastructure
27. Unit 027: Laravel Reverb Integration
28. Unit 028: WhatsApp Integration
29. Unit 029: Promotional Packages and Bulk Orders
30. Unit 030: Loyalty Programme
31. Unit 031: Referral Programme
32. Unit 032: Customer Order History and Reordering
33. Unit 033: Administrative Business Dashboard
34. Unit 034: Staff Management and Administrative Audit
35. Unit 035: Business Reporting
36. Unit 036: Application Security and Reliability Hardening
37. Unit 037: Automated Testing Suite
38. Unit 038: Background Processing and Monitoring
39. Unit 039: Production Deployment

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## Completed Unit Protection and Incremental Implementation

All previously completed units are established project deliverables. Their implementation, functionality, visual results, architecture and approved decisions must be preserved.

### 1. Protect Completed Work

- Treat every completed dependency as an existing, working part of the project.
- Do not replace, recreate, reset, overwrite or remove previously implemented functionality.
- Do not rebuild components, layouts, pages, routes, styles or infrastructure already delivered by completed units.
- Do not replace an existing application entry point, build configuration, routing system or component architecture without explicit approval.
- Do not modify files belonging to completed units unless the current unit genuinely requires an extension or integration change.
- Preserve existing functionality, styling, responsive behaviour, interactions and component contracts.

### 2. Extend, Do Not Rebuild

- Implement the current unit as an incremental addition to the existing project.
- Inspect and understand existing implementations before making changes.
- Reuse existing components, layouts, design tokens, utilities, configurations and architectural decisions.
- Extend existing functionality through composition, additional modules or compatible integrations.
- When an existing implementation needs modification, make the smallest change necessary.
- Do not introduce parallel implementations of functionality that already exists.

### 3. Baseline Verification

Before implementation:

- Run the existing application.
- Identify the visible results delivered by completed dependencies.
- Verify that their primary functionality still works.
- Record the relevant existing routes, components, layouts and configurations.
- Identify the files that the current unit is expected to create or extend.
- Record any pre-existing failures before making changes.

### 4. Regression Protection

After implementation:

- Re-run the baseline verification.
- Confirm that all previously completed dependency deliverables remain functional.
- Confirm that existing pages, routes, components and interactions have not regressed.
- Verify that existing responsive behaviour and design consistency are preserved.
- Investigate and resolve regressions introduced by the current unit before marking it complete.

### 5. Modification Approval

If implementation requires changing or replacing an existing completed deliverable:

- Explain why the change is necessary.
- Identify the affected unit and files.
- Explain the expected impact on existing functionality.
- Propose the smallest compatible change.
- Obtain approval before making destructive, architectural or breaking changes.

Do not silently modify an approved implementation decision.

### 6. Completion Requirement

The current unit is not complete merely because its own acceptance criteria pass.

It must also demonstrate that previously completed dependencies remain intact and functional.

**Core rule: Every new unit must add to the existing project without destroying, weakening or unnecessarily reconstructing the work delivered by earlier units.**

## 4. Acceptance Criteria

- All launch-critical workflows pass using production-like configuration.
- No unresolved critical defect blocks payment, stock correctness, order fulfilment, customer data ownership or delivery.
- 100-customer/100-order daily target is load-tested at an agreed test profile.
- Operational staff can complete the daily workflow through the system.
- Launch blockers and accepted limitations are recorded.
- Business owner approves the release.

## 5. Explicit Exclusions

- Do not add new features during final validation.
- Do not silently waive failing invariant tests.
- Do not enable live payments/WhatsApp messaging until credentials and business approval are confirmed.

## 6. Verification Checklist

- Execute documented end-to-end scenarios.
- Run critical regression suite.
- Review monitoring, backup and restore evidence.
- Record final sign-off and known limitations.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm launch scope/platforms, load-test profile, business acceptance owner and production payment/WhatsApp activation approval.

Resolve only decisions that block this unit. Do not expand the unit to settle unrelated future questions. Where a decision remains open, preserve the boundary and document the assumption before proceeding.

## 8. Agent Execution Rules

- Read `project-overview.md`, `architecture.md`, `code-standards.md`, `ai-workflow-rules.md` and `ui-context.md` before changing project code, where those files are available and relevant.
- Work on this unit only. Do not start a dependent unit in the same change set.
- Inspect existing code before creating files, components, tables or packages.
- Introduce dependencies only when this unit needs them; justify each new package.
- Keep business rules in the domain that owns them.
- Do not modify generated/vendor UI components. Extend them through supported wrappers or composition.
- Do not change an approved business invariant to make implementation easier.
- Report changed files, visible result, tests run, test results and remaining decisions when complete.
