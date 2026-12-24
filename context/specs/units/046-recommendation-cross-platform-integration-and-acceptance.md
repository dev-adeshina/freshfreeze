# Unit 048: Recommendation Cross-Platform Integration and Acceptance

- **Status:** Not started
- **Build order:** 48 of 48
- **System boundary:** Main Laravel monolith integration boundary with separate NativePHP release-evidence gate
- **Visible result:** A completed verification report demonstrates that recommendation management, API retrieval, React product detail/cart experiences and the separately implemented NativePHP product detail/cart experiences conform to the same approved business rules and API contract.
- **Unit type:** Verification / integration

## 1. Objective

Verify the end-to-end recommendation feature across the Laravel monolith, integrated React web application and separate NativePHP mobile repository. This is a verification and release-evidence unit, not an opportunity to add new functionality.

Deliver the visible result within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

> **Repository boundary:** The Laravel application, integrated React customer frontend, admin experience, central database, business rules and versioned API belong to the main FRESH FREEZE monolith. NativePHP mobile implementation belongs to the separate mobile repository. This distinction must be respected by every unit.

## 2. Scope

- Verify administrator creates, orders, activates, deactivates and removes recommendation associations.
- Verify public product and cart recommendation API contracts, including filtering, ordering, limits, current price and availability.
- Verify web product detail and cart customer journeys.
- Review mobile repository test/build evidence for product detail and cart recommendation journeys; do not implement mobile code in the monolith.
- Verify both clients use the same Laravel API contract and existing cart operations.
- Verify recommendation failures do not block normal browsing, cart editing or checkout.
- Verify independent purchasing, product deletion protection, cart snapshots and historical order invariants.
- Record test results, defects, accepted limitations, API contract version and cross-repository release evidence.

## 3. Dependencies

1. Units 041–045 in the main monolith.
2. Units 046–047 in the separate NativePHP mobile repository.
3. Existing Units 008, 009, 011, 013, 014 and 037 relevant regression suites.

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

- [ ] All recommendation acceptance criteria from Units 041–047 are verified or explicitly recorded as blocked.
- [ ] Web and mobile use the same API contract and authoritative server-side pricing, inventory and cart validation.
- [ ] No recommendation action changes product purchasability or historical order snapshots.
- [ ] No critical regression exists in catalogue, pricing, inventory, cart or checkout.
- [ ] Mobile release evidence is supplied by the separate mobile repository.
- [ ] Unresolved defects and release blockers are recorded; no failed invariant test is silently waived.

## 5. Explicit Exclusions

- New recommendation functionality.
- Advanced recommendation analytics or AI.
- Production deployment or release activation outside the existing release process.

## 6. Verification Checklist

- [ ] Run relevant backend, API, React and regression suites.
- [ ] Review mobile repository's corresponding test/build report.
- [ ] Execute end-to-end web recommendation scenarios.
- [ ] Review mobile end-to-end evidence.
- [ ] Verify product independence, current pricing/availability and cart/order invariants.
- [ ] Publish a final verification report with blockers and sign-off.

Before marking this unit complete:
- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run relevant automated tests and record results.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update the project progress tracker with status, completion date and evidence.
- [ ] Record unresolved issues as blockers or decisions; do not silently guess.

## 7. Decisions to Confirm

- Confirm business acceptance owner and required mobile device/platform matrix.
- Confirm whether basic recommendation event tracking is included in this release or deferred.
- Confirm the release gate requires a successful mobile build on all currently supported platforms.

Resolve only decisions that block this unit. Preserve approved business invariants. Where a decision remains open, document the assumption and obtain approval before implementation if it affects data integrity, security, purchasing or architecture.

## 8. Agent Execution Rules
- This unit belongs to the authoritative Laravel monolith repository.
- Read `AGENTS.md`, `project-overview.md`, `architecture.md`, `ai-workflow-rules.md`, `code-standards.md` and `ui-context.md` where available and relevant.
- The Laravel application owns the authoritative database, business rules and versioned API.
- The React customer frontend and admin dashboard are integrated into this repository.
- NativePHP mobile implementation belongs to its separate repository. Do not create mobile screens, runtime code or mobile-specific packages here.
- Use the existing API versioning, response envelopes, authorization, validation, domain services and error conventions.
- Inspect existing code before creating or modifying files.
- Work on this unit only. Do not start a dependent unit in the same change set.
- Do not alter unrelated domains or introduce new infrastructure.
- Report changed files, visible result, tests run, test results, regressions and unresolved decisions.

