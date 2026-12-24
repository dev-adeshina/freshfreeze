# Unit 026: Notification Infrastructure

- **Status:** In progress (in-app + email slice implemented; push/provider deferred — see `context/revisits-note/visit-004.md`)
- **Build order:** 26 of 40
- **System boundary:** Notification domain boundary
- **Visible result:** The backend can create, queue, record and display notifications triggered by supported business events (approved launch slice: in-app + email).
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.


> **Repository boundary:** This specification belongs to the main FRESH FREEZE Laravel monolith repository. The Laravel application, integrated React frontend, admin experience, central database, business rules and versioned API remain within this repository. NativePHP mobile implementation belongs to the separate mobile repository. WhatsApp is an integration channel connected to this monolith, not a second backend.

## 2. Scope

### Implemented (approved launch slice)
- Define notification types and event-to-notification mapping (order status change, payment verification, rider assignment).
- Persist in-app notification records and read state.
- Dispatch supported approved channels (in-app + email); email queued as an outbound side effect.
- Record delivery/failure metadata where providers expose it (notification failures logged).
- Provide customer/admin notification listing and mark-as-read endpoints.

### Deferred (Revisit 004 — `context/revisits-note/visit-004.md`)
- Push provider selection and server-side provider credentials/configuration.
- Authenticated API support for registering, rotating and unregistering mobile device tokens, associating tokens with the authenticated customer and respecting notification preferences.
- Server-side push dispatch, push event authorization, and push delivery/failure handling; the mobile repository owns device-side SDK integration and presentation.

## 3. Dependencies

1. Unit 003: Laravel Application Foundation
2. Unit 006: Identity and Access Management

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

### Active (in-app + email slice)
- Notification failure does not roll back a completed order/payment/inventory transaction.
- Jobs are retry-safe and do not duplicate business actions.
- Users can access only their own notifications.
- Message templates/content are not hard-coded across unrelated domains.
- Delivery failures are observable.

### Deferred to Revisit 004 (push/provider)
- Device tokens are bound to the authenticated customer and cannot be registered for another customer's account.
- Push-provider failure cannot change order or payment state.
- Authenticated device-token register/rotate/unregister contract and server-side push dispatch behave as specified.

## 5. Explicit Exclusions

- Do not assume all channels (push, WhatsApp, email, in-app) are required at launch.
- Push notification delivery/provider selection and device-token API/contract are deferred (see Revisit 004); do not implement or store device tokens until approved.
- Do not implement WhatsApp provider integration itself.

## 6. Verification Checklist

- Test notification creation, ownership, retry behaviour and failure handling.

Before marking this unit complete:

- [x] Confirm every active (in-app + email) acceptance criterion has been demonstrated (see progress tracker evidence).
- [x] Run the relevant automated tests and record the result.
- [x] Confirm no unrelated files, domains or dependencies were changed (pre-existing `context/prompts/default.md` edit preserved/excluded).
- [x] Update `progress-tracker.md` with status and evidence.
- [x] Update the relevant project documentation if an approved implementation decision changed.
- [x] Record unresolved push/provider/device-token scope as Revisit 004 (do not silently guess). Push-slice completion remains deferred to Revisit 004.

## 7. Decisions / Revisit

- Launch channels (approved): in-app + email. Templates are code-managed in the Communication domain for the current mapped events.
- Deferred to `context/revisits-note/visit-004.md`: push provider selection, server-side push credentials/dispatch, and mobile device-token register/rotate/unregister API/contract.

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
