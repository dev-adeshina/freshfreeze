# Revisit 001 — Meta WhatsApp Cloud API Integration

- **Date:** 2026-12-22
- **Related issue:** `context/issues/issues-001.md` (`POST /customer/login/otp` → 500 "Authentication Error")
- **Current status (2026-12-22 follow-up):** Token/permission issue is resolved (Graph `200`, `whatsapp_business_messaging` granted). Remaining blocker is the missing approved `otp_auth` template in the WABA: Meta API creation is denied at the WABA level (`code 10`, `error_subcode 2388185`), so the template must be created in WhatsApp Manager UI. Local development has `WHATSAPP_DEV_OTP=123456` re-enabled until live delivery is verified.

## 1. Meta credentials and permissions (blocking)

- [x] Replace the expired `WHATSAPP_ACCESS_TOKEN` in `.env`. The configured token was diagnosed against Graph API as `401` / `OAuthException` / `code 190` / `subcode 463` ("Session has expired"). Use a long-lived **System User** access token belonging to the same Meta app / WhatsApp Business Account (WABA) as the sender number, with WhatsApp messaging permissions. **Done:** token now validates with `200`; `GET /v22.0/me/permissions` granted `whatsapp_business_management`, `whatsapp_business_messaging`, `public_profile`.
- [x] Confirm `WHATSAPP_PHONE_NUMBER_ID` is the numeric **sender phone-number ID** (not the WABA ID or the phone number itself) and that it belongs to the same WABA as the token. **Done:** Graph `GET /v22.0/{phone_number_id}?fields=id,display_phone_number,verified_name` returns `200`.
- [ ] Decide what to do with `WHATSAPP_MESSAGING_ACCOUNT_ID`: it is currently mapped into `config/services.php` but unused by `WhatsAppCloudApiClient`. Either use it for WABA validation/webhook checks or remove it to avoid misleading configuration.
- [x] Validate credentials safely without printing the token (expect `status=200`):
  ```bash
  php artisan config:clear && php artisan cache:clear
  php artisan tinker --execute='
  $r = \Illuminate\Support\Facades\Http::withToken((string) config("services.whatsapp.access_token"))
      ->get("https://graph.facebook.com/v22.0/".(string) config("services.whatsapp.phone_number_id")."?fields=id,display_phone_number,verified_name");
  echo "status=".$r->status()." error_code=".data_get($r->json(), "error.code")."\n";'
  ```
  A `401`/`190` response still indicates an invalid/expired token, wrong app/WABA, or missing permissions.

## 2. Approved OTP template and payload shape (blocking)

- [ ] Create and approve an Authentication template in **WhatsApp Manager → Message Templates** (API creation via `POST /{WABA_ID}/message_templates` and `upsert_message_templates` was denied with `code 10`, `error_subcode 2388185`: "This WhatsApp Business account does not have permission to create message template"):
  - Name: `otp_auth` (matches `WHATSAPP_OTP_TEMPLATE`)
  - Language: `en_US` (matches `WHATSAPP_OTP_TEMPLATE_LANGUAGE`, updated from `en` in `.env`, `.env.example`, `config/services.php`)
  - Category: `Authentication`
  - Components: preset body with security recommendation, footer expiration `10` minutes, `Copy Code` OTP button (`otp_type=copy_code`). Meta converts the OTP button to a `URL` button with `{{1}}` on creation, which matches the send payload in `WhatsAppCloudApiClient` (body text param + `button`/`sub_type=url`/`index=0` text param). Keep `WHATSAPP_OTP_TEMPLATE_HAS_URL_BUTTON=true`.
  - Wait for `APPROVED` status (automatic review, up to 24h).
- [ ] Confirm the recipient format produced by `ltrim($phone, '+')` (E.164 digits without `+`, e.g. `2348012345678`) matches Meta's expectation for the target country.
- [ ] Run a live send after the template is approved; a template mismatch returns a Meta template/parameter error rather than an auth error.

## 3. Local development OTP bypass

- [x] `WHATSAPP_DEV_OTP` (default `123456`, `services.whatsapp.dev_otp`) is active only in `APP_ENV=local`; it stores the code hashed, skips WhatsApp delivery, and audits `customer.otp.requested` with `mode=development_fixed_otp`. It is hard-disabled outside `local`. **Done:** `WHATSAPP_DEV_OTP=123456` restored in `.env`, `php artisan config:clear` run, local tests pass.
- [ ] Live end-to-end check (blocked on step 2 and a Meta-registered test phone number): set `WHATSAPP_DEV_OTP=` (blank), run `php artisan config:clear`, request OTP on `/customer/login` and `/api/v1/auth/customer/otp/request` with a registered test number, confirm WhatsApp message receipt and code verification.
- [ ] Decide whether to keep the local-only bypass documented for future development or remove it before release. Do not allow any fixed OTP path in staging/production.

## 4. Failure handling, observability and operational readiness

- [ ] Review `WhatsAppDeliveryException` context (`provider`, `reason`, `http_status`, `meta_code`, `meta_subcode`, `meta_type`) and the `customer.otp.send_failed` audit event — confirm no OTP, phone payload, or access token is ever logged or stored.
- [ ] Confirm the web error (friendly `phone` validation error, no redirect to verify) and API error (`503` with `{message, errors}`) match the desired product/API contract; decide whether retries or a longer/shorter timeout than the current 10s are needed.
- [ ] Decide whether to monitor/alert on `customer.otp.send_failed` (expired-token failures will otherwise be silent until a customer reports them) and whether a small safe diagnostic command (e.g. `whatsapp:check`) is worth adding.
- [ ] Note that `WhatsAppCloudApiClient` currently discards Meta's returned `messages[0].id`; decide whether to persist provider message IDs/status for delivery troubleshooting.

## 5. Channel scope and domain alignment

- [ ] `context/architecture.md` assigns WhatsApp integration and webhook handling to the `Communication/` domain, while the current OTP sender lives in `app/Services/WhatsApp/` and `app/Notifications/Channels/`. Decide whether to reconcile this boundary before expanding WhatsApp features.
- [ ] Add Meta webhook support only when the channel expands beyond OTP delivery: verify `X-Hub-Signature-256` (needs Meta app secret), handle delivery-status callbacks idempotently, and keep webhook events out of business rules.
- [ ] Inbound WhatsApp ordering, customer conversation handling, and webhook verification tokens remain outside the current OTP-only implementation and should be scoped separately against the architecture and feature specs.

## 6. Configuration, documentation and final verification

- [ ] Keep `.env.example` and `config/services.php` free of real secrets; add any new keys (e.g. app secret, webhook verify token) only when their features are implemented.
- [ ] Live smoke check after step 1–3: request OTP → confirm WhatsApp message received → verify OTP completes sign-in → confirm `authentication_audits` and logs contain no secrets.
- [ ] Automated checks: `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`. Note current tests use `Http::fake` only; they do **not** prove live Meta delivery.
- [ ] Update `context/architecture.md`, `context/progress-tracker.md`, and this revisit note when the Meta credentials and live delivery are confirmed.
