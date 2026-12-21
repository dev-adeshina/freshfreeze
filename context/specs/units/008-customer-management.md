# Unit 008: Customer Management

- **Status:** Not started
- **Build order:** 8 of 43
- **System boundary:** Customer domain boundary
- **Visible result:** Customers can create/manage their profile and saved delivery addresses through authorized APIs and the customer interface.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement customer profile fields approved for collection.
- Implement customer contact detail management and verification state where applicable.
- Implement saved delivery addresses and default-address selection.
- Enforce address/profile ownership.
- Expose customer profile and address endpoints/resources.

## 3. Dependencies

1. Unit 006: Laravel Application Foundation
2. Unit 007: Identity and Access Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- An authenticated customer can create, view, update and delete only their own permitted address records.
- A customer cannot access another customer profile/address by changing an identifier.
- Validation rejects incomplete or malformed required address data.
- Address data can be used by checkout without relying on client-submitted ownership IDs.

## 5. Explicit Exclusions

- Do not build customer analytics, loyalty or referral features here.
- Do not store unnecessary sensitive personal data.

## 6. Verification Checklist

- Run API ownership/validation tests.
- Test address CRUD and default-address behaviour.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm mandatory customer fields and whether email is required or optional.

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
