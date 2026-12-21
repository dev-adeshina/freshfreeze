# Unit 004: Customer Web Application Foundation

- **Status:** Not started
- **Build order:** 4 of 40
- **System boundary:** Customer-facing React frontend within the Laravel monolith
- **Visible result:** A runnable customer-facing React frontend with route structure, public/customer layouts and placeholder pages wired to the UI system.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.


> **Repository boundary:** This specification belongs to the main FRESH FREEZE Laravel monolith repository. The Laravel application, integrated React frontend, admin experience, central database, business rules and versioned API remain within this repository. NativePHP mobile implementation belongs to the separate mobile repository. WhatsApp is an integration channel connected to this monolith, not a second backend.

## 2. Scope

- Inspect the existing implementations from Units 001 and 002 before making changes.

- Establish the customer-facing React frontend entry point and route organization as an integrated part of the existing Laravel monolith. Do not create or deploy a separate web application.

- Integrate the existing public marketing experience into the customer application.

- Integrate the existing customer shopping and account experience.

- Add or organize routes for home, catalogue, product detail, cart, checkout, orders, tracking, profile, about and contact.

- Reuse and extend existing public marketing and customer shopping/account layouts.

- Reuse existing responsive headers, footers, navigation and UI components.

- Connect existing prototype pages and interactions to the application routing structure.

- Add mock-data adapters or placeholders only where necessary to make pages render without backend APIs.

- Preserve existing visual styling, design tokens, component variants, interactions and responsive behaviour.


Implementation Boundary

- This is an integration and application-foundation unit, not a redesign or reconstruction unit.

- Where Unit 001 already provides a page, layout or interaction, integrate and reuse it.

- Where Unit 002 already provides a component, consume it rather than creating another version.

Create new functionality only where a genuine gap exists within this unit's scope.


## 3. Dependencies

1. Unit 001: Overall UI Prototype
2. Unit 002: UI Component System
3. Unit 003: Laravel Application Foundation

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

- Follow the approved Laravel-monolith architecture: React is integrated into the Laravel repository and is not an independently deployed web application. Confirm only concrete Laravel/React integration and routing details that remain undecided.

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
