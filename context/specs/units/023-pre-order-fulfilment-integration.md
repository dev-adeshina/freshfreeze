# Unit 023: Pre-order Fulfilment Integration

- **Status:** Complete
- **Build order:** 23 of 40
- **System boundary:** Pre-order-to-fulfilment boundary
- **Visible result:** An administrator can release a fully available FIFO pre-order into the same normal fulfilment queue used by ordinary orders.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.


> **Repository boundary:** This specification belongs to the main FRESH FREEZE Laravel monolith repository. The Laravel application, integrated React frontend, admin experience, central database, business rules and versioned API remain within this repository. NativePHP mobile implementation belongs to the separate mobile repository. WhatsApp is an integration channel connected to this monolith, not a second backend.

## 2. Scope

- Connect pre-order release eligibility to inventory availability.
- At release time, recheck the complete required quantity in a transaction-safe operation.
- Record administrator release and release timestamp.
- Move the order into the permitted normal fulfilment state.
- Ensure released pre-orders use the same picking/weighing/packing flow as ordinary orders.

## 3. Dependencies

1. Unit 012: Pre-order Inventory Management
2. Unit 022: Order Fulfilment and Weighing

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

- Only a paid pre-order can be released.
- The full quantity must be available at release time.
- Only authorized manual release is allowed.
- FIFO order is enforced in the review queue.
- No partial fulfilment occurs.
- Release cannot happen twice.

## 5. Explicit Exclusions

- Do not auto-release when stock is received.
- Do not reserve partial stock for incomplete pre-orders.
- Do not create a separate duplicate fulfilment workflow.

## 6. Verification Checklist

- Test FIFO release, insufficient stock, concurrent stock change, duplicate release and shared fulfilment queue.

Before marking this unit complete:

- [x] Confirm every acceptance criterion has been demonstrated.
- [x] Run the relevant automated tests and record the result.
- [x] Confirm no unrelated files, domains or dependencies were changed.
- [x] Update `progress-tracker.md` with status, completion date and evidence.
- [x] Update the relevant project documentation for the approved integration decision.
- [x] Record unresolved decisions as blockers; none remain for this unit.

## 7. Decisions to Confirm

- Confirm the exact transition/status naming used for released pre-orders.

**Resolved for this unit (2026-12-23):** verified payment advances the Order to `payment_confirmed` and records linked pre-order items as paid. Manual FIFO/full-quantity release remains permissioned by `orders.release-preorder`; the final release advances the Order to `accepted` and records the releasing administrator.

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
