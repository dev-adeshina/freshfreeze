# Unit 015: Shopping Cart

- **Status:** Not started
- **Build order:** 15 of 43
- **System boundary:** Cart domain and customer cart UI boundary
- **Visible result:** Customers can add, update and remove products from a persistent cart with server-recalculated totals.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement cart and cart-item persistence for authenticated customer sessions.
- Support add, update quantity/weight and remove operations.
- Validate active product/variation and quantity rules.
- Recalculate displayed subtotal using current server-side price rules.
- Revalidate stock/pre-order eligibility when cart changes and before checkout.
- Connect the customer web cart UI to cart APIs.

## 3. Dependencies

1. Unit 010: Product Pricing Management
2. Unit 012: Inventory Reservation and Availability
3. Unit 014: Customer Catalogue Experience

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Customer cart is isolated from other customers.
- Client-submitted price/total values are ignored or recalculated.
- Invalid quantities and unpublished products are rejected.
- Cart clearly distinguishes in-stock items and approved pre-order items.
- Totals are consistent with server calculations.

## 5. Explicit Exclusions

- Do not create paid orders or initiate payments.
- Do not guarantee stock until the reservation policy is applied at checkout.

## 6. Verification Checklist

- Test cart CRUD, ownership, price changes and quantity validation.
- Compare API totals with UI totals.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm guest-cart persistence/merge behaviour; initial known scope allows guest browsing but requires customer details at checkout.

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
