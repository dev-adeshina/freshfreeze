# Unit 041: Product Recommendation Associations

- **Status:** Not started
- **Build order:** 41 of 48
- **System boundary:** Catalog domain / data and application-service boundary
- **Visible result:** Authorized application services can create, order, activate, deactivate and remove one-directional product recommendation associations without changing either product's independent catalogue or purchasing status.
- **Unit type:** Implementation

## 1. Objective

Establish the Catalog-owned recommendation relationship as a small extension to the existing product catalogue. This unit creates the persistence model, constraints and domain-level operations that later administrator and customer-facing units will consume.

Deliver the visible result within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

> **Repository boundary:** The Laravel application, integrated React customer frontend, admin experience, central database, business rules and versioned API belong to the main FRESH FREEZE monolith. NativePHP mobile implementation belongs to the separate mobile repository. This distinction must be respected by every unit.

## 2. Scope

- Inspect existing Unit 008 Catalogue implementation and its product/category/variation model.
- Inspect the architecture baseline and existing migration, model, service, policy and audit conventions.
- Inspect existing Units 009 Pricing, 010 Stock Management and 011 Inventory Availability to preserve ownership boundaries.

## 3. Dependencies

1. Add a `product_recommendations` persistence structure using existing database conventions.
2. Represent a one-directional association from `base_product_id` to `recommended_product_id`.
3. Include ordering (`sort_order`), activation (`is_active`) and timestamps.
4. Enforce unique base/recommended product pairs and valid foreign keys.
5. Prevent self-recommendations through application validation and, where supported consistently, a database constraint.
6. Ensure deleting an association cannot delete either product; choose restrictive or controlled foreign-key behaviour consistent with existing product deletion rules.
7. Provide Catalog-owned operations for listing, creating, reordering, activating, deactivating and deleting associations.
8. Ensure association operations do not mutate product publication, category, price, variation, inventory or purchasability.
9. Apply existing authorization and audit conventions at the appropriate application boundary.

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

- [ ] Units 008, 034 and the existing architecture/database conventions.

## 5. Explicit Exclusions

- Migration and model follow existing repository conventions.
- Duplicate associations are rejected safely, including concurrent attempts.
- A product cannot recommend itself.
- Associations are directional; creating A → B does not create B → A.
- Deleting an association leaves both products unchanged.
- Deleting or attempting to delete a referenced product follows the existing product deletion policy and never deletes the other product.
- Association ordering and active status persist correctly.
- No `is_add_on` field or separate add-on catalogue is introduced.
- Catalog remains the owner; no new microservice or infrastructure is introduced.

## 6. Verification Checklist

- [ ] Administrator UI.
- [ ] Public recommendation API and cart recommendation aggregation.
- [ ] React customer display.
- [ ] NativePHP mobile implementation.
- [ ] AI recommendations, bundle pricing and advanced analytics.

Before marking this unit complete:
- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run relevant automated tests and record results.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update the project progress tracker with status, completion date and evidence.
- [ ] Record unresolved issues as blockers or decisions; do not silently guess.

## 7. Decisions to Confirm

- Inspect schema/model and migration diff.
- Test creation, duplicate prevention, self-link prevention and directional behaviour.
- Test activation, deactivation, ordering and deletion.
- Test product deletion constraints and independent product purchasing.
- Run relevant existing Catalog tests and regression checks.

Resolve only decisions that block this unit. Preserve approved business invariants. Where a decision remains open, document the assumption and obtain approval before implementation if it affects data integrity, security, purchasing or architecture.

['Confirm the exact product deletion/soft-delete policy before finalizing foreign-key behaviour.', 'Confirm whether the repository uses UUIDs or integer keys and follow the existing convention.', 'Confirm the established audit mechanism; do not create a parallel audit system.']
