# Unit 045: Web Shopping Cart Recommendations

- **Status:** Not started
- **Build order:** 45 of 48
- **System boundary:** Integrated React customer frontend / Cart presentation and interaction boundary
- **Visible result:** Customers viewing the web shopping cart can discover complementary products derived from their current cart and deliberately add selected products using the existing cart flow.
- **Unit type:** Implementation

## 1. Objective

Add a contextual recommendation area to the existing web cart. Recommendations are suggestions only and must never alter cart contents unless the customer explicitly chooses an item.

Deliver the visible result within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

> **Repository boundary:** The Laravel application, integrated React customer frontend, admin experience, central database, business rules and versioned API belong to the main FRESH FREEZE monolith. NativePHP mobile implementation belongs to the separate mobile repository. This distinction must be respected by every unit.

## 2. Scope

- Unit 043: Customer Recommendation Retrieval API.
- Unit 014: Shopping Cart.
- Unit 044: Web Product Detail Recommendations (for shared components and interaction patterns).

## 3. Dependencies

1. Add a recommendation section to the existing cart page.
2. Retrieve recommendations from the cart recommendations API using existing cart identity/session conventions.
3. Display no more than four recommendations.
4. Deduplicate products and exclude products already in the cart; the API is authoritative, with defensive client handling if needed.
5. Allow customers to select a product, required variation and quantity before adding.
6. Use the existing cart add operation and refresh cart state after success.
7. Ensure cart quantity changes/removals cause recommendations to refresh when appropriate using existing data-fetching conventions.
8. Provide loading, empty, error, unavailable, success and failure states.
9. Ensure recommendation loading or failure never blocks cart editing, checkout eligibility checks or checkout navigation.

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

- [ ] Units 014, 043 and 044.

## 5. Explicit Exclusions

- Cart page displays up to four eligible recommendations derived from current cart contents.
- Products already in cart are not displayed as recommendations.
- Duplicate recommendations from multiple cart products appear only once.
- Customers explicitly select product, variation where required and quantity.
- Adding a recommendation creates a normal cart line through the existing cart operation.
- Removing or changing cart items does not create dependency-based removal of other lines.
- Recommendation API failure does not prevent normal cart and checkout use.
- Cart totals and checkout remain calculated by existing authoritative services.

## 6. Verification Checklist

- [ ] Changes to checkout or order pricing.
- [ ] Automatic product additions or quantity defaults.
- [ ] NativePHP mobile cart implementation.
- [ ] Bundle pricing or discounts.

Before marking this unit complete:
- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run relevant automated tests and record results.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update the project progress tracker with status, completion date and evidence.
- [ ] Record unresolved issues as blockers or decisions; do not silently guess.

## 7. Decisions to Confirm

- Test empty cart, populated cart, duplicate recommendation and already-in-cart exclusion.
- Test recommendation refresh after cart changes.
- Test variation and quantity selection.
- Test add-to-cart success and failure.
- Verify cart totals, checkout navigation and existing cart operations remain unchanged.
- Run cart and checkout frontend regression tests.

Resolve only decisions that block this unit. Preserve approved business invariants. Where a decision remains open, document the assumption and obtain approval before implementation if it affects data integrity, security, purchasing or architecture.

['Confirm whether recommendations should be hidden for an empty cart (recommended initial behaviour).', 'Confirm refresh/invalidation mechanism used by existing cart state management.']
