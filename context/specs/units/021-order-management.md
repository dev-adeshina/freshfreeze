# Unit 021: Order Management

- **Status:** Complete (2026-12-23)
- **Build order:** 21 of 40
- **System boundary:** Order domain/admin boundary
- **Visible result:** Staff can search, inspect and manage order lifecycle states through an auditable admin interface.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.


> **Repository boundary:** This specification belongs to the main FRESH FREEZE Laravel monolith repository. The Laravel application, integrated React frontend, admin experience, central database, business rules and versioned API remain within this repository. NativePHP mobile implementation belongs to the separate mobile repository. WhatsApp is an integration channel connected to this monolith, not a second backend.

## 2. Scope

- Implement order listing, search and filters.
- Implement order details with item, customer, payment and delivery summaries.
- Implement explicit allowed order-state transitions.
- Implement customer cancellation eligibility before dispatch.
- Record status history and actor/timestamp.
- Expose customer order list/detail APIs with ownership enforcement.

## 3. Dependencies

1. Unit 016: Checkout and Order Creation
2. Unit 017: Payment Architecture and Bank Transfer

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

- Only valid state transitions are accepted.
- Customer cancellation is limited to the customer’s own order before dispatch.
- Staff actions require permissions.
- Order status history is append-only/auditable.
- Paid status does not imply packed/dispatched/delivered.
- Order views show immutable purchase snapshots.

## 5. Explicit Exclusions

- Do not build weighing/packing workflow in this unit.
- Do not assign riders in this unit.
- Do not allow arbitrary direct status edits bypassing transition rules.

## 6. Verification Checklist

- [x] Test lifecycle transitions, cancellation cutoff, staff permissions and customer ownership.
- [x] Test status history records.

Before marking this unit complete:

- [x] Confirm every acceptance criterion has been demonstrated.
- [x] Run the relevant automated tests and record the result.
- [x] Confirm no unrelated files, domains or dependencies were changed.
- [x] Update `progress-tracker.md` with status, completion date and evidence.
- [x] Update the relevant project documentation if an approved implementation decision changed.
- [x] Record any unresolved issue as a blocker or decision; do not silently guess. Staff pre-order cancellation remains blocked until inventory and payment/refund handling are defined.

**Completion evidence (2026-12-23):**

- [x] Acceptance criteria demonstrated: enumerated transitions reject skipped states; payment confirmation requires a successful transaction; order views preserve item/customer/delivery/payment snapshots; customer cancellation enforces ownership and unpaid/pre-dispatch eligibility; staff mutations require `orders.manage`; status history records actor and time.
- [x] Staff cancellation of pre-orders is blocked because stock restoration and refund handling are not defined. It cannot be bypassed through the status-transition endpoint.
- [x] `php artisan test --compact` — passed, 187 tests / 1,874 assertions.
- [x] `vendor/bin/pint --dirty --format agent` — passed.
- [x] `npm run types:check` — passed.
- [x] `npm run build` — passed.
- [x] `php artisan migrate --force` — applied `2026_12_23_175848_create_order_status_histories_table`.
- [x] The unit-scoped diff was reviewed; pre-existing edits in `context/issues/issues-002.md` and `context/prompts/default.md` were preserved and excluded.

## 7. Decisions to Confirm

- Confirm exact allowed cancellation states and whether staff can override a customer cancellation rule for exceptional cases.

**Resolved for this unit (2026-12-23):** Customers may cancel only their own unpaid `pending_payment` orders. Staff with `orders.manage` may cancel ordinary orders before dispatch; cancellations record the actor and do not change payment/refund state. Staff cancellation of pre-orders is blocked until stock/payment handling is defined. Staff lifecycle transitions follow the documented project order (`pending_payment` → `payment_confirmed` → `accepted` → `picking` → `weighing` → `packing` → `rider_assigned` → `dispatched` → `delivered`); entering `payment_confirmed` requires an existing successful payment.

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
