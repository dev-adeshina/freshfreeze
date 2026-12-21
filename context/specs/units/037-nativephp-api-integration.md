# Unit 037: NativePHP API Integration

- **Status:** Not started
- **Build order:** 37 of 43
- **System boundary:** Customer mobile API client boundary
- **Visible result:** The NativePHP customer app uses live Laravel APIs for authentication, catalogue, cart, checkout, payments, orders and tracking.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Implement shared API client/configuration and request error handling.
- Connect approved authentication flow.
- Connect profile/address, catalogue, pricing, cart and checkout.
- Connect payment handoff/status verification.
- Connect order list/detail/tracking.
- Replace prototype mock data with server data.
- Implement approved limited offline cache and synchronization rules only.

## 3. Dependencies

1. Unit 005: NativePHP Mobile Application Foundation
2. Unit 007: Identity and Access Management
3. Unit 008: Customer Management
4. Unit 009: Product Catalogue Management
5. Unit 010: Product Pricing Management
6. Unit 015: Shopping Cart
7. Unit 017: Checkout and Order Creation
8. Unit 018: Payment Architecture and Bank Transfer
9. Unit 022: Order Management
10. Unit 026: Customer Order Tracking

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- Mobile app uses the versioned API and does not duplicate authoritative business rules.
- Tokens/credentials are stored using approved platform-safe storage.
- API errors and expired sessions are handled safely.
- Offline data is clearly marked as cached and cannot authorize orders/payments.
- Customer ownership is enforced by backend.

## 5. Explicit Exclusions

- Do not build rider functionality.
- Do not implement broad offline checkout or offline payment.
- Do not bypass backend validation with local totals.

## 6. Verification Checklist

- Test primary journeys on supported Android/iOS targets.
- Test expired session, network interruption, stale catalogue and checkout reconnect.
- Verify no sensitive credentials are stored insecurely.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm exact offline features, NativePHP plugin support, Android/iOS build/signing environments and API auth mechanism.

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
