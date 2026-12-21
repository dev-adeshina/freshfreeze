# Unit 018: Payment Architecture and Bank Transfer

- **Status:** Not started
- **Build order:** 18 of 43
- **System boundary:** Payment domain boundary
- **Visible result:** A payment record/state model and common gateway contract exist, with a working bank-transfer payment and manual verification workflow.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Define payment transaction lifecycle and common gateway contract/DTOs.
- Persist provider, provider reference, amount, currency, status and order association.
- Implement bank transfer instructions/reference capture and manual verification by authorized staff.
- Support payment failure/pending/success states.
- Record verification actor/time and transaction history.
- Keep payment state separate from order fulfilment state.

## 3. Dependencies

1. Unit 006: Laravel Application Foundation
2. Unit 007: Identity and Access Management
3. Unit 017: Checkout and Order Creation

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Payment transactions are uniquely traceable to an order and provider reference.
- Only verified server-side/provider or authorized manual actions mark payment successful.
- Manual verification requires permission and audit record.
- Duplicate verification does not duplicate payment effects.
- Existing transaction provider identity cannot be changed when active gateway changes.

## 5. Explicit Exclusions

- Do not implement provider-specific Paystack or Flutterwave APIs.
- Do not mark order delivered/packed when payment succeeds.

## 6. Verification Checklist

- Test manual bank transfer verification, unauthorized verification and duplicate callbacks/attempts.
- Review transaction-state transitions.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm bank account/instructions model and automatic verification provider; automatic transfer verification remains deferred until provider selected.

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
