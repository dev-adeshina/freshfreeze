# Unit 034: Administrative Business Dashboard

- **Status:** Not started
- **Build order:** 34 of 43
- **System boundary:** Admin dashboard read-model boundary
- **Visible result:** Staff see an at-a-glance dashboard for sales, orders, inventory, pre-orders and delivery operations based on authoritative records.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Build dashboard summary cards and recent activity panels.
- Show total sales/revenue and daily figures with defined date/status rules.
- Show pending/completed/cancelled orders and awaiting pre-orders.
- Show low-stock and best-selling products.
- Show delivery/rider operational summaries.
- Apply permissions to sensitive financial metrics.

## 3. Dependencies

1. Unit 009: Product Catalogue Management
2. Unit 011: Inventory Receiving and Stock Management
3. Unit 022: Order Management
4. Unit 025: Rider and Delivery Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Dashboard values reconcile to source records for the same date range/status definitions.
- Queries are read-only and do not mutate operational data.
- Financial metrics are hidden from roles without permission.
- Empty periods render clear zero/empty states.
- Date range/timezone interpretation is consistent.

## 5. Explicit Exclusions

- Do not build advanced analytics warehouse or AI forecasting.
- Do not use stale cache as authoritative for critical stock decisions.

## 6. Verification Checklist

- Compare dashboard metrics against source queries for sample periods.
- Test permissions and empty states.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Define sales recognition, timezone, cancelled/refunded order treatment and dashboard default date range.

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
