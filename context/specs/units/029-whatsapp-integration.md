# Unit 029: WhatsApp Integration

- **Status:** Not started
- **Build order:** 29 of 43
- **System boundary:** WhatsApp communication/commerce boundary
- **Visible result:** Customers can make supported product enquiries and place WhatsApp-originated orders that are recorded in the central FRESH FREEZE system.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Integrate the approved WhatsApp Business/API provider.
- Process inbound webhooks and verify provider authenticity.
- Associate verified phone numbers/conversations with customer records under approved identity rules.
- Support human-assisted conversation handoff and approved automated flows.
- Answer product/availability enquiries using current backend data.
- Create WhatsApp-originated checkout/order records through the same Order/Payment/Inventory workflows.
- Record message/conversation metadata and outbound status.

## 3. Dependencies

1. Unit 008: Customer Management
2. Unit 009: Product Catalogue Management
3. Unit 017: Checkout and Order Creation
4. Unit 022: Order Management
5. Unit 027: Notification Infrastructure

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- WhatsApp order uses the same product, price, stock, pre-order and payment validation as other channels.
- Webhook processing is authenticated and idempotent.
- Unverified messages cannot expose private order details or perform sensitive account changes.
- Human handoff is possible for cases the automation cannot resolve.
- Provider failures do not corrupt order state.

## 5. Explicit Exclusions

- Do not use unofficial WhatsApp Web automation as a cost-saving default.
- Do not create a separate WhatsApp-only order or inventory database.
- Do not implement AI chatbot decisions unless separately approved.

## 6. Verification Checklist

- Test inbound/outbound sandbox flow, webhook authenticity, duplicate messages, customer identity and order creation.
- Test unavailable-product and human-handoff cases.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Select official WhatsApp Business Platform or an authorized provider; confirm templates, conversation windows, pricing and supported catalogue/order capabilities.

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
