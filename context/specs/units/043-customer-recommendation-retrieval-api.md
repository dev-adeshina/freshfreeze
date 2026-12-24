# Unit 043: Customer Recommendation Retrieval API

- **Status:** Not started
- **Build order:** 43 of 48
- **System boundary:** Laravel versioned API / Catalog read boundary with Cart read integration
- **Visible result:** Web and mobile clients can retrieve eligible product recommendations and recommendations derived from the current cart through documented, versioned Laravel API endpoints.
- **Unit type:** Implementation

## 1. Objective

Expose recommendation data to customer clients through the central API. This unit provides read endpoints only; it does not implement web or mobile presentation and does not create a second pricing, inventory or cart calculation system.

Deliver the visible result within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

> **Repository boundary:** The Laravel application, integrated React customer frontend, admin experience, central database, business rules and versioned API belong to the main FRESH FREEZE monolith. NativePHP mobile implementation belongs to the separate mobile repository. This distinction must be respected by every unit.

## 2. Scope

- Unit 041: Product Recommendation Associations.
- Unit 009: Product Pricing Management.
- Unit 011: Inventory Reservation and Availability.
- Unit 013: Customer Catalogue Experience.
- Unit 014: Shopping Cart.
- Existing API foundation and authentication/guest-cart conventions.

## 3. Dependencies

1. Implement `GET /api/v1/products/{product}/recommendations` using existing API routing and response conventions.
2. Implement `GET /api/v1/cart/recommendations` using the current customer's cart or the established guest-cart identification mechanism.
3. Return active, eligible, published recommended products in configured order.
4. Return current display price and availability through existing Pricing, Catalog and Inventory services/resources; do not calculate them independently.
5. Limit customer-facing results to a maximum of four per placement for the initial release.
6. For cart recommendations, aggregate associations from cart products, deduplicate results and exclude products already represented in the cart.
7. Handle invalid, unpublished, inactive and unavailable products according to existing customer catalogue visibility rules.
8. Use existing product resource/serializer conventions and include variation summary or selection-required information only where supported by existing API patterns.
9. Document authentication, guest-cart requirements, validation, response envelope, status codes and error behaviour.
10. Ensure recommendation retrieval failure cannot block ordinary catalogue, cart or checkout endpoints.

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

- [ ] Units 041, 009, 011, 013, 014 and existing API conventions.

## 5. Explicit Exclusions

- Product recommendation endpoint returns only active and eligible recommendations.
- Cart recommendation endpoint derives results from the current cart, removes duplicates and excludes cart products.
- Both endpoints enforce the initial maximum of four results.
- Prices and availability come from existing authoritative services.
- Guest and authenticated cart access follows existing security rules.
- Response structures follow the existing API envelope and resource conventions.
- Invalid product/cart identifiers produce established error responses.
- API failures do not mutate cart contents or product records.

## 6. Verification Checklist

- [ ] Admin CRUD endpoints (Unit 042 owns admin management).
- [ ] Frontend components and mobile screens.
- [ ] Add-to-cart mutation or checkout changes.
- [ ] Recommendation attribution analytics beyond existing supported instrumentation.

Before marking this unit complete:
- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run relevant automated tests and record results.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update the project progress tracker with status, completion date and evidence.
- [ ] Record unresolved issues as blockers or decisions; do not silently guess.

## 7. Decisions to Confirm

- Feature-test both endpoints for authenticated and guest scenarios supported by the project.
- Test ordering, active filtering, publication eligibility, deduplication and cart exclusion.
- Test current price/availability sourcing and variation metadata.
- Test empty results and invalid identifiers.
- Test that endpoint failure does not alter cart state.
- Run API, catalogue, pricing, inventory and cart regression tests.

Resolve only decisions that block this unit. Preserve approved business invariants. Where a decision remains open, document the assumption and obtain approval before implementation if it affects data integrity, security, purchasing or architecture.

['Confirm the exact API response envelope and resource fields from existing endpoints.', 'Confirm guest-cart token/header/session conventions.', 'Confirm the existing definition of customer-visible availability, including preorder rules.', 'Confirm whether product recommendation retrieval should include out-of-stock products as visibly unavailable or omit them; follow existing catalogue conventions.']
