# Unit 035: Staff Management and Administrative Audit

- **Status:** Not started
- **Build order:** 35 of 43
- **System boundary:** Staff administration/audit boundary
- **Visible result:** Authorized administrators can manage staff access and inspect an auditable history of sensitive administrative actions.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Create/edit/deactivate staff accounts.
- Assign multiple roles and permissions.
- Record login and sensitive admin action history as approved.
- Audit product price changes, inventory adjustments, payment verification/refunds, pre-order release, order overrides and rider assignments.
- Provide searchable audit view with actor/action/record/time.

## 3. Dependencies

1. Unit 007: Identity and Access Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Deactivated staff cannot authenticate or perform new actions.
- Role changes take effect according to the approved session policy.
- Sensitive audit events record actor, action, target, timestamp and relevant before/after values without secrets.
- Audit records cannot be casually edited through admin UI.
- Only authorized staff can view sensitive audit data.

## 5. Explicit Exclusions

- Do not build a generic SIEM/security analytics platform.
- Do not log passwords, OTPs, access tokens, card data or provider secrets.

## 6. Verification Checklist

- Test staff deactivation, role changes, audit creation and audit access control.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm audit retention period; six months was mentioned but payment/accounting retention needs separate review.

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
