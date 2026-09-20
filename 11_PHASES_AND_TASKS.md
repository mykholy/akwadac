# Detailed Phases and Tasks

## Phase 0 — Bootstrap & Tooling
### Tasks
- Create Laravel project.
- Configure PHP 8.5.
- Install React/Inertia/TypeScript starter.
- Configure Tailwind/shadcn.
- Install Filament.
- Configure PostgreSQL.
- Configure Redis.
- Install Horizon.
- Install PWA plugin.
- Install Pest/Vitest/Playwright.
- Add Pint/Larastan/ESLint.
- Docker Compose.
- `.env.example`.
- GitHub Actions initial workflow.

### Done when
- app boots.
- DB connects.
- Redis connects.
- admin route loads.
- React/Inertia page loads.
- build passes.
- smoke test passes.

---

## Phase 1 — Domain Foundation & Database
### Tasks
- Create enums.
- Create migrations from `03_DATA_MODEL.md`.
- Create models + relationships.
- Add casts.
- Add money value object/helper.
- Add order state machine.
- Add factories.

### Tests
- migration test.
- model relation tests.
- enum/state transition tests.

### Done when
- fresh migrate succeeds.
- all foundation tests pass.

---

## Phase 2 — Authentication & Merchant
### Tasks
- mobile/password login.
- session auth.
- policies.
- merchant status guard.
- seed demo merchant.
- logout.
- current session/user props.

### Tests
- valid login.
- invalid login.
- suspended merchant.
- logout.
- CSRF/session behavior.

### Done when
- merchant can login from mobile page and reach home shell.

---

## Phase 3 — Catalog & Pricing
### Tasks
- categories/brands/products.
- search.
- filters.
- product detail.
- pricing engine.
- suggested retail.
- expected profit.
- seed catalog.

### Tests
- filters.
- pricing.
- unavailable product behavior.
- provider info not leaked.

### Done when
- seeded products display with correct pricing.

---

## Phase 4 — Wallet Ledger
### Tasks
- wallet service.
- credit.
- demo bonus.
- reserve.
- release.
- settle.
- refund.
- transaction history.
- row locking.

### Tests
- all wallet operations.
- insufficient balance.
- concurrent purchases/reservations.
- ledger balances exact.

### Done when
- no negative balances possible in tests.

---

## Phase 5 — Order Core
### Tasks
- order creation.
- idempotency.
- input validation.
- reserve wallet.
- dispatch job.
- order status history.
- merchant order history.

### Tests
- create order.
- duplicate idempotency.
- insufficient funds.
- state transitions.

### Done when
- order can be created safely and wallet reserved.

---

## Phase 6 — Provider Contract & Demo Providers
### Tasks
- Provider interface.
- DTOs/results.
- Demo A/B/C.
- deterministic scenario engine.
- demo voucher generator.
- demo direct top-up.
- provider mappings.
- provider health.

### Tests
- each scenario.
- normalized outputs.
- demo code encryption/storage.

### Done when
- provider layer works without real API.

---

## Phase 7 — Routing Engine
### Tasks
- candidate builder.
- eligibility filters.
- scoring.
- manual priority.
- cost/success/latency/balance weights.
- circuit breaker representation.
- routing decision logging.

### Tests
- candidate rejection reasons.
- deterministic selection.
- fallback eligibility.
- open circuit exclusion.

### Done when
- routing tests cover major branches.

---

## Phase 8 — Processing, Pending, Unknown, Reconciliation
### Tasks
- ProcessOrderJob.
- provider attempts.
- status mapping.
- settle/release.
- pending polling/reconciliation.
- unknown safety.
- bounded backoff.
- failure semantics.

### Tests
- success.
- confirmed failure.
- pending→success.
- timeout→unknown→success.
- timeout never double-purchases.
- out-of-stock fallback.

### Done when
- all critical failure-path tests pass.

---

## Phase 9 — Merchant PWA UI
### Tasks
- RTL layout.
- login.
- home.
- bottom nav.
- products.
- filters/search.
- product details.
- checkout.
- processing.
- success.
- pending.
- failed.
- wallet.
- orders.
- responsive behavior.
- loading/empty/error states.

### Tests
- component tests.
- typecheck.
- accessibility basics.

### Done when
- all core screens usable on 390px viewport.

---

## Phase 10 — Voucher Reveal & Printing
### Tasks
- encrypted voucher storage.
- first reveal.
- masking.
- re-reveal with credential/PIN.
- copy audit.
- print audit.
- reprint audit.
- 58mm receipt stylesheet.
- demo disclaimer.

### Tests
- unauthorized access blocked.
- first reveal works.
- history masked.
- re-reveal logged.
- receipt renders.

### Done when
- voucher journey complete.

---

## Phase 11 — PWA
### Tasks
- manifest.
- icons.
- standalone.
- service worker.
- static caching.
- network-only transactional routes.
- install guidance.
- offline-safe fallback.

### Tests
- manifest valid.
- service worker registered.
- sensitive requests not cached.

### Done when
- installable where browser supports it.

---

## Phase 12 — Filament Admin
### Tasks
- merchants.
- wallet adjustments/demo bonus.
- categories/brands/products.
- providers.
- provider mappings.
- pricing rules.
- orders.
- routing debug.
- demo scenarios.
- audit logs.

### Tests
- resource permissions.
- demo controls affect routing.
- merchant data scoped correctly.

### Done when
- demo can be controlled without DB manual edits.

---

## Phase 13 — Browser/E2E QA
Run every scenario in `09_TESTING_QA.md`.

### Done when
- all Playwright tests pass.
- screenshots generated.
- no mobile overflow.
- no critical console errors.

---

## Phase 14 — Reliability & Static Analysis
### Tasks
- run Pint.
- Larastan/PHPStan.
- ESLint.
- TypeScript strict check.
- Pest full suite.
- Vitest.
- Playwright.
- production build.
- inspect logs for leaked secrets.

### Done when
everything passes.

---

## Phase 15 — Documentation & Final Packaging
### Tasks
Create:
- README.
- local setup.
- demo credentials.
- architecture summary.
- how to add a provider.
- how routing works.
- how to run tests.
- how to use demo scenarios.
- deployment notes.
- final QA report.

### Done when
a new engineer can clone and run the project without tribal knowledge.
