# Unit 042: Production Deployment

- **Status:** Not started
- **Build order:** 42 of 43
- **System boundary:** Deployment/infrastructure boundary
- **Visible result:** The application is deployed to the approved DigitalOcean VPS environment with HTTPS, database, queue workers and required services configured.
- **Unit type:** Verification / release

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Provision the approved VPS and runtime.
- Configure domain, DNS and TLS.
- Deploy Laravel app and frontend assets according to the selected frontend topology.
- Configure production MySQL, filesystem, environment secrets and permissions.
- Run migrations safely and seed only approved reference data.
- Deploy queue workers and Reverb if used in launch.
- Configure logs, backups, health checks and rollback procedure.

## 3. Dependencies

1. Unit 039: Application Security and Reliability Hardening
2. Unit 040: Automated Testing Suite
3. Unit 041: Background Processing and Monitoring

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Production app is reachable over HTTPS.
- Secrets are stored outside source control.
- Database backup and restore path is verified.
- Queue and Reverb services are supervised if enabled.
- Health checks pass and rollback/redeploy steps are documented.
- No debug mode or development credentials remain enabled.

## 5. Explicit Exclusions

- Do not introduce Kubernetes, microservices or multi-region deployment.
- Do not expose database/admin ports publicly without a justified secured configuration.

## 6. Verification Checklist

- Run production smoke tests.
- Verify SSL, health endpoint, queue, storage upload and backup.
- Verify logs and error monitoring.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm VPS size, domain/DNS access, database hosting choice, file storage destination and production environment secrets.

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
