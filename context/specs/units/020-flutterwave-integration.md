# Unit 020: Flutterwave Integration

- **Status:** Not started
- **Build order:** 20 of 43
- **System boundary:** Flutterwave adapter boundary
- **Visible result:** Flutterwave can initialize and verify a payment through the shared payment contract in a sandbox/test environment.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement Flutterwave driver behind the approved payment contract.
- Initialize payment using server-generated amount/reference.
- Verify transaction server-to-server.
- Validate webhook authenticity according to provider requirements.
- Map provider statuses into internal payment states.
- Handle timeout, retry and duplicate event scenarios idempotently.

## 3. Dependencies

1. Unit 018: Payment Architecture and Bank Transfer

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Flutterwave integration does not leak provider-specific logic into Order or Checkout domains.
- Payment success requires verified provider evidence.
- Webhook processing is authenticated and idempotent.
- Provider reference is retained with transaction history.
- Sandbox flow succeeds end-to-end.

## 5. Explicit Exclusions

- Do not enable production payments without credentials, webhook configuration, test evidence and approval.
- Do not alter Paystack or historical transaction records.

## 6. Verification Checklist

- Run sandbox initialization, verification, success, failure and duplicate-webhook tests.
- Test invalid webhook signature rejection.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Obtain Flutterwave credentials and confirm callback/webhook configuration.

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
