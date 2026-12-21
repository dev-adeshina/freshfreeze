# Unit 025: Rider and Delivery Management

- **Status:** Not started
- **Build order:** 25 of 43
- **System boundary:** Delivery domain boundary
- **Visible result:** Administrators can maintain independent rider contact records, assign riders manually and update delivery progression.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Create external rider records with name, phone and any approved operational notes.
- Support active/inactive rider status.
- Allow authorized staff to assign a rider to a packed order.
- Record assignment history and estimated delivery details.
- Implement dispatched, on-the-way and delivered status updates.
- Build admin delivery queue and rider performance source records.

## 3. Dependencies

1. Unit 007: Identity and Access Management
2. Unit 016: Delivery Zone and Fee Management
3. Unit 022: Order Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Only packed/eligible orders can be assigned and dispatched.
- Rider assignment is manual.
- Rider is an external resource, not a staff login.
- Assignment changes are audited.
- Delivered status follows a valid delivery progression.

## 5. Explicit Exclusions

- Do not build rider application, GPS tracking, route optimization or automatic rider assignment.
- Do not expose unrelated customer records to riders.

## 6. Verification Checklist

- Test assignment eligibility, re-assignment history, state transitions and permissions.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm whether rider identity/phone alone is sufficient and what estimated delivery-time format is required.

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
