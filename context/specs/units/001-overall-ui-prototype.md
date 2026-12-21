# Unit 001: Overall UI Prototype

- **Status:** Not started
- **Build order:** 1 of 43
- **System boundary:** UI/UX prototype boundary
- **Visible result:** One navigable, high-fidelity FRESH FREEZE prototype showing the agreed customer, admin and mobile experiences using mock data.
- **Unit type:** Prototype

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Create the public marketing experience: landing page, animated/interative hero, product/category highlights, how it works, CTA sections, testimonials, about preview and footer.
- Prototype About, Contact, Privacy Policy and Terms pages.
- Prototype the customer commerce journey: home, category/search results, product detail, cart, checkout, account/profile, order history and order tracking.
- Prototype key admin views: dashboard, catalogue, inventory, orders, fulfilment/weighing, delivery, payments, staff and reporting.
- Prototype the customer mobile experience using the supplied mobile references as the primary structure; use the desktop reference for the marketing composition only.
- Use realistic Ibadan products, Naira prices, delivery zones, order states and sample content.
- Make navigation, selectors, tabs, menus, cart controls and representative states interactive using local/mock state only.

## 3. Dependencies

1. No prerequisites.

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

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
- Confirm whether customer web, admin and mobile prototypes will live in one prototype workspace or separate visual canvases.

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
