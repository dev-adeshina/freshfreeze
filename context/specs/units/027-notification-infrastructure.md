# Unit 027: Notification Infrastructure

- **Status:** Not started
- **Build order:** 27 of 43
- **System boundary:** Notification domain boundary
- **Visible result:** The backend can create, queue, record and display notifications triggered by supported business events.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Define notification types and event-to-notification mapping.
- Persist in-app notification records and read state.
- Dispatch supported channels only after channel selection is approved.
- Queue outbound notification side effects.
- Record delivery/failure metadata where providers expose it.
- Provide customer/admin notification listing and mark-as-read endpoints.

## 3. Dependencies

1. Unit 006: Laravel Application Foundation
2. Unit 007: Identity and Access Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Notification failure does not roll back a completed order/payment/inventory transaction.
- Jobs are retry-safe and do not duplicate business actions.
- Users can access only their own notifications.
- Message templates/content are not hard-coded across unrelated domains.
- Delivery failures are observable.

## 5. Explicit Exclusions

- Do not assume all channels (push, WhatsApp, email, in-app) are required at launch.
- Do not implement WhatsApp provider integration itself.

## 6. Verification Checklist

- Test notification creation, ownership, retry behaviour and failure handling.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm launch channels, template administration and providers.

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
