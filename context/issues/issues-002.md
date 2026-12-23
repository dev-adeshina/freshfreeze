# Issue 002 — Admin payments page missing gateway settings table

- **Status:** Complete
- **Route:** `GET /admin/payments`
- **Reported error:** MySQL `42S02` — `payment_gateway_settings` table not found.

## Resolution

The page reads the active gateway from `payment_gateway_settings`. The table is created by migration `2026_12_23_172056_create_payment_gateway_settings_table`.

The migration is recorded as applied on the current `freshfreeze` MySQL database, and a read-only schema check confirms the table exists. The failure was caused by the table being absent from the database used when the report was captured; applying the pending migration resolves this deployment-state issue. No controller fallback or schema change is required.

## Verification

- `php artisan migrate:status`: `2026_12_23_172056_create_payment_gateway_settings_table` is `Ran`.
- MySQL `information_schema.tables` confirms `payment_gateway_settings` exists in the configured database.

Sensitive session cookies and request tokens from the captured error report are intentionally not retained here.
