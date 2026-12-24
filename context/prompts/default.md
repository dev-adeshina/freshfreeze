Read and follow `@AGENTS.md` as the project's permanent development instructions.

Read `@context/specs/units/036-application-security-and-reliability-hardening.md` as the authoritative specification for this task.

Before implementation:

1. Read `@context/ai-workflow-rules.md`.
2. Read only the relevant sections of the supporting project documentation required by this unit.
3. Check `@context/progress-tracker.md` to understand the current implementation status.
4. Check the existing codebase and Git working tree before making changes.
5. Confirm that the unit's dependencies have been completed.

Update `@context/progress-tracker.md` to mark this unit as IN PROGRESS.

Implementation rules:

- Implement exactly what the specification requires.
- Stay strictly within the scope of this unit.
- Follow the established architecture and coding standards.
- Do not introduce speculative features, unnecessary abstractions, dependencies or unrelated refactoring.
- Do not duplicate existing functionality.
- Do not modify files outside the unit's scope unless strictly necessary.
- Do not modify protected or generated files without explicit authorization.
- Do not silently make decisions when requirements are ambiguous or materially incomplete.
- Do not read unrelated project documentation or files unnecessarily.

Verification:

- Verify every acceptance criterion in the specification.
- Run the relevant tests, checks and build commands.
- Fix issues introduced by your implementation.
- Review the final Git diff.
- Confirm that no unrelated changes or sensitive files are included.

Upon successful completion:

1. Update `@context/progress-tracker.md` to mark the unit as COMPLETE.
2. Update relevant documentation if the implementation changes an approved architectural or technical decision.
3. Create a descriptive Git commit.
4. Push the commit to the current working branch.
5. Report a concise summary of the implementation, verification results, commit hash and push status.

Do not mark the unit COMPLETE, commit or push if its acceptance criteria have not been satisfied.

Do not overwrite existing user changes, amend unrelated commits, force-push or expose secrets.

Return a concise completion report. Do not reproduce project documentation or provide unnecessary implementation narration.