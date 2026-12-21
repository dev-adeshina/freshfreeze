# Unit 017: Checkout and Order Creation

- **Status:** Not started
- **Build order:** 17 of 43
- **System boundary:** Checkout and order creation boundary
- **Visible result:** A customer can submit a validated checkout and receive a persisted pending-payment order with immutable item/price/fee snapshots.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Collect/confirm customer identity and delivery details at checkout.
- Validate cart contents, current product prices, quantities, stock/pre-order eligibility and delivery zone.
- Calculate subtotal, approved discounts, delivery fee and total server-side.
- Create order and order-item snapshots with requested exact quantities.
- Classify items/orders as ordinary stock order or paid-preorder candidate according to availability.
- Present payment-method choices supported by the launch flow.
- Return a clear order summary/next-payment state.

## 3. Dependencies

1. Unit 008: Customer Management
2. Unit 010: Product Pricing Management
3. Unit 012: Inventory Reservation and Availability
4. Unit 015: Shopping Cart
5. Unit 016: Delivery Zone and Fee Management

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Order totals are recalculated on the server.
- Historical line prices and delivery fee are snapshotted.
- Checkout rejects stale price/stock/zone data and asks customer to review.
- Pre-order candidates are identifiable and cannot enter fulfilment before payment and manual release.
- Duplicate submit requests do not create duplicate orders.
- Customer can access only their own order.

## 5. Explicit Exclusions

- Do not mark an order paid based on a client response.
- Do not start Paystack/Flutterwave provider calls in this unit.
- Do not implement rider assignment or fulfilment.

## 6. Verification Checklist

- Test ordinary checkout, pre-order checkout, price change, insufficient stock, invalid zone and duplicate submission.
- Verify order snapshots and ownership.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm whether mixed carts containing both in-stock and pre-order items are allowed and whether guest checkout creates a customer record before payment.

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
