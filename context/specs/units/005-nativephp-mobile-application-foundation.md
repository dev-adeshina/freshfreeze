# Unit 005: NativePHP Mobile Application Foundation

- **Status:** Not started
- **Build order:** 5 of 43
- **System boundary:** Customer mobile client boundary
- **Visible result:** A runnable NativePHP mobile shell for Android and iOS with the agreed navigation and placeholder customer screens.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Create the NativePHP application structure.
- Implement mobile navigation and screen containers.
- Add placeholder screens for home, shop, product detail, cart, checkout, orders, tracking and account.
- Apply the approved mobile visual language and responsive/safe-area behaviour.
- Use local mock data only.

## 3. Dependencies

1. Unit 001: Overall UI Prototype

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- The mobile app launches in the supported development environment.
- Primary screens are reachable through navigation.
- The mobile layout follows the selected mobile references.
- No live backend connection is needed.
- Platform-specific unsupported features are documented rather than simulated as production functionality.

## 5. Explicit Exclusions

- Do not implement customer authentication, push notifications, offline sync or payment SDKs.
- Do not build a rider app.

## 6. Verification Checklist

- Run the app on supported development targets/simulators.
- Navigate all placeholder screens.
- Check safe areas, scrolling and small-screen layout.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm NativePHP version/platform support and build environment before adding native plugins.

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
