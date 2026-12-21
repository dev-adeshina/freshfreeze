# Unit 028: Laravel Reverb Integration

- **Status:** Not started
- **Build order:** 28 of 43
- **System boundary:** Real-time event delivery boundary
- **Visible result:** Selected customer/admin screens receive backend order and operational updates over authenticated Reverb channels.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Install/configure Reverb only when this unit begins.
- Define authenticated private channels and authorization.
- Broadcast selected order status, rider assignment and admin notification events.
- Subscribe customer and admin web clients to permitted channels.
- Refresh authoritative data from API after receiving an event where needed.

## 3. Dependencies

1. Unit 022: Order Management
2. Unit 026: Customer Order Tracking
3. Unit 027: Notification Infrastructure

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Users can subscribe only to channels they are authorized to access.
- Events contain minimal safe data and no payment secrets.
- Broadcast failure does not block persisted business state changes.
- UI can recover by refetching API state after reconnect.
- Reverb is not treated as the source of truth.

## 5. Explicit Exclusions

- Do not broadcast all database changes.
- Do not implement GPS tracking or WhatsApp conversation streaming unless separately approved.

## 6. Verification Checklist

- Test private channel authorization, event payloads, reconnect/refetch and unauthorized subscription.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm deployment topology and public/private event requirements.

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
