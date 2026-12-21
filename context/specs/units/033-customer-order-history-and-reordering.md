# Unit 033: Customer Order History and Reordering

- **Status:** Not started
- **Build order:** 33 of 43
- **System boundary:** Customer order history boundary
- **Visible result:** Customers can inspect their own past orders, access receipts and recreate a cart from a previous order using current catalogue rules.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- List customer orders with date, status and total.
- Show order detail and receipt view/download.
- Implement reorder action that copies eligible items into a current cart.
- Revalidate product publication, current price, quantity and stock/pre-order availability.
- Explain unavailable or changed items before the customer proceeds.

## 3. Dependencies

1. Unit 008: Customer Management
2. Unit 017: Checkout and Order Creation
3. Unit 022: Order Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Customer can view only their own order history.
- Historical receipt uses original order snapshots.
- Reorder does not reuse old prices blindly.
- Unavailable/changed items are surfaced and do not silently become different products.
- Reorder does not charge or place a new order automatically.

## 5. Explicit Exclusions

- Do not implement automatic subscriptions or recurring orders.
- Do not allow receipt changes to historical order records.

## 6. Verification Checklist

- Test ownership, original receipt accuracy and reorder with changed/unavailable products.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm receipt format (web view/PDF) and reorder behaviour for package items.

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
