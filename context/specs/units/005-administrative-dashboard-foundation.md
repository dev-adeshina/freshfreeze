# Unit 005: Administrative Dashboard Foundation

- **Status:** Not started
- **Build order:** 5 of 40
- **System boundary:** Administrative interface within the Laravel monolith
- **Visible result:** A runnable admin interface shell with navigation, page layout and placeholder management pages.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.


> **Repository boundary:** This specification belongs to the main FRESH FREEZE Laravel monolith repository. The Laravel application, integrated React frontend, admin experience, central database, business rules and versioned API remain within this repository. NativePHP mobile implementation belongs to the separate mobile repository. WhatsApp is an integration channel connected to this monolith, not a second backend.

## 2. Scope

- Inspect the existing project architecture and the implementations delivered by Units 001, 002 and 003.

- Establish the admin interface within the same Laravel monolith and integrated React frontend architecture, without disrupting the customer-facing experience.

- Implement admin sign-in presentation using existing UI components without connecting real authentication.

- Build the admin sidebar, header, breadcrumbs, account menu and content shell using the existing UI component system.

- Create placeholder admin routes for dashboard, products, inventory, orders, fulfilment, delivery, payments, customers, staff and reports.

- Create reusable admin-specific table, filter, form and detail-page patterns by composing existing shared UI components.

- Reuse existing design tokens, typography, spacing, colours and component conventions.

- Keep admin layouts, navigation and page organization separate from customer-facing layouts.

- Ensure the admin interface and customer application can coexist without routing or styling conflicts.

## Implementation Boundary

Unit 004 establishes the administrative interface foundation.

It does not authorize rebuilding the customer application, replacing the shared UI component system or restructuring previously completed units.

Admin-specific components may be introduced where necessary, but they must extend and reuse the existing UI system rather than create a competing design system.

All changes must remain compatible with the existing project architecture.

Do not implement actual administrative business operations in this unit.

## 3. Dependencies

1. Unit 001: Overall UI Prototype
2. Unit 002: UI Component System
3. Unit 003: Laravel Application Foundation
4. Unit 004: Customer Web Application Foundation

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## Completed Unit Protection and Incremental Implementation

All previously completed units are established project deliverables. Their implementation, functionality, visual results, architecture and approved decisions must be preserved.

### 1. Protect Completed Work

- Treat every completed dependency as an existing, working part of the project.
- Do not replace, recreate, reset, overwrite or remove previously implemented functionality.
- Do not rebuild components, layouts, pages, routes, styles or infrastructure already delivered by completed units.
- Do not replace an existing application entry point, build configuration, routing system or component architecture without explicit approval.
- Do not modify files belonging to completed units unless the current unit genuinely requires an extension or integration change.
- Preserve existing functionality, styling, responsive behaviour, interactions and component contracts.

### 2. Extend, Do Not Rebuild

- Implement the current unit as an incremental addition to the existing project.
- Inspect and understand existing implementations before making changes.
- Reuse existing components, layouts, design tokens, utilities, configurations and architectural decisions.
- Extend existing functionality through composition, additional modules or compatible integrations.
- When an existing implementation needs modification, make the smallest change necessary.
- Do not introduce parallel implementations of functionality that already exists.

### 3. Baseline Verification

Before implementation:

- Run the existing application.
- Identify the visible results delivered by completed dependencies.
- Verify that their primary functionality still works.
- Record the relevant existing routes, components, layouts and configurations.
- Identify the files that the current unit is expected to create or extend.
- Record any pre-existing failures before making changes.

### 4. Regression Protection

After implementation:

- Re-run the baseline verification.
- Confirm that all previously completed dependency deliverables remain functional.
- Confirm that existing pages, routes, components and interactions have not regressed.
- Verify that existing responsive behaviour and design consistency are preserved.
- Investigate and resolve regressions introduced by the current unit before marking it complete.

### 5. Modification Approval

If implementation requires changing or replacing an existing completed deliverable:

- Explain why the change is necessary.
- Identify the affected unit and files.
- Explain the expected impact on existing functionality.
- Propose the smallest compatible change.
- Obtain approval before making destructive, architectural or breaking changes.

Do not silently modify an approved implementation decision.

### 6. Completion Requirement

The current unit is not complete merely because its own acceptance criteria pass.

It must also demonstrate that previously completed dependencies remain intact and functional.

**Core rule: Every new unit must add to the existing project without destroying, weakening or unnecessarily reconstructing the work delivered by earlier units.**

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

- Keep the admin interface inside the Laravel monolith and use the integrated React frontend architecture; do not create a separate admin application or independent deployment. Confirm route/layout boundaries and authorization requirements.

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
