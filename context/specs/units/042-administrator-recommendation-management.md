# Unit 042: Administrator Recommendation Management

- **Status:** Not started
- **Build order:** 42 of 48
- **System boundary:** Integrated Laravel admin dashboard and Catalog application boundary
- **Visible result:** Authorized administrators can manage recommendations from an existing product's administration screen, using the Catalog-owned association operations delivered in Unit 041.
- **Unit type:** Implementation

## 1. Objective

Provide the administrative workflow for configuring which products recommend other products. Administrators must be able to manage relationships without changing catalogue product records or using developer intervention.

Deliver the visible result within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

> **Repository boundary:** The Laravel application, integrated React customer frontend, admin experience, central database, business rules and versioned API belong to the main FRESH FREEZE monolith. NativePHP mobile implementation belongs to the separate mobile repository. This distinction must be respected by every unit.

## 2. Scope

- Unit 041: Product Recommendation Associations.
- Unit 005: Administrative Dashboard Foundation.
- Unit 008: Product Catalogue Management.
- Unit 006: Identity and Access Management and Unit 034: Staff Management and Administrative Audit.

## 3. Dependencies

1. Add a Recommendations section to the existing product administration experience.
2. Allow an authorized administrator to search/select an existing recommended product.
3. Allow administrators to create, view, reorder, activate, deactivate and remove associations.
4. Display useful product identity information such as name, image and current status without duplicating product editing.
5. Prevent self-recommendation and duplicate associations with clear validation feedback.
6. Use existing admin routes, controllers/actions, policies, form components, notifications and audit conventions.
7. Ensure the association being edited or removed belongs to the base product in the route.
8. Provide empty, loading, validation-error and success states.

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
- Inspect and understand existing implementations before making changes.
- Reuse existing components, layouts, design tokens, utilities, configurations and architectural decisions.
- Extend existing functionality through composition, additional modules or compatible integrations.
- Make the smallest change necessary when an existing implementation needs modification.
- Do not introduce parallel implementations of existing functionality.

### 3. Baseline Verification
Before implementation:
- Run the existing application and relevant test suite.
- Identify the visible results delivered by completed dependencies.
- Verify their primary functionality.
- Record relevant routes, components, services, models, migrations and configurations.
- Identify files expected to be created or extended.
- Record pre-existing failures before making changes.

### 4. Regression Protection
After implementation:
- Re-run baseline verification.
- Confirm dependency deliverables remain functional.
- Confirm existing pages, routes, components, APIs and interactions have not regressed.
- Investigate and resolve regressions introduced by this unit.

### 5. Modification Approval
If implementation requires changing or replacing a completed deliverable:
- Explain why the change is necessary.
- Identify affected units and files.
- Explain the impact and propose the smallest compatible change.
- Obtain approval before destructive, architectural or breaking changes.

### 6. Completion Requirement
The unit is not complete merely because its own acceptance criteria pass. It must also demonstrate that previously completed dependencies remain intact and functional.

**Core rule: Add to the existing project without destroying, weakening or unnecessarily reconstructing earlier work.**


## 4. Acceptance Criteria

- [ ] Units 041, 005, 006, 008 and 034.

## 5. Explicit Exclusions

- Authorized administrators can view and manage associations from the existing product admin context.
- Unauthorized staff cannot access management actions.
- Product search/select reuses existing catalogue search and does not create products.
- Administrators can change display order and activation state.
- Duplicate and self-association attempts are rejected clearly.
- Removing an association does not delete or modify either product.
- Admin UI remains consistent with the existing dashboard design system and responsive behaviour.
- Audit events use existing conventions.

## 6. Verification Checklist

- [ ] Customer-facing recommendation display.
- [ ] Public recommendation retrieval endpoints (Unit 043).
- [ ] Mobile app screens.
- [ ] Standalone recommendation administration application.

Before marking this unit complete:
- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run relevant automated tests and record results.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update the project progress tracker with status, completion date and evidence.
- [ ] Record unresolved issues as blockers or decisions; do not silently guess.

## 7. Decisions to Confirm

- Test permission enforcement for every management action.
- Test create, list, reorder, activate, deactivate and delete workflows.
- Test validation and stale/deleted product handling.
- Verify keyboard, responsive and loading/error states using existing UI standards.
- Run admin and catalogue regression tests.

Resolve only decisions that block this unit. Preserve approved business invariants. Where a decision remains open, document the assumption and obtain approval before implementation if it affects data integrity, security, purchasing or architecture.

['Confirm exact permission identifiers using existing authorization conventions.', 'Confirm whether the admin UI uses server-rendered, React or hybrid patterns by inspecting the current implementation; do not assume.', 'Confirm whether existing admin product search supports remote selection.']
