# Unit 026: Customer Order Tracking

- **Status:** Not started
- **Build order:** 26 of 43
- **System boundary:** Customer tracking presentation/API boundary
- **Visible result:** Customers can view a live/current order timeline, delivery estimate and assigned rider contact details for their own order.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Expose customer-safe tracking status and timestamps.
- Build order tracking timeline UI.
- Show rider name/phone and WhatsApp contact link when assigned.
- Show estimated delivery where recorded.
- Handle orders without rider assignment and completed/cancelled orders.
- Use API refresh initially; real-time subscription can be added in Unit 28.

## 3. Dependencies

1. Unit 022: Order Management
2. Unit 025: Rider and Delivery Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Customer can track only their own orders.
- Tracking state reflects authoritative backend status.
- Rider details are hidden until assigned and only disclosed to the owning customer.
- Missing ETA/rider data is handled without false values.
- Timeline order and timestamps are consistent.

## 5. Explicit Exclusions

- Do not implement live GPS/map movement.
- Do not claim exact live location when only a status/ETA is available.

## 6. Verification Checklist

- Test ownership, all order states, rider assignment visibility and missing ETA.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm whether a map is a static illustrative element or whether any location feed will exist; live GPS is out of scope.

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
