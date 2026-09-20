# Testing & QA Plan

## Backend Unit Tests
### Money/Pricing
- fixed markup.
- percentage markup.
- rounding.
- suggested retail.
- no float conversion.

### Wallet
- credit.
- reserve.
- insufficient funds.
- settle.
- release.
- refund.
- ledger immutability.
- exact balances.

### Order State Machine
- allowed transitions.
- reject illegal transitions.

### Routing
- cheapest healthy provider can win.
- unhealthy cheapest provider rejected.
- out-of-stock rejected.
- manual priority affects score.
- circuit open rejected.

### Provider normalization
- provider-specific payload maps to internal DTO.

## Feature Tests
- login.
- merchant disabled.
- product listing.
- filtering.
- create voucher order.
- create direct top-up order.
- idempotency.
- insufficient balance.
- reveal voucher.
- re-reveal authorization.
- receipt.
- demo topup endpoint only in demo env.

## Concurrency Tests
Critical:
- two simultaneous purchases with wallet balance only enough for one.
Expected:
- one succeeds/reserves.
- the other receives insufficient balance.
- wallet never negative.

## Provider failure tests
- pre-purchase unavailable → fallback allowed.
- out-of-stock → fallback allowed.
- timeout after request → UNKNOWN.
- UNKNOWN must not trigger second provider purchase.
- reconciliation success.
- reconciliation confirmed failure then release.

## Frontend Tests
Vitest:
- money display.
- product card.
- checkout disabled states.
- polling hook.
- status component.
- masked code display.

## Playwright
Use seeded merchant credentials.

### E2E 01 Login + Home
- open app.
- login.
- verify wallet 100 EGP demo.
- categories visible.

### E2E 02 Voucher Purchase
- open voucher.
- checkout.
- confirm.
- wait for success.
- reveal code.
- verify demo code.
- print/receipt route.
- history shows masked code.

### E2E 03 Direct Top-up
- open direct top-up.
- enter player id.
- purchase.
- success.
- verify history.

### E2E 04 Insufficient Balance
- choose expensive product.
- verify blocked action.
- top-up CTA present.

### E2E 05 Routing fallback
Use admin/demo seed:
- provider A out-of-stock.
- B healthy.
- purchase.
- success.
- admin routing detail shows B selected.

### E2E 06 Timeout Unknown
- provider A timeout unknown.
- verify order pending/unknown.
- verify no second purchase attempt.
- advance/reconcile to success.
- verify one provider attempt only or no failover.

### E2E 07 Idempotency Double Click
- trigger repeated submit.
- verify one order.

### E2E 08 Re-Reveal
- reveal once.
- go history.
- code masked.
- re-reveal requires PIN/password.
- audit log exists.

## Viewports
At minimum:
- 390x844
- 412x915
- 1440x900 admin

## Screenshot artifacts
Save:
- login
- home
- products
- checkout
- success
- wallet
- orders
- admin routing debug

to:
`artifacts/screenshots/`

## Visual acceptance
No:
- horizontal overflow
- clipped Arabic
- broken RTL
- overlapping bottom nav
- unreadable buttons
- disabled CTA looking active

## Final QA report
Create:
`artifacts/FINAL_QA_REPORT.md`

Include:
- commands run
- passing test counts
- E2E scenarios
- browser screenshots list
- known limitations
- environment info
