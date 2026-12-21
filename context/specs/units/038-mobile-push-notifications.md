# Unit 038: Mobile Push Notifications

- **Status:** Not started
- **Build order:** 38 of 43
- **System boundary:** Mobile push delivery boundary
- **Visible result:** Registered customer devices receive approved push notifications for order/payment/delivery updates.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Integrate the selected push provider/platform services.
- Register/unregister device tokens.
- Associate device tokens with authenticated customers.
- Send approved order/payment/delivery notifications.
- Handle token rotation, invalid tokens and user notification preferences.

## 3. Dependencies

1. Unit 027: Notification Infrastructure
2. Unit 037: NativePHP API Integration

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- A user receives notifications only for their own relevant events.
- Invalid/stale tokens are handled and removed safely.
- Push failure does not affect order/payment state.
- Notification content avoids sensitive personal/payment details.

## 5. Explicit Exclusions

- Do not implement marketing campaigns or geofenced notifications.
- Do not add push provider before platform requirements are confirmed.

## 6. Verification Checklist

- Test registration, token refresh, logout cleanup and event delivery in test environments.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Select push service and confirm platform accounts/certificates/keys.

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
