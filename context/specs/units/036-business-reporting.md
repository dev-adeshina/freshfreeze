# Unit 036: Business Reporting

- **Status:** Not started
- **Build order:** 36 of 43
- **System boundary:** Reporting/read-only reporting boundary
- **Visible result:** Administrators can generate date-filtered sales, order, product, inventory, payment, customer and rider reports.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Create reports from authoritative domain data.
- Support agreed date filters and useful grouping.
- Include report definitions and calculation notes.
- Provide table views and export for approved formats.
- Restrict financial/customer-sensitive reports by permission.

## 3. Dependencies

1. Unit 011: Inventory Receiving and Stock Management
2. Unit 022: Order Management
3. Unit 025: Rider and Delivery Management
4. Unit 034: Administrative Business Dashboard

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Report totals reconcile to source data.
- Filters are applied server-side.
- Reports do not mutate business records.
- Access is permission-controlled.
- Large reports do not block ordinary user requests; use a queued export only when justified.

## 5. Explicit Exclusions

- Do not build predictive analytics, data warehouse or arbitrary report designer.
- Do not expose unnecessary personal data in exports.

## 6. Verification Checklist

- Validate sample report totals against source queries.
- Test date filters, permissions and export contents.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm report formats, retention and exact definitions of revenue, refunds, delivered sales and rider performance.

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
