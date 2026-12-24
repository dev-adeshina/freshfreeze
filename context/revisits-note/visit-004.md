# Revisit 004 — Push Notifications & Provider Selection

- **Date:** 2026-12-24
- **Follows:** Unit 026 — `context/specs/units/026-notification-infrastructure.md`
- **Status:** User-approved deferral. The in-app + email notification slice is implemented; push delivery, provider selection, and mobile device-token contract work are deferred.

## Implemented (approved launch slice)

- In-app database notifications are persisted for supported business events (order status change, payment verification, rider assignment) with ownership-scoped list/read access (customer API and staff admin page).
- Email delivery is queued (after commit) when a customer email address exists; email is separate from in-app persistence so provider/queue mail failures do not prevent the in-app record.
- Notification content is code-managed in the Communication domain; notification failures are logged.

## Deferred scope (to revisit)

- **Push provider selection & credentials:** choose push provider (e.g. FCM/APNs abstraction) and configure server-side credentials/config in the main monolith. No provider is selected/configured.
- **Device-token API/contract:** authenticated mobile API to register, rotate, and unregister device tokens; bind tokens to the authenticated customer only; reject cross-customer registration/access; define token lifecycle/rotation rules and storage model.
- **Server-side push dispatch:** dispatch push as an approved channel through the same event-to-notification mapping, with provider delivery/failure metadata recording where exposed.
- **Preferences/authorization:** respect notification preferences for push once preferences are defined; ensure push event authorization matches customer ownership.
- **Mobile-side work (separate repo):** device SDK integration, permission handling, token refresh handoff, and presentation remain in the NativePHP/mobile repository.

## Acceptance/contract notes

- Unit 026 active acceptance criteria apply to the implemented in-app + email slice.
- Push-specific acceptance criteria (device-token ownership binding; push-provider failure cannot change order/payment state; push delivery) are deferred with this revisit and must be demonstrated when push is implemented.
- Do not register or store mobile device tokens until provider and token contract are approved.

## Next action when revisited

1. Confirm launch push provider and credential/configuration approach.
2. Specify device-token data model and authenticated register/rotate/unregister API contract (ownership + validation).
3. Implement server-side push channel/dispatch and failure handling; add mobile-repo contract notes as needed.
4. Add/extend tests for token ownership, rotation/unregistration, push dispatch isolation, and provider-failure handling.
