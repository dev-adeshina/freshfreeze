# Unit 011: Inventory Receiving and Stock Management

- **Status:** Not started
- **Build order:** 11 of 43
- **System boundary:** Inventory domain boundary
- **Visible result:** Staff can record received stock and maintain traceable on-hand inventory batches and adjustments for the single Ibadan warehouse.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement initial single-warehouse inventory location.
- Record supplier stock receipts and receipt lines.
- Create inventory batches with received date and supported batch metadata.
- Record quantities and units consistently.
- Support stock adjustments, damaged/spoiled quantities and expired stock.
- Maintain inventory movement history and low-stock indicators.
- Build receiving and stock-management admin screens.

## 3. Dependencies

1. Unit 006: Laravel Application Foundation
2. Unit 007: Identity and Access Management
3. Unit 009: Product Catalogue Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Every stock increase/decrease is represented by a traceable movement.
- Batch quantities cannot become negative.
- Damaged/expired quantities are excluded from usable stock.
- Receiving requires authorized staff and records actor/time.
- Inventory totals can be reconciled from movements/batches.
- No multi-warehouse transfers are exposed.

## 5. Explicit Exclusions

- Do not implement reservations, order deductions or automated allocation yet.
- Do not reserve general stock for incomplete pre-orders.

## 6. Verification Checklist

- Test receipt, adjustment, damage and expiry flows.
- Reconcile on-hand totals against movement records.
- Test negative-quantity protection.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm weight precision/unit conversion, minimum stock thresholds and mandatory batch fields (supplier, received date, expiry, processing/freezing dates).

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
