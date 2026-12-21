# Unit 002: UI Component System

- **Status:** Not started
- **Build order:** 2 of 43
- **System boundary:** Customer/admin web UI component boundary
- **Visible result:** A reusable web component set with documented variants and states, used by the customer and admin web interfaces.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement shared web primitives: buttons, text inputs, selects, checkboxes, radios, toggles, badges, cards, tables, tabs, dialogs, dropdowns, pagination, alerts, toasts and status indicators.
- Implement common loading, empty, error, disabled, focused, hover and selected states.
- Use semantic design tokens from ui-context.md rather than scattered literal color and spacing values.
- Document component props, variants and intended use.

## 3. Dependencies

1. Unit 001: Overall UI Prototype

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Components render consistently across supported web breakpoints.
- Interactive controls are keyboard accessible and have visible focus states.
- Status components use semantic colors consistently.
- No component embeds FRESH FREEZE business rules or API calls.
- Representative prototype screens can use the components without visual regression.

## 5. Explicit Exclusions

- Do not build a new component framework or install a UI library without a demonstrated gap and approval.
- Do not modify generated/vendor UI library components; wrap or compose them instead.
- Do not build NativePHP components in this unit.

## 6. Verification Checklist

- Render a component showcase page/story with each variant.
- Test keyboard focus and disabled states.
- Check contrast and responsive layout.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Select the final web styling/build approach if not already established.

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
