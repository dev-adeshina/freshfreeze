Read and follow `@AGENTS.md` as the project's permanent development instructions.

Read `@context/specs/units/046-recommendation-cross-platform-integration-and-acceptance.md` as the authoritative specification for this task.

Before implementation:

1. Read `@context/ai-workflow-rules.md`.
2. Read the relevant sections of `@context/extended-architecture.md` and `@context/extended-project-overview.md`.
3. Review the existing specifications that Unit 041 depends on, particularly the product catalogue and database architecture specifications.
4. Read `@context/progress-tracker.md` and check the status of Unit 041 and its dependencies.
5. Inspect the existing codebase, database schema, models, migrations, services and tests.
6. Check the Git working tree and identify any existing user changes.
7. Confirm that Unit 041 is the next eligible unit for implementation.

If a dependency is incomplete, a specification conflicts with the existing architecture, or a critical requirement is ambiguous, stop and report the issue before implementation.

Update `@context/progress-tracker.md` to mark Unit 041 as IN PROGRESS.

Implementation rules:

- Implement exactly what Unit 041 specifies.
- Follow the existing Laravel modular monolith architecture.
- Reuse existing product catalogue functionality.
- Do not introduce a separate add-on catalogue.
- Do not introduce an `is_add_on` product flag.
- Keep recommendation associations independent of product purchasing and availability.
- Do not duplicate existing pricing, inventory, cart or order functionality.
- Preserve existing application behaviour and historical order data.
- Do not implement functionality assigned to subsequent units.
- Do not modify unrelated files or introduce unnecessary dependencies.
- Do not silently make decisions that should be approved.

Verification:

1. Verify every acceptance criterion in Unit 041.
2. Run relevant migrations and database tests in the appropriate development/test environment.
3. Run relevant automated tests and checks.
4. Review the Git diff.
5. Confirm that no unrelated changes have been introduced.

Upon successful completion:

1. Update `@context/progress-tracker.md` to mark Unit 041 as COMPLETE.
2. Update relevant documentation if an approved technical decision has changed.
3. Create a descriptive Git commit.
4. Push to the current working branch, provided repository permissions and project workflow allow it.

Do not mark the unit COMPLETE, commit or push if its acceptance criteria remain unmet.

Do not overwrite existing user changes, amend unrelated commits, force-push or expose secrets.

Return a concise completion report containing:
- What was implemented.
- Files created or modified.
- Tests and checks performed.
- Acceptance criteria status.
- Commit hash and push status.
- Any outstanding issues.