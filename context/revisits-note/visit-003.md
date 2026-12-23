# Revisit 003 — Flutterwave Sandbox End-to-End Verification

- **Date:** 2026-12-23
- **Follows:** Unit 019 — `context/specs/units/019-flutterwave-integration.md`
- **Status:** User-approved revisit. The real sandbox checkout was initialized but intentionally left pending. The user explicitly waived the manual successful sandbox-payment phase for Unit 019 on 2026-12-23; the end-to-end success and callback/webhook verification were not demonstrated. Production payments remain disabled.

## Current sandbox setup

- Flutterwave public/secret keys are test-format credentials. Do not copy or expose their values.
- `FLUTTERWAVE_WEBHOOK_SECRET` is configured in the app and matches Flutterwave's dashboard secret hash. Do not record the value here.
- Flutterwave dashboard webhook URL: `https://sharper-moonlit-concept.ngrok-free.dev/api/v1/payments/flutterwave/webhook`
- App callback URL: `https://sharper-moonlit-concept.ngrok-free.dev/payments/flutterwave/callback`
- The unauthenticated public webhook probe returned `401` as expected. The callback route responded through ngrok.

## Pending sandbox checkout

- Temporary local test order: `FF-20261223-ZYAHRUZD`
- Flutterwave provider reference: `FFFW1GTZI0YNS`
- The checkout session initialized successfully and remains pending. The checkout URL was shared in the active conversation; it is intentionally not duplicated in this note.

## Optional steps to complete on revisit

1. Open the shared Flutterwave sandbox checkout link and complete a test payment using Flutterwave sandbox payment details only.
2. Confirm Flutterwave returns to the configured callback and the app verifies the transaction server-to-server.
3. Check that the payment transaction becomes `success`, has a verification timestamp, and retains the Flutterwave provider reference.
4. Confirm the associated order remains `pending_payment` (payment and fulfilment/order state remain separate in this unit).
5. Confirm the webhook is accepted and a repeated delivery does not create another terminal payment audit/transition.
6. Re-run the focused Flutterwave/Paystack/bank-transfer tests and full regression checks if code or configuration changes.
7. If this optional check is later completed, update `context/progress-tracker.md` with the evidence. Do not enable production payments without separate approval.

## Automated evidence already recorded

- `php artisan test --compact tests/Feature/Payment/FlutterwavePaymentTest.php tests/Feature/Payment/PaystackPaymentTest.php tests/Feature/Payment/BankTransferPaymentTest.php` — 24 tests / 169 assertions passed.
- `php artisan test --compact` — 179 tests / 1768 assertions passed.
- `vendor/bin/pint --dirty --format agent` — passed.
- `npm run types:check` — passed.
- `npm run build` — passed.
