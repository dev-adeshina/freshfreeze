# Unit 014: Customer Catalogue Experience

- **Status:** Not started
- **Build order:** 14 of 43
- **System boundary:** Customer web catalogue UI boundary
- **Visible result:** The customer web catalogue is connected to live product and price APIs and supports discovery through product detail.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Replace prototype mock catalogue data with API data.
- Implement home product sections, categories and product listings.
- Implement search and category filters.
- Implement product detail, cut/variation and weight/package selection.
- Display current price and availability/pre-order state.
- Display storage/freshness claims only where supplied by verified product/batch data.

## 3. Dependencies

1. Unit 003: Customer Web Application Foundation
2. Unit 009: Product Catalogue Management
3. Unit 010: Product Pricing Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Published products render from the backend.
- Search/filter results reflect backend data.
- Product detail shows the correct variation, unit and price.
- Unavailable products are clearly distinguished from pre-order-eligible products.
- Loading, empty and API-error states are handled.

## 5. Explicit Exclusions

- Do not implement cart persistence or checkout.
- Do not fabricate availability or freshness badges.

## 6. Verification Checklist

- Test product/category/search journeys against API fixtures.
- Test no-results, unavailable and API-failure states.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm final search behaviour and whether sorting/filter options beyond category are required.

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
