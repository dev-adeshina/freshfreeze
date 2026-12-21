# Unit 023: Order Fulfilment and Weighing

- **Status:** Not started
- **Build order:** 23 of 43
- **System boundary:** Fulfilment domain boundary
- **Visible result:** Packing staff can pick, weigh and package order items, with the system enforcing exact requested quantities before packing completion.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Build fulfilment work queue for eligible paid/released orders.
- Display picking instructions and exact target quantities.
- Record actual measured quantity internally.
- Validate measured quantity against requested quantity at the agreed scale precision.
- Track picking, weighing and packing states.
- Require item/order packing completion before handoff to Delivery.
- Record staff actions and timestamps.

## 3. Dependencies

1. Unit 011: Inventory Receiving and Stock Management
2. Unit 012: Inventory Reservation and Availability
3. Unit 022: Order Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Customer-facing order quantity and price remain unchanged.
- Measured quantity must match requested quantity at agreed precision before packed status.
- A mismatch cannot be silently accepted or used to charge more/less.
- Only eligible paid orders enter normal fulfilment.
- Fulfilment actions are attributable to staff.

## 5. Explicit Exclusions

- Do not implement customer-facing weight adjustment or additional payment.
- Do not implement rider assignment or delivery route tracking.

## 6. Verification Checklist

- Test exact measurement success, under/over measurement rejection, status progression and role permissions.
- Test order cannot be packed before payment/release.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm measurement precision, scales/unit conversion and operational correction workflow when weight is over/under.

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
