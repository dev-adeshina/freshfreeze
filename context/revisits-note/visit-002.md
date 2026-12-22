# Revisit 002 — Remaining Work to Complete WhatsApp API Integration

- **Date:** 2026-12-22
- **Follows:** `context/revisits-note/visit-001.md` and `context/issues/issues-001.md`
- **Status:** Meta access token is valid (`Graph 200`, `whatsapp_business_messaging` granted) and the original 500 "Authentication Error" is fixed. Live WhatsApp OTP is **deferred** in development via `WHATSAPP_OTP_MODE=fixed` with `WHATSAPP_DEV_OTP=123456` (hashed, local/test only). Live OTP delivery remains blocked until the approved template exists and a Meta-registered test number is available.

## Blocking items (required to finish live OTP delivery)

- [ ] **1. Create and approve the Authentication template manually in Meta.**
  API creation was denied by the WABA (`400`, `code 10`, `error_subcode 2388185`: "This WhatsApp Business account does not have permission to create message template"), so this must be done in **Meta → WhatsApp Manager → Message Templates**:
  - Name: `otp_auth`
  - Language: `en_US`
  - Category: `Authentication`
  - Components: preset body with security recommendation, footer expiration `10` minutes, and `Copy Code` OTP button (`otp_type=copy_code`).
  - Meta converts the OTP button to a `URL` button on creation, which matches `WhatsAppCloudApiClient::sendAuthenticationOtp()` (body text parameter + `button`/`sub_type=url`/`index=0` text parameter). Keep `WHATSAPP_OTP_TEMPLATE_HAS_URL_BUTTON=true`.
  - Config is already aligned: `WHATSAPP_OTP_TEMPLATE=otp_auth`, `WHATSAPP_OTP_TEMPLATE_LANGUAGE=en_US`, `WHATSAPP_OTP_TEMPLATE_HAS_URL_BUTTON=true` in `.env`, `.env.example`, `config/services.php`.
  - Wait until the template status is `APPROVED` (automatic review, up to 24 hours).

- [ ] **2. Run one live end-to-end OTP check with a Meta-registered test phone number.**
  - Obtain a phone number registered as a test recipient in Meta Business Manager (or an authorized test number).
  - Switch local `.env` to live delivery: set `WHATSAPP_OTP_MODE=live` (or `auto` with `WHATSAPP_DEV_OTP=` blank), then run `php artisan config:clear`.
  - Request an OTP via `/customer/login` and via `POST /api/v1/auth/customer/otp/request` with that number.
  - Confirm the WhatsApp message is received with the 6-digit code, verify the code completes sign-in on both web and API, and confirm `authentication_audits` records `customer.otp.requested` and `customer.otp.verified` with no code or token in logs/audit fields.
  - If Meta returns a template/parameter error, adjust the template components or `WHATSAPP_OTP_TEMPLATE_HAS_URL_BUTTON` to match the approved template.
  - After the check, restore the deferred mode (`WHATSAPP_OTP_MODE=fixed`, `WHATSAPP_DEV_OTP=123456`) unless live WhatsApp delivery is ready for normal use.

## Remaining follow-up decisions (from visit-001)

- [ ] Decide whether `WHATSAPP_MESSAGING_ACCOUNT_ID` should be used for WABA validation/webhooks or removed from `config/services.php` and `.env.example`.
- [ ] Decide whether to monitor/alert on `customer.otp.send_failed` and whether to persist Meta's returned `messages[0].id` for delivery troubleshooting; review timeout/retry and web/API error contract if needed.
- [ ] Decide whether to keep the local-only `WHATSAPP_DEV_OTP` bypass for development or remove it before release (must never be active outside `APP_ENV=local`).
- [ ] Reconcile the `Communication/` domain boundary in `context/architecture.md` with the current `app/Services/WhatsApp/` and `app/Notifications/Channels/` implementation before adding webhooks or inbound WhatsApp ordering.
- [ ] Re-run `php artisan test --compact` and `vendor/bin/pint --dirty --format agent`, then update `context/architecture.md`, `context/progress-tracker.md`, and this note once live delivery is confirmed.
