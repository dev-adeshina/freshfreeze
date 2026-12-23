# Unit 020: Payment Gateway Administration

- **Status:** Complete (2026-12-23)
- **Build order:** 20 of 40
- **System boundary:** Payment configuration/admin boundary
- **Visible result:** Authorized administrators can choose the active gateway for new transactions and inspect gateway/payment configuration status.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.


> **Repository boundary:** This specification belongs to the main FRESH FREEZE Laravel monolith repository. The Laravel application, integrated React frontend, admin experience, central database, business rules and versioned API remain within this repository. NativePHP mobile implementation belongs to the separate mobile repository. WhatsApp is an integration channel connected to this monolith, not a second backend.

## 2. Scope

- Build admin view for configured payment gateways.
- Allow authorized activation/selection of the active gateway for new payment attempts.
- Validate required configuration exists before activation.
- Display payment transactions with provider, reference, amount and status.
- Keep secrets masked and outside ordinary response payloads.

## 3. Dependencies

1. Unit 018: Paystack Integration
2. Unit 019: Flutterwave Integration

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## Completed Unit Protection and Incremental Implementation

All previously completed units are established project deliverables. Their implementation, functionality, visual results, architecture and approved decisions must be preserved.

### 1. Protect Completed Work

- Treat every completed dependency as an existing, working part of the project.
- Do not replace, recreate, reset, overwrite or remove previously implemented functionality.
- Do not rebuild components, layouts, pages, routes, styles or infrastructure already delivered by completed units.
- Do not replace an existing application entry point, build configuration, routing system or component architecture without explicit approval.
- Do not modify files belonging to completed units unless the current unit genuinely requires an extension or integration change.
- Preserve existing functionality, styling, responsive behaviour, interactions and component contracts.

### 2. Extend, Do Not Rebuild

- Implement the current unit as an incremental addition to the existing project.
- Inspect and understand existing implementations before making changes.
- Reuse existing components, layouts, design tokens, utilities, configurations and architectural decisions.
- Extend existing functionality through composition, additional modules or compatible integrations.
- When an existing implementation needs modification, make the smallest change necessary.
- Do not introduce parallel implementations of functionality that already exists.

### 3. Baseline Verification

Before implementation:

- Run the existing application.
- Identify the visible results delivered by completed dependencies.
- Verify that their primary functionality still works.
- Record the relevant existing routes, components, layouts and configurations.
- Identify the files that the current unit is expected to create or extend.
- Record any pre-existing failures before making changes.

### 4. Regression Protection

After implementation:

- Re-run the baseline verification.
- Confirm that all previously completed dependency deliverables remain functional.
- Confirm that existing pages, routes, components and interactions have not regressed.
- Verify that existing responsive behaviour and design consistency are preserved.
- Investigate and resolve regressions introduced by the current unit before marking it complete.

### 5. Modification Approval

If implementation requires changing or replacing an existing completed deliverable:

- Explain why the change is necessary.
- Identify the affected unit and files.
- Explain the expected impact on existing functionality.
- Propose the smallest compatible change.
- Obtain approval before making destructive, architectural or breaking changes.

Do not silently modify an approved implementation decision.

### 6. Completion Requirement

The current unit is not complete merely because its own acceptance criteria pass.

It must also demonstrate that previously completed dependencies remain intact and functional.

**Core rule: Every new unit must add to the existing project without destroying, weakening or unnecessarily reconstructing the work delivered by earlier units.**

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
- [x] Confirm every acceptance criterion has been demonstrated by feature tests and configuration/status payload checks.
- [x] Run the relevant automated tests: Payment suite (26 tests / 201 assertions); full suite (181 tests / 1,800 assertions).
- [x] Confirm no unrelated files, domains or dependencies were changed.
- [x] Update `progress-tracker.md` with status, completion date and evidence.
- [x] Update `architecture.md` and this specification with the approved credential, permission and active-selection decisions.
- [x] Record unresolved issues: none for Unit 020.

## 7. Decisions to Confirm

- Decide whether gateway credentials are deployment secrets or securely managed encrypted admin configuration.

**Resolved for this unit (2026-12-23):** Credentials remain deployment environment secrets; the admin interface exposes only configured/incomplete status. Paystack and Flutterwave require their secret and webhook keys; bank transfer requires a non-placeholder account name, number and bank name. Active gateway changes require `payments.manage-gateways`. The selected gateway is enforced for all new payment attempts; existing provider-specific routes remain compatibility endpoints but cannot override the selection.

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
