# Unit 010: Product Pricing Management

- **Status:** Not started
- **Build order:** 10 of 43
- **System boundary:** Pricing domain boundary
- **Visible result:** Administrators can set selling prices for products/variations and inspect price history.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement current price records for kg-based and fixed-pack sales.
- Implement variation-specific pricing where needed.
- Support manual price updates with effective timestamp and acting staff identity.
- Preserve historical price changes.
- Expose current price to catalogue/cart calculations.

## 3. Dependencies

1. Unit 009: Product Catalogue Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Only authorized staff can change prices.
- Every price change records previous value, new value, actor and timestamp.
- Historical order price snapshots are not changed by later catalogue price edits.
- Money uses fixed-precision decimal or integer minor units consistently; never floating point.

## 5. Explicit Exclusions

- Do not implement dynamic supplier-cost formulas or automated repricing.
- Do not implement promotions/discount campaigns in this unit.

## 6. Verification Checklist

- Test price update permissions and history.
- Test that a later price change does not mutate existing order snapshots.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm currency precision/storage convention and whether variations may have independent per-kg and fixed-pack prices.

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
