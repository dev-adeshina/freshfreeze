# Unit 001: Overall UI Prototype

- **Status:** Not started
- **Build order:** 1 of 40
- **System boundary:** UI/UX prototype boundary
- **Visible result:** One navigable, high-fidelity FRESH FREEZE prototype showing the agreed customer, admin and mobile experiences using mock data.
- **Unit type:** Prototype

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.


> **Repository boundary:** This specification belongs to the main FRESH FREEZE Laravel monolith repository. The Laravel application, integrated React frontend, admin experience, central database, business rules and versioned API remain within this repository. NativePHP mobile implementation belongs to the separate mobile repository. WhatsApp is an integration channel connected to this monolith, not a second backend.

## 2. Scope

- Create the public marketing experience: landing page, animated/interative hero, product/category highlights, how it works, CTA sections, testimonials, about preview and footer.
- Prototype About, Contact, Privacy Policy and Terms pages.
- Prototype the customer commerce journey: home, category/search results, product detail, cart, checkout, account/profile, order history and order tracking.
- Prototype key admin views: dashboard, catalogue, inventory, orders, fulfilment/weighing, delivery, payments, staff and reporting.
- Use realistic Ibadan products, Naira prices, delivery zones, order states and sample content.
- Make navigation, selectors, tabs, menus, cart controls and representative states interactive using local/mock state only.

## 3. Dependencies

1. No prerequisites.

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

- A reviewer can navigate the main customer purchase journey from landing page to order confirmation using mock data.
- A reviewer can navigate the main admin workflows and understand where each task occurs.
- Mobile screens reflect the selected references and adapt to supported device widths.
- The visual language follows ui-context.md: foggy-white surfaces, cobalt/blue emphasis, ice-blue cold-chain accents, defined typography, radius and shadow tokens.
- Loading, empty, error, disabled, selected and success states are represented where relevant.
- No real API, database, authentication or payment integration is required.

## 5. Explicit Exclusions

- Do not implement backend functionality, real authentication, payment SDKs, WebSockets, WhatsApp APIs or production persistence.
- Do not introduce mobile/offline packages solely for the prototype.
- Do not copy the red branding from the desktop inspiration; retain FRESH FREEZE brand colors.

## 6. Verification Checklist

- Review all routes/screens against the agreed feature list.
- Test navigation and key interactions at mobile, tablet and desktop widths.
- Check color, typography, spacing and component consistency against ui-context.md.
- Confirm prototype data is clearly mock data.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm which legal copy is placeholder content and who approves final legal wording.
- Keep this prototype scoped to the Laravel monolith's React customer web experience and admin experience. NativePHP mobile visuals belong to the separate mobile repository specification sequence.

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
