# Unit 039: Application Security and Reliability Hardening

- **Status:** Not started
- **Build order:** 39 of 43
- **System boundary:** Cross-cutting application security boundary
- **Visible result:** A recorded security/reliability hardening pass closes critical vulnerabilities in the implemented launch scope.
- **Unit type:** Verification / release

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Review authorization on every protected customer/staff endpoint.
- Review input validation, output exposure, CSRF/CORS/session/API configuration as applicable.
- Verify payment webhook signatures/idempotency and secret handling.
- Verify inventory concurrency and order/payment state transitions.
- Configure rate limits and secure headers where applicable.
- Review file upload validation and access control.
- Document risks that remain unresolved.

## 3. Dependencies

1. Unit 006: Laravel Application Foundation
2. Unit 007: Identity and Access Management
3. Unit 008: Customer Management
4. Unit 009: Product Catalogue Management
5. Unit 010: Product Pricing Management
6. Unit 011: Inventory Receiving and Stock Management
7. Unit 012: Inventory Reservation and Availability
8. Unit 013: Pre-order Inventory Management
9. Unit 017: Checkout and Order Creation
10. Unit 018: Payment Architecture and Bank Transfer
11. Unit 019: Paystack Integration
12. Unit 020: Flutterwave Integration
13. Unit 022: Order Management
14. Unit 023: Order Fulfilment and Weighing
15. Unit 024: Pre-order Fulfilment Integration
16. Unit 025: Rider and Delivery Management
17. Unit 027: Notification Infrastructure
18. Unit 029: WhatsApp Integration
19. Unit 035: Staff Management and Administrative Audit

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- No critical/high-severity known issue remains without an explicit accepted remediation plan.
- Customer ownership and staff permissions pass negative tests.
- Secrets and personal/payment data are not leaked in logs or API responses.
- Webhook and stock reservation operations remain idempotent/concurrency-safe.
- Security configuration is documented for deployment.

## 5. Explicit Exclusions

- Do not add enterprise security products without need.
- Do not silently change business rules as a security shortcut.

## 6. Verification Checklist

- Run security-focused feature tests and dependency/security checks available in project toolchain.
- Review logs and API payloads for sensitive data.
- Record unresolved risks and owners.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm legal/data-retention requirements and production security review expectations.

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
