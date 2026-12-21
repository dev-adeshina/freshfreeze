# Unit 007: Identity and Access Management

- **Status:** Not started
- **Build order:** 7 of 43
- **System boundary:** Identity and access boundary
- **Visible result:** Working customer/staff authentication and permission enforcement for the selected authentication methods.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement separate customer and staff authentication entry points/guards or equivalent contexts.
- Implement the approved customer and staff sign-in, sign-out and credential recovery flows.
- Implement staff roles, permissions and multiple-role assignment.
- Add authorization policies/middleware around protected staff capabilities.
- Add basic account status/activation controls and login/audit hooks.
- Ensure API clients authenticate using the approved Laravel-compatible mechanism.

## 3. Dependencies

1. Unit 006: Laravel Application Foundation

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Customers and staff cannot authenticate into the wrong access context.
- A staff member can hold multiple roles and receives the union of granted permissions.
- Protected actions reject users without the required permission.
- Unauthenticated API requests receive consistent 401 responses; unauthorized requests receive 403 responses.
- Authentication secrets/tokens are not logged.
- Tests cover successful, failed and unauthorized access.

## 5. Explicit Exclusions

- Do not add social login, SSO or rider accounts.
- Do not assume WhatsApp OTP, password or 2FA until the authentication decision is approved.

## 6. Verification Checklist

- Run auth feature tests for customer and staff contexts.
- Test role/permission combinations and direct API access.
- Review rate limiting and secret handling.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Must decide customer phone/WhatsApp OTP versus password, staff auth method, API guard/token approach and whether admin 2FA is mandatory.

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
