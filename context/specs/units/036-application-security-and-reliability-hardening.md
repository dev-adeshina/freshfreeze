# Unit 036: Application Security and Reliability Hardening

- **Status:** Not started
- **Build order:** 36 of 40
- **System boundary:** Cross-cutting application security boundary
- **Visible result:** A recorded security/reliability hardening pass closes critical vulnerabilities in the implemented launch scope.
- **Unit type:** Verification / release

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.


> **Repository boundary:** This specification belongs to the main FRESH FREEZE Laravel monolith repository. The Laravel application, integrated React frontend, admin experience, central database, business rules and versioned API remain within this repository. NativePHP mobile implementation belongs to the separate mobile repository. WhatsApp is an integration channel connected to this monolith, not a second backend.

## 2. Scope

- Review authorization on every protected customer/staff endpoint.
- Review input validation, output exposure, CSRF/CORS/session/API configuration as applicable.
- Verify payment webhook signatures/idempotency and secret handling.
- Verify inventory concurrency and order/payment state transitions.
- Configure rate limits and secure headers where applicable.
- Review file upload validation and access control.
- Document risks that remain unresolved.

## 3. Dependencies

1. Unit 003: Laravel Application Foundation
2. Unit 006: Identity and Access Management
3. Unit 007: Customer Management
4. Unit 008: Product Catalogue Management
5. Unit 009: Product Pricing Management
6. Unit 010: Inventory Receiving and Stock Management
7. Unit 011: Inventory Reservation and Availability
8. Unit 012: Pre-order Inventory Management
9. Unit 016: Checkout and Order Creation
10. Unit 017: Payment Architecture and Bank Transfer
11. Unit 018: Paystack Integration
12. Unit 019: Flutterwave Integration
13. Unit 021: Order Management
14. Unit 022: Order Fulfilment and Weighing
15. Unit 023: Pre-order Fulfilment Integration
16. Unit 024: Rider and Delivery Management
17. Unit 026: Notification Infrastructure
18. Unit 028: WhatsApp Integration
19. Unit 034: Staff Management and Administrative Audit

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
