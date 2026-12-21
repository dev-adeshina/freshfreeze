# Unit 022: Order Management

- **Status:** Not started
- **Build order:** 22 of 43
- **System boundary:** Order domain/admin boundary
- **Visible result:** Staff can search, inspect and manage order lifecycle states through an auditable admin interface.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement order listing, search and filters.
- Implement order details with item, customer, payment and delivery summaries.
- Implement explicit allowed order-state transitions.
- Implement customer cancellation eligibility before dispatch.
- Record status history and actor/timestamp.
- Expose customer order list/detail APIs with ownership enforcement.

## 3. Dependencies

1. Unit 017: Checkout and Order Creation
2. Unit 018: Payment Architecture and Bank Transfer

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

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

- Test lifecycle transitions, cancellation cutoff, staff permissions and customer ownership.
- Test status history records.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm exact allowed cancellation states and whether staff can override a customer cancellation rule for exceptional cases.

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
