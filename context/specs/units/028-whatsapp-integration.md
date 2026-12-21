# Unit 028: WhatsApp Integration

- **Status:** Not started
- **Build order:** 28 of 40
- **System boundary:** WhatsApp communication/commerce boundary
- **Visible result:** Customers can make supported product enquiries and place WhatsApp-originated orders that are recorded in the central FRESH FREEZE system.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.


> **Repository boundary:** This specification belongs to the main FRESH FREEZE Laravel monolith repository. The Laravel application, integrated React frontend, admin experience, central database, business rules and versioned API remain within this repository. NativePHP mobile implementation belongs to the separate mobile repository. WhatsApp is an integration channel connected to this monolith, not a second backend.

## 2. Scope

- Integrate the approved WhatsApp Business/API provider.
- Process inbound webhooks and verify provider authenticity.
- Associate verified phone numbers/conversations with customer records under approved identity rules.
- Support human-assisted conversation handoff and approved automated flows.
- Answer product/availability enquiries using current backend data.
- Create WhatsApp-originated checkout/order records through the same Order/Payment/Inventory workflows.
- Record message/conversation metadata and outbound status.

## 3. Dependencies

1. Unit 007: Customer Management
2. Unit 008: Product Catalogue Management
3. Unit 016: Checkout and Order Creation
4. Unit 021: Order Management
5. Unit 026: Notification Infrastructure

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## Completed Unit Protection and Incremental Implementation

All previously completed units are established project deliverables. Their implementation, functionality, visual results, architecture and approved decisions must be preserved.

### 1. Protect Completed Work

- Treat every completed dependency as an existing, working part of the project.
- Do not replace, recreate, reset, overwrite or remove previously implemented functionality.
- Do not rebuild components, layouts, pages, routes, styles or infrastructure already delivered by completed units.
- Do not replace an existing application entry point, build configuration, routing system or component architecture without explicit approval.
- Do not modify files belonging to completed units unless the current unit genuinely requires an extension or integration change.
- Preserve existing functionality, styling, responsive behaviour, interactions and component contracts.

### 2. Extend, Do Not Rebuild

- Implement the current unit as an incremental addition to the existing project.
- Inspect and understand existing implementations before making changes.
- Reuse existing components, layouts, design tokens, utilities, configurations and architectural decisions.
- Extend existing functionality through composition, additional modules or compatible integrations.
- When an existing implementation needs modification, make the smallest change necessary.
- Do not introduce parallel implementations of functionality that already exists.

### 3. Baseline Verification

Before implementation:

- Run the existing application.
- Identify the visible results delivered by completed dependencies.
- Verify that their primary functionality still works.
- Record the relevant existing routes, components, layouts and configurations.
- Identify the files that the current unit is expected to create or extend.
- Record any pre-existing failures before making changes.

### 4. Regression Protection

After implementation:

- Re-run the baseline verification.
- Confirm that all previously completed dependency deliverables remain functional.
- Confirm that existing pages, routes, components and interactions have not regressed.
- Verify that existing responsive behaviour and design consistency are preserved.
- Investigate and resolve regressions introduced by the current unit before marking it complete.

### 5. Modification Approval

If implementation requires changing or replacing an existing completed deliverable:

- Explain why the change is necessary.
- Identify the affected unit and files.
- Explain the expected impact on existing functionality.
- Propose the smallest compatible change.
- Obtain approval before making destructive, architectural or breaking changes.

Do not silently modify an approved implementation decision.

### 6. Completion Requirement

The current unit is not complete merely because its own acceptance criteria pass.

It must also demonstrate that previously completed dependencies remain intact and functional.

**Core rule: Every new unit must add to the existing project without destroying, weakening or unnecessarily reconstructing the work delivered by earlier units.**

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
