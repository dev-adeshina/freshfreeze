# Unit 003: Customer Web Application Foundation

- **Status:** Not started
- **Build order:** 3 of 43
- **System boundary:** Customer web application boundary
- **Visible result:** A runnable React customer web application with route structure, public/customer layouts and placeholder pages wired to the UI system.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Create customer web app entry point and route organization.
- Implement public marketing layout and customer shopping/account layout.
- Add routes for home, catalogue, product detail, cart, checkout, orders, tracking, profile, about and contact.
- Add responsive header/footer and customer navigation.
- Add mock-data adapters/placeholders so pages render without backend APIs.

## 3. Dependencies

1. Unit 001: Overall UI Prototype
2. Unit 002: UI Component System

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Application starts locally and all defined customer routes render.
- Unknown routes show a not-found state.
- Shared components and design tokens are used.
- Layouts work at mobile, tablet and desktop widths.
- No production API assumptions are hard-coded.

## 5. Explicit Exclusions

- Do not implement server authentication or live API calls.
- Do not implement admin screens in the customer app.
- Do not install state-management/data-fetching packages unless the foundation requires them and the choice is recorded.

## 6. Verification Checklist

- Run the app and navigate every route.
- Check responsive breakpoints.
- Verify no console errors on primary pages.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm whether React is a separate SPA or integrated into the Laravel repository and finalize routing/deployment approach.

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
