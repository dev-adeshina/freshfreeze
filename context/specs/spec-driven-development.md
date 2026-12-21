# FRESH FREEZE — Spec-Driven Development Rules

## Purpose

Build FRESH FREEZE through small, verifiable units. Use the unit specifications in `units/` as the implementation contract. The project is a startup application maintained initially by a solo developer; prefer the simplest solution that preserves the approved business rules.

## Overall Approach

1. Read the relevant project documents before implementing a unit: `project-overview.md`, `architecture.md`, `code-standards.md`, `ai-workflow-rules.md`, `ui-context.md` and `progress-tracker.md`.
2. Execute units in the order shown in `unit-index.md`.
3. Follow a spec-driven, incremental workflow: inspect, plan the smallest change, implement, verify, document and stop.
4. Deliver one visible result per unit and stay within that unit's stated system boundary.
5. Use mock data until the unit explicitly requires a real backend capability.
6. Introduce packages, services, infrastructure and abstractions just in time. Do not install or build future dependencies early.
7. Merge tasks only when they form one inseparable visible result and share one system boundary. Do not merge separate units merely to reduce file count.
8. Do not begin a unit while any hard dependency is incomplete.

## Scoping Rules

- Implement only the unit's Objective and Scope.
- Treat Explicit Exclusions as prohibitions for that unit.
- Do not make speculative improvements, refactors, styling changes or schema changes outside the unit.
- Do not create placeholder modules for future units unless the current unit explicitly requires a stable extension point.
- Do not introduce microservices, multiple warehouses, rider applications, subscriptions, AI features or enterprise infrastructure; they are outside the approved MVP.
- Do not change business invariants without an explicit project decision and documentation update.

## Split Work Further When

Split a unit into smaller implementation steps before coding when any of the following is true:

- It contains more than one independently demonstrable result.
- It crosses unrelated system boundaries.
- It requires a decision that is not yet available.
- It introduces a risky migration or external integration that can be verified separately.
- It is too large to implement and verify safely in one focused development session.

A sub-step must still produce a reviewable result or be inseparable from the adjacent step. Keep the parent unit open until every sub-step passes the parent's acceptance criteria. Do not renumber units without updating the index and all dependency references.

## Missing or Ambiguous Requirements

1. Search the project documents and previous approved decisions before asking for clarification.
2. Do not invent business rules, fees, thresholds, legal copy, credentials, provider behaviour or data-retention requirements.
3. If ambiguity blocks correctness, stop the affected implementation and record one precise decision request in the unit file.
4. If the ambiguity does not block a safe visible result, implement only the unambiguous portion and mark the uncertain portion as deferred.
5. Distinguish confirmed decisions, assumptions and recommendations in documentation.
6. Never silently resolve conflicting documents. Identify the conflict and request an explicit decision.

## Protected Files and Generated Components

- Do not edit generated, vendor-owned or generated UI-library component files directly.
- Do not modify dependency source under `vendor/`, `node_modules/`, generated API clients, compiled bundles, lockfiles or build output except when the unit explicitly requires a dependency change and the change is reviewed.
- Extend generated UI components through supported wrappers, composition, configuration or project-owned adapters.
- Do not overwrite `.env` files, credentials, signing keys or production configuration.
- Do not modify existing project documentation outside the relevant sections unless the unit requires it.
- When the repository identifies additional generated/protected paths, add them to this rule before editing them.

## Documentation Synchronization

- Update `progress-tracker.md` after every completed unit.
- Update `architecture.md` when an approved technology, system boundary, storage, integration or deployment decision changes.
- Update `code-standards.md` only when a coding convention is deliberately approved or refined.
- Update `ui-context.md` when an approved token, component convention or visual rule changes.
- Update `project-overview.md` when scope, business goals or user flows change.
- Update the current unit spec with accepted clarifications and final decisions; preserve the original requirement context where useful.
- Do not claim a feature is complete in documentation before its acceptance criteria pass.

## Required Verification Before Moving to the Next Unit

- [ ] The unit's visible result can be demonstrated.
- [ ] Every acceptance criterion has passed.
- [ ] Relevant unit, feature, API, UI or integration tests pass.
- [ ] Critical business invariants affected by the unit have regression coverage.
- [ ] Authorization and ownership checks are tested where applicable.
- [ ] No unrelated files, packages, domains or features were changed.
- [ ] No secrets, personal data or payment-sensitive information were added to logs or source control.
- [ ] Database migrations work on a clean test database when applicable.
- [ ] Documentation and `progress-tracker.md` reflect the verified implementation.
- [ ] Open questions, risks and deferred work are recorded.

## Required Completion Report

For each unit, report:

1. Unit number and name.
2. Visible result delivered.
3. Files/modules changed.
4. Dependencies added and why, or “none”.
5. Tests and verification performed, with results.
6. Acceptance criteria not met, if any.
7. Decisions, risks or blockers remaining.
8. Progress-tracker update.

Do not mark a unit complete or start its dependants when a required acceptance criterion is failing.
