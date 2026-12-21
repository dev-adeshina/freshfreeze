# Unit 012: Inventory Reservation and Availability

- **Status:** Not started
- **Build order:** 12 of 43
- **System boundary:** Inventory availability/reservation boundary
- **Visible result:** The application can calculate sellable stock and reserve it safely for ordinary orders without overselling.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Calculate usable, reserved and available quantity from authoritative inventory records.
- Implement reservation records linked to order/cart checkout attempts as designed.
- Implement reservation confirmation, release and expiry states.
- Use database transactions and locking/atomic updates for competing reservations.
- Expose availability checks to checkout and catalogue APIs.

## 3. Dependencies

1. Unit 011: Inventory Receiving and Stock Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Two concurrent attempts cannot reserve more than available stock.
- Damaged, expired and otherwise unavailable stock is not sellable.
- A reservation is not counted twice.
- A released/expired reservation returns to available stock exactly once.
- The database, not cache or frontend state, decides availability.

## 5. Explicit Exclusions

- Do not implement multi-warehouse allocation or FIFO pre-order allocation in this unit.
- Do not hard-code an unapproved reservation expiry duration.

## 6. Verification Checklist

- Run concurrency tests with competing reservations.
- Test reserve/confirm/release/expiry idempotency.
- Verify stock arithmetic at agreed quantity precision.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Decide when reservation begins relative to payment and the approved reservation/payment timeout policy before production behaviour is finalized.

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
