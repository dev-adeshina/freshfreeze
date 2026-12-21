# Unit 006: Laravel Application Foundation

- **Status:** Not started
- **Build order:** 6 of 43
- **System boundary:** Laravel backend foundation boundary
- **Visible result:** A bootable Laravel application with a tested MySQL connection, versioned API skeleton and domain-oriented folder structure.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Create/prepare the Laravel application using a supported PHP/Laravel pairing.
- Configure local and test environments safely.
- Establish /api/v1 route grouping and API response/error conventions.
- Create the agreed app/Domains structure and route/controller/request/resource conventions.
- Configure database connectivity, health endpoint, logging and exception rendering.
- Add only the minimum packages required for this foundation.

## 3. Dependencies

1. No prerequisites.

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Application boots in local/test environments.
- MySQL migrations can run against a clean database.
- GET /api/v1/health (or approved equivalent) returns a predictable response.
- API validation and exception responses follow one documented format.
- Secrets are loaded from environment configuration and not committed.
- Domain folders exist without speculative empty frameworks.

## 5. Explicit Exclusions

- Do not create all domain tables or business services in this unit.
- Do not install Redis, Reverb, payment SDKs, WhatsApp SDKs or queue infrastructure before their units require them.
- Do not introduce microservices or package-per-domain architecture.

## 6. Verification Checklist

- Run automated smoke test and database connection check.
- Run migrations on a clean test database.
- Verify secrets are absent from version control.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm PHP/Laravel versions and local environment; select deployment-compatible versions.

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
