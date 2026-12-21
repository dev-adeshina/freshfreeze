# Unit 021: Payment Gateway Administration

- **Status:** Not started
- **Build order:** 21 of 43
- **System boundary:** Payment configuration/admin boundary
- **Visible result:** Authorized administrators can choose the active gateway for new transactions and inspect gateway/payment configuration status.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Build admin view for configured payment gateways.
- Allow authorized activation/selection of the active gateway for new payment attempts.
- Validate required configuration exists before activation.
- Display payment transactions with provider, reference, amount and status.
- Keep secrets masked and outside ordinary response payloads.

## 3. Dependencies

1. Unit 019: Paystack Integration
2. Unit 020: Flutterwave Integration

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Only authorized staff can change active gateway.
- New payments use the selected active gateway.
- Existing payments retain their original provider and references.
- Gateway cannot be activated when required credentials/configuration are missing.
- Secret values are never displayed in full or logged.

## 5. Explicit Exclusions

- Do not build a generic plugin marketplace or runtime code editor.
- Do not let admins modify provider credentials in plaintext unless a secure approved secret-management flow exists.

## 6. Verification Checklist

- Test switching gateways for new payments and inspect older payment records.
- Test permission and incomplete-configuration rejection.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Decide whether gateway credentials are deployment secrets or securely managed encrypted admin configuration.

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
