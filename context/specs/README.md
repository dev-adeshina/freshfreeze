# FRESH FREEZE — Build Unit Specifications

This package contains the spec-driven build plan for FRESH FREEZE.

## Contents

- `spec-driven-development.md` — mandatory execution rules for the developer or AI coding agent.
- `unit-index.md` — ordered list of units, system boundaries, visible results and dependencies.
- `units/` — 43 individual Markdown specifications, one per build unit.

## How to Use

1. Keep this folder alongside the existing project documents: `project-overview.md`, `architecture.md`, `code-standards.md`, `ai-workflow-rules.md`, `ui-context.md` and `progress-tracker.md`.
2. Read `spec-driven-development.md` before assigning implementation work.
3. Use `unit-index.md` to select the next unit whose dependencies are complete.
4. Give the coding agent only the relevant unit spec and the required project context.
5. Verify the unit against its Acceptance Criteria and Verification Checklist.
6. Update `progress-tracker.md` before moving to a dependent unit.

## Important

Unit 001 is the overall UI prototype. It must use mock data and must not introduce backend infrastructure. Later units connect the interfaces to real functionality in dependency order.

Some implementation decisions remain open. Each unit records the decisions that must be confirmed before the affected behaviour is finalized. Do not silently invent those decisions.
