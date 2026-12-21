# Unit 016: Delivery Zone and Fee Management

- **Status:** Not started
- **Build order:** 16 of 43
- **System boundary:** Delivery configuration boundary
- **Visible result:** Administrators can configure Ibadan delivery zones, fees and available delivery windows, and checkout can calculate the applicable fee.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Create delivery-zone records for initial Ibadan areas.
- Configure delivery fees per zone within the approved fee policy.
- Represent standard/express or ASAP/evening/tomorrow options only as approved.
- Validate delivery address zone selection.
- Expose zone and fee information to checkout.

## 3. Dependencies

1. Unit 006: Laravel Application Foundation
2. Unit 007: Identity and Access Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Only active zones can be selected.
- A checkout address must map to an active supported zone.
- Delivery fee is calculated by the server from current configuration.
- Changing a fee does not rewrite historical order delivery fees.
- Initial configured zones include Bodija, Mokola, Ring Road, Challenge, Oluyole, Akobo, Moniya and Ojoo when confirmed by the business.

## 5. Explicit Exclusions

- Do not implement route optimization, live maps or rider auto-assignment.
- Do not hard-code fees in frontend code.

## 6. Verification Checklist

- Test each configured zone, inactive zones and fee snapshots.
- Verify admin-only configuration access.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm exact fee per zone, delivery windows, standard/express availability and zone/address validation approach.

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
