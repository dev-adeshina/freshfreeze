# Unit 004: Administrative Dashboard Foundation

- **Status:** Not started
- **Build order:** 4 of 43
- **System boundary:** Admin web interface boundary
- **Visible result:** A runnable admin interface shell with navigation, page layout and placeholder management pages.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement admin sign-in presentation without connecting real authentication.
- Build sidebar, header, breadcrumbs, account menu and content shell.
- Create placeholder routes for dashboard, products, inventory, orders, fulfilment, delivery, payments, customers, staff and reports.
- Create reusable admin table, filter, form and detail-page patterns using the UI component system.

## 3. Dependencies

1. Unit 001: Overall UI Prototype
2. Unit 002: UI Component System

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- All admin routes render within the admin shell.
- Navigation clearly separates operational areas.
- Tables/forms have loading, empty and error placeholders.
- Layout is usable on common desktop/tablet widths.
- No staff permissions are assumed or bypassed.

## 5. Explicit Exclusions

- Do not implement real staff authentication, authorization or business operations.
- Do not create a second design system.

## 6. Verification Checklist

- Navigate every admin route.
- Check layout at desktop and tablet sizes.
- Verify shared UI components are used.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Choose Laravel-rendered admin UI versus a separately mounted React admin interface before wiring backend routes.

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
