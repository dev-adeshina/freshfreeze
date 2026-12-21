# Unit 030: Promotional Packages and Bulk Orders

- **Status:** Not started
- **Build order:** 30 of 43
- **System boundary:** Promotion/package boundary
- **Visible result:** Administrators can configure party/bulk packages and customers can purchase configured packages or request a quotation.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Create package definitions and package items with product/variation and quantity.
- Configure package price/discount and publication dates/status.
- Display packages in customer catalogue.
- Support normal checkout for configured packages.
- Provide quotation request capture and admin review for non-standard bulk requests.

## 3. Dependencies

1. Unit 009: Product Catalogue Management
2. Unit 010: Product Pricing Management
3. Unit 014: Customer Catalogue Experience
4. Unit 017: Checkout and Order Creation

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Package contents and price are snapshotted on the order.
- Package cannot be purchased if required items are invalid/unavailable under the selected policy.
- Only authorized staff can create/update packages.
- Quotation requests are distinguishable from paid orders.
- Discount calculation is server-side.

## 5. Explicit Exclusions

- Do not implement supplier quotation marketplace or vendor pricing.
- Do not turn subscriptions into package recurrence.

## 6. Verification Checklist

- Test package configuration, pricing snapshot, checkout and quotation status.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm how package stock is checked and whether quotation requests require customer login.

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
