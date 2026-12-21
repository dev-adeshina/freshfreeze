# Unit 009: Product Catalogue Management

- **Status:** Not started
- **Build order:** 9 of 43
- **System boundary:** Catalog domain boundary
- **Visible result:** Administrators can maintain products, categories, cuts/variations and customer-facing product details.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement categories and products.
- Implement product variations/cuts for beef, chicken, turkey and fish.
- Represent storage condition separately from freshness/quality claims.
- Implement product description, sale status and pre-order eligibility flags where approved.
- Store media references and product display metadata.
- Build admin create/edit/list/detail flows and customer catalogue read APIs.

## 3. Dependencies

1. Unit 006: Laravel Application Foundation
2. Unit 007: Identity and Access Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Admin users with catalog permissions can create, update, publish and unpublish products.
- Customers can only see published products.
- Variations belong to the correct product and expose their sale unit/quantity rules.
- Frozen/chilled/storage condition is not treated as proof of freshness.
- Product records refer to media through storage keys/URLs, not binary database fields.

## 5. Explicit Exclusions

- Do not calculate live stock balances or implement pricing history here.
- Do not invent product claims such as slaughtered today or temperature verified without source data.

## 6. Verification Checklist

- Test product CRUD permissions and public filtering.
- Validate category/variation relationships.
- Check media reference handling.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm exact product attributes, storage-condition choices and whether product-level pre-order eligibility is needed.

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
