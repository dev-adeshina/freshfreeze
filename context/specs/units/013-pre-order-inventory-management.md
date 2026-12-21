# Unit 013: Pre-order Inventory Management

- **Status:** Not started
- **Build order:** 13 of 43
- **System boundary:** Pre-order queue and inventory eligibility boundary
- **Visible result:** Administrators can view paid pre-orders in FIFO order and determine whether the oldest order can be released in full.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Represent pre-order status separately from ordinary in-stock fulfilment.
- List eligible pre-orders by verified paid timestamp, with stable tie-breaking.
- Show requested quantity and current usable stock for the relevant product/variation.
- Allow authorized administrators to review and release a pre-order only when its full quantity is available.
- Record the administrator, time and stock-check result for release.
- Keep partially received stock in general inventory until a complete order can be released.

## 3. Dependencies

1. Unit 011: Inventory Receiving and Stock Management
2. Unit 012: Inventory Reservation and Availability

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Only paid pre-orders enter the outstanding FIFO queue.
- Oldest eligible paid pre-order is shown first.
- Partial fulfilment is blocked.
- An order cannot be released unless full requested stock is available at release time.
- Stock receipt does not automatically release a pre-order.
- Release is a manual authorized action and leaves an audit record.

## 5. Explicit Exclusions

- Do not automatically reserve partial stock for an incomplete pre-order.
- Do not automatically release orders after stock receiving.
- Do not implement supplier delay automation.

## 6. Verification Checklist

- Test FIFO ordering, full-quantity gate, insufficient-stock rejection and manual release permissions.
- Test concurrent stock changes between review and release.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm whether FIFO uses paid_at timestamp as the definitive ordering key; proposed default is payment confirmation time.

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
