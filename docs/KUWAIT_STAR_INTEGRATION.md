# Kuwait Star / eezee-pay — launch checklist

This is an initial voucher-only adapter. Do not enable live orders until all gates below are passed. No UID top-up API is documented in the supplied guide.

## Setup
- Store credentials in server environment, never GitHub source or provider config JSON. Rotate initial password and confirm API credential validity after portal rotation.
- Use a separate staging database, Redis/cache, merchant account and wallet. Set APP_ENV=staging, KUWAIT_STAR_MODE=sandbox, sandbox base URL, API email/phone and password. Do not use portal username for API login.
- Keep KUWAIT_STAR_ORDERS_ENABLED=false during read-only checks. Read-only sandbox inspection is allowed from APP_ENV=production (for IP allowlist verification); sandbox purchases remain blocked on production regardless of the flag. Use isolated staging for purchases.
- Run php artisan config:cache, then php artisan kuwait-star:inspect and php artisan kuwait-star:inspect --category=6 from the whitelisted egress IP. Sandbox products 3, 6, 7 (iTunes US 2/5/10 USD) are the supplier's suggested test stock, not production IDs.
- Create provider KUWAIT_STAR in admin, environment production (the existing enum means non-demo orders; staging is isolated by deployment). Keep it inactive initially. Map voucher products using numeric supplier product ID as provider_sku, actual USD price, cost_currency USD. Verify brand, region, face value and current availability before activation.
- Set PROVIDER_USD_TO_EGP to a treasury-approved effective conversion rate (includes FX/transfer buffer). No default. Refresh rate and catalog prices operationally; never use face value as cost. Test EGP merchant wallet pricing.
- After review, enable purchases only on isolated staging and activate the mapped provider. Run a single explicitly approved sandbox voucher order and inspect encrypted fulfillment, attempt audit, wallet settlement and supplier portal.

## Mandatory supplier confirmations
- Production base URL, credentials, wallet currency, IP allowlist and production funding/minimums.
- Whether duplicate payment_ref is rejected atomically; lookup by payment_ref when order code is lost; exact failure/non-execution statuses; timeout reconciliation.
- How to securely retrieve the original PIN/serial after an accepted purchase with a lost response. The documented order/show returns summary without PIN. Do not auto-refund or resend uncertain orders.
- Whether direct UID top-up and callbacks have separate APIs; request separate docs before enabling.
- Confirm product/check total, currency, quantity behavior, price-change protection and actual production SKU mapping.

## Release gates
- Pass CI and real sandbox integration; test timeout after submission, lost PIN, low balance, stale price, token expiry, concurrent workers, duplicate requests and crash after supplier success.
- Review existing order orchestration for atomic local settlement/voucher/state updates, worker locking, recovery for PROCESSING and manual resolution for UNKNOWN; implement audited manual reconciliation before live orders. A timeout with no supplier code currently requires support lookup using payment_ref stored in attempt metadata.
- Obtain supplier confirmations and verify operational FX refresh, catalog sync, low-balance alerts, order caps, settlement reconciliation and monitoring.
- Deploy with purchases disabled; after approval use supplier-issued HTTPS production base URL, mode production, live_confirmed=true, orders_enabled=true, and production mapping only. Restart workers and rebuild config. No real order submitted by this change.
- Rollback: disable provider and orders flag; do not delete pending attempts or reissue unknown transactions.

## Tests
php artisan test --filter=KuwaitStarProviderTest
php artisan test

No secrets, PINs or tokens should appear in request logs or attempt metadata. The adapter intentionally uses one voucher per order.
