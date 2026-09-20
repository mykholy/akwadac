# Final Acceptance Criteria

المشروع لا يعتبر مكتملًا إلا إذا تحققت كل النقاط التالية.

## Merchant App
- [ ] Login by mobile/password works.
- [ ] Arabic RTL correct.
- [ ] PWA installability configured.
- [ ] Demo balance visible.
- [ ] Categories/products display.
- [ ] Search works.
- [ ] Filters work.
- [ ] Product details show cost/suggested retail/profit.
- [ ] Voucher checkout works.
- [ ] Direct top-up checkout works.
- [ ] Processing/pending/success/failed states work.
- [ ] Wallet history works.
- [ ] Order history works.
- [ ] Insufficient balance handled.
- [ ] Receipt prints cleanly.
- [ ] Voucher code masked after first reveal.

## Backend
- [ ] Ledger is append-only through app services.
- [ ] Reservation flow exists.
- [ ] Concurrency safe.
- [ ] Idempotency implemented.
- [ ] State machine enforced.
- [ ] Provider contract used.
- [ ] Routing engine implemented.
- [ ] Provider attempts stored.
- [ ] Unknown timeout does not trigger blind retry.
- [ ] Reconciliation implemented.
- [ ] Voucher encrypted.
- [ ] Audit logs exist.

## Demo
- [ ] Demo A/B/C exist.
- [ ] Costs differ.
- [ ] Scenario engine exists.
- [ ] Out-of-stock scenario works.
- [ ] Pending→success works.
- [ ] Timeout→unknown works.
- [ ] Admin can configure demo scenarios.
- [ ] Production cannot accidentally enable demo providers via normal admin action.

## Admin
- [ ] Merchants.
- [ ] Products.
- [ ] Providers.
- [ ] Mappings.
- [ ] Pricing.
- [ ] Orders.
- [ ] Wallet adjustments.
- [ ] Routing debug.
- [ ] Audit.
- [ ] Demo controls.

## Tests
- [ ] Pest passes.
- [ ] Vitest passes.
- [ ] Playwright passes.
- [ ] TypeScript passes.
- [ ] Static analysis passes.
- [ ] Production build passes.
- [ ] E2E screenshots generated.

## Critical scenarios
- [ ] Voucher success.
- [ ] Direct top-up success.
- [ ] Insufficient balance.
- [ ] Provider fallback.
- [ ] Timeout unknown/reconciliation.
- [ ] Idempotent double-click.
- [ ] Concurrent wallet safety.
- [ ] Voucher re-reveal security.

## Quality
- [ ] No core TODO/FIXME.
- [ ] No secrets committed.
- [ ] No voucher codes in logs.
- [ ] No provider data leaked to merchant.
- [ ] No float money arithmetic.
- [ ] No horizontal mobile overflow.
