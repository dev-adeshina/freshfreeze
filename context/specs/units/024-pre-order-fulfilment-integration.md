# Unit 024: Pre-order Fulfilment Integration

- **Status:** Not started
- **Build order:** 24 of 43
- **System boundary:** Pre-order-to-fulfilment boundary
- **Visible result:** An administrator can release a fully available FIFO pre-order into the same normal fulfilment queue used by ordinary orders.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Connect pre-order release eligibility to inventory availability.
- At release time, recheck the complete required quantity in a transaction-safe operation.
- Record administrator release and release timestamp.
- Move the order into the permitted normal fulfilment state.
- Ensure released pre-orders use the same picking/weighing/packing flow as ordinary orders.

## 3. Dependencies

1. Unit 013: Pre-order Inventory Management
2. Unit 023: Order Fulfilment and Weighing

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Only a paid pre-order can be released.
- The full quantity must be available at release time.
- Only authorized manual release is allowed.
- FIFO order is enforced in the review queue.
- No partial fulfilment occurs.
- Release cannot happen twice.

## 5. Explicit Exclusions

- Do not auto-release when stock is received.
- Do not reserve partial stock for incomplete pre-orders.
- Do not create a separate duplicate fulfilment workflow.

## 6. Verification Checklist

- Test FIFO release, insufficient stock, concurrent stock change, duplicate release and shared fulfilment queue.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm the exact transition/status naming used for released pre-orders.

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
