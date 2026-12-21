# Unit 031: Loyalty Programme

- **Status:** Not started
- **Build order:** 31 of 43
- **System boundary:** Loyalty/reward boundary
- **Visible result:** Customers earn one 1kg chicken reward after ten qualifying distinct completed orders, with issuance and redemption history.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Define which order status qualifies for loyalty counting.
- Count distinct qualifying customer orders once.
- Issue 1kg chicken reward after threshold.
- Persist reward ledger, eligibility and redemption state.
- Display customer progress/reward and admin view.

## 3. Dependencies

1. Unit 008: Customer Management
2. Unit 022: Order Management
3. Unit 027: Notification Infrastructure

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- An order is counted at most once.
- Cancelled, failed or unpaid orders do not qualify.
- Reward is issued once per qualifying cycle according to approved rule.
- Reward redemption is audited and cannot be duplicated.
- Loyalty logic does not alter original payment totals.

## 5. Explicit Exclusions

- Do not implement points, tiers, cash conversion or configurable complex rules unless approved.
- Do not assume reward stacking with other promotions.

## 6. Verification Checklist

- Test 9-to-10 order threshold, duplicate events, cancellations and reward redemption.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm qualifying order status, whether order count resets after redemption, and reward fulfilment rules.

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
