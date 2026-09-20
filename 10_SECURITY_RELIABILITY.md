# Security & Reliability

## Authentication
- HttpOnly session cookie.
- Secure in production.
- SameSite appropriate.
- CSRF protection.
- login rate limit.
- password hashing using framework defaults.
- session regeneration on login.

## Authorization
Merchant can only access:
- own wallet.
- own orders.
- own receipts.
- own voucher codes.

Admin policy separate.

## Voucher Security
- encrypted at rest.
- never in application logs.
- never in exception context.
- masked by default after first reveal.
- audit every reveal/print/reprint.
- re-reveal requires PIN/password or privileged flow.

## Sensitive inputs
Direct top-up identifiers:
- validate.
- store only if needed.
- encrypt if sensitive.
- mask in UI.

## Money
- NUMERIC/DECIMAL.
- explicit rounding rules.
- no JS float used for authoritative calculations.
- backend is source of truth.

## Wallet Concurrency
Use DB transaction + `SELECT FOR UPDATE`/equivalent ORM row lock.
Never allow negative available/reserved.

## Idempotency
Unique `(merchant_id, idempotency_key)`.
Return existing order on repeated key.

## Provider Purchase
Never blind retry ambiguous purchase.
Timeout != failure.

## Logging
Sanitize:
- password
- PIN
- voucher code
- provider secrets
- auth headers
- sensitive customer identifiers

## Demo Isolation
Demo and production provider enabling must be environment constrained.

## PWA Caching
Network-only for transactional endpoints/pages.
Static assets only can be cached.

## Error Messages
Merchant gets friendly messages.
Internal exceptions go to monitoring.
Do not expose stack trace or provider payload.

## Rate Limiting
Apply to:
- login
- purchase creation
- code reveal
- demo topup
- admin sensitive actions
