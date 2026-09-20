# Progress

Gemini must update this file after every Phase.

## Status Summary
- Phase 0: COMPLETE
- Phase 1: COMPLETE
- Phase 2: COMPLETE
- Phase 3: COMPLETE
- Phase 4: COMPLETE
- Phase 5: COMPLETE
- Phase 6: IN_PROGRESS
- Phase 7: NOT_STARTED
- Phase 8: NOT_STARTED
- Phase 9: NOT_STARTED
- Phase 10: NOT_STARTED
- Phase 11: NOT_STARTED
- Phase 12: NOT_STARTED
- Phase 13: NOT_STARTED
- Phase 14: NOT_STARTED
- Phase 15: NOT_STARTED

---

### Phase 0 — Bootstrap & Tooling
Status: COMPLETE

Completed:
- Created and initialized Laravel 13 framework application (`v13.32.0`) running on PHP 8.4.12.
- Configured PostgreSQL 18 connection on port 5433 with dedicated `akwadak` database.
- Installed and configured Inertia v3 (`inertiajs/inertia-laravel v3.3.4` and `@inertiajs/react ^3.7.1`).
- Installed React 19, TypeScript strict mode (`tsconfig.json`), Tailwind CSS 4, and Lucide React.
- Installed Filament 5 panel (`v5.8.2`) with `AdminPanelProvider` registered.
- Installed Pest PHP (`v4.7.8` with `pest-plugin-laravel v4.1.0`).
- Installed Vitest (`v3.2.7`) with `@testing-library/react` and JSDOM test environment.
- Configured Playwright with viewports: mobile-iphone (`390x844`), mobile-android (`412x915`), and desktop-admin (`1440x900`).
- Configured PWA via `vite-plugin-pwa` generating service worker and custom `manifest.json` with Arabic metadata.
- Configured thermal 58mm receipt printing styling rules in `app.css`.
- Created Docker Compose (`docker-compose.yml`) and `Dockerfile`.
- Created GitHub Actions CI pipeline (`.github/workflows/ci.yml`).
- Formatted and validated codebase with Laravel Pint.

Tests run:
- Pest smoke test (`tests/Feature/PhaseZeroSmokeTest.php`): 3 tests, 11 assertions (DB connection, Inertia Welcome page, Filament admin login route).
- Vitest component test (`resources/js/tests/Welcome.test.tsx`): 1 test passed.
- TypeScript compiler check (`npm run typecheck`): 0 errors.
- Production build (`npm run build`): passed in 8.17s with PWA service worker generated.
- Pint style check (`./vendor/bin/pint --test`): passed.

Results:
- All 5 automated suites passed cleanly. App boots, DB connects, Admin routes load, and Inertia Welcome page renders with Cairo typography and dark glassmorphic styling.

Decisions:
- Used PHP 8.4.12 with enabled extensions (`bcmath`, `pdo_pgsql`, `intl`, `zip`) as available in the local Windows environment.
- Set PostgreSQL port to 5433 matching the local service configuration.
- Set `optimize-autoloader` to false during active development to avoid Windows Defender classmap scan delays.

Known limitations:
- Redis server is available as a portable binary; queue worker defaults to database driver locally for deterministic test execution.

### Phase 1 — Domain Foundation & Database
Status: COMPLETE

Completed:
- Defined and created all 10 domain enums across domains (`MerchantStatus`, `MerchantUserRole`, `ProductType`, `OrderStatus`, `WalletTransactionType`, `ProviderEnvironment`, `ProviderAttemptStatus`, `CircuitState`, `RevealAction`, `MarkupType`).
- Implemented high-precision, zero-float `Money` value object (`App\Domain\Wallet\ValueObjects\Money`) utilizing PHP's `bcmath` extension (scale 6, precision operations, safe currency assertions, percentage calculations, decimal formatting).
- Created and executed all 6 PostgreSQL database migrations with ULID primary keys, indexes, foreign keys, and PostgreSQL database check constraints (`check_available_balance_non_negative`, `check_reserved_balance_non_negative`).
- Built all 17 Eloquent Domain Models with ULID traits, casts, relationships, encrypted casts (`code_encrypted`, `serial_encrypted`), and immutability protection for `WalletTransaction`.
- Implemented strict `OrderStateMachine` with state transition validation matrix and automatic `OrderStatusHistory` recording.
- Created all model factories in `database/factories/` and configured dynamic factory resolution in `AppServiceProvider`.
- Configured testing database `akwadak_testing` in PostgreSQL 18.

Tests run:
- Pest Unit suite (`tests/Unit/DomainFoundationTest.php`): 8 tests, 38 assertions (Money arithmetic, non-negative DB check constraints, valid order state transitions, failover/reconciliation state transitions, illegal transition rejection, full model relationships, wallet transaction immutability).
- Total test suite: 13 passed, 51 assertions.
- Pint formatting check (`./vendor/bin/pint --test`): passed cleanly.

Decisions:
- PostgreSQL database check constraints were preserved and validated directly against PostgreSQL 18 testing database `akwadak_testing` on port 5433.
- `OrderStateMachine` dispatches `OrderStatusChanged` event and automatically timestamps `completed_at` upon entering `SUCCESS`.

### Phase 2 — Authentication & Merchant Identity
Status: COMPLETE

Completed:
- Configured dedicated `merchant` session auth guard and `merchant_users` Eloquent user provider in `config/auth.php`.
- Created `EnsureMerchantActive` middleware blocking unauthenticated guests and automatically logging out suspended merchants with custom Arabic feedback.
- Created `MerchantLoginRequest` with IP/phone rate limiting (5 attempts/min lockout), custom Arabic validation messages, and last-login tracking.
- Created `MerchantAuthController` handling login, logout, and current session/user check endpoints, writing immutable `audit_logs` on each authentication event.
- Updated `HandleInertiaRequests` middleware sharing authenticated merchant, user, wallet balances (available, reserved, currency), and session flash messages.
- Created authorization policies: `MerchantPolicy` (owner-only updates/user management) and `OrderPolicy`.
- Created `DemoMerchantSeeder` seeding demo merchant `متجر النور` (`01000000000` / `Demo123!ChangeMe`), staff user `محمود كاشير`, and 50,000 EGP initial wallet balance with `DEMO_BONUS` transaction ledger row.
- Built Arabic RTL mobile-first `Auth/Login` page with emerald glassmorphism, responsive inputs, and one-click demo credentials autofill helper.
- Built initial `Home` dashboard container showcasing merchant greeting, real-time wallet card, and quick-action navigation.

Tests run:
- Pest Feature suite (`tests/Feature/MerchantAuthTest.php`): 9 tests, 59 assertions (valid login, invalid login rejection, rate-limit lockout, suspended merchant login block, middleware logout on disabled merchant, logout session invalidation, Inertia shared props, owner vs staff policy authorization).
- Vitest suite (`resources/js/tests/Login.test.tsx`): 2 tests passed (form rendering, demo credentials autofill click).
- Total test suite: 22 passed, 112 assertions.
- Static analysis & lint: TypeScript `0` errors, Pint `passed`, production build `passed`.

Decisions:
- Unauthenticated access to merchant routes redirects gracefully to `/login`.
- Rate limiting key incorporates transliterated phone and client IP.

### Phase 3 — Catalog & Pricing Engine
Status: COMPLETE

Completed:
- Created `CatalogAndPricingSeeder` seeding 5 categories, 12 brands, 3 demo providers (Alpha, Beta, Gamma) with health metrics, and 17 canonical products spanning gaming vouchers, direct top-ups (Player ID/mobile number), gift cards, streaming, and specialized fallback test scenarios.
- Implemented `PricingResult` DTO and zero-float `PricingCalculationService` adhering to strict rule hierarchy (Product+Merchant > Merchant > Product > Global default) calculating real-time merchant cost, suggested retail price, and prominent expected profit in EGP.
- Implemented `CatalogController` with real-time search, category filters, product type chips, and availability checks (requiring at least one active, in-stock provider mapping).
- Built Arabic RTL mobile-first `Catalog/Index.tsx` with search, category pills, product type filters, and emerald profit badges (`+X.XX ج.م`).
- Built `Catalog/Show.tsx` detail page with face value tags, cost-versus-profit breakdowns, dynamic player ID inputs for direct top-up items, and sticky CTA bar.
- Enforced zero leakage of provider identities, internal supplier SKUs, or base costs to the merchant facing UI and JSON responses.

Tests run:
- Pest Feature suite (`tests/Feature/CatalogAndPricingTest.php`): 4 tests, 72 assertions (percentage & fixed markups, edge-case out of stock availability flag, multi-dimension catalog filters, and provider cost confidentiality).
- Total test suite: 26 passed, 184 assertions.
- Vitest suite: 3 passed.
- Lint & static analysis: TypeScript `0` errors, Pint `passed`, production build `passed` in 7.76s.

Decisions:
- Face value is utilized as default suggested retail price whenever it equals or exceeds calculated merchant cost, giving merchants accurate retail profit expectations.
- Out of stock items remain visible with an explicit "غير متوفر بالمخزون حالياً" badge and disabled CTA to prevent checkout failures.

### Phase 4 — Wallet Ledger & Concurrency Safety
Status: COMPLETE

Completed:
- Implemented `WalletLedgerService` with strict database row-level locking (`lockForUpdate()`), zero-float `Money` calculations, non-negativity validations, and immutable ledger logging.
- Built individual modular action classes: `CreditWallet`, `ReserveFunds`, `ReleaseReservation`, `SettleReservation`, and `RefundOrder`.
- Created custom domain exceptions: `InsufficientFundsException` and `InvalidWalletOperationException`.
- Implemented `WalletController` with current balance endpoints, paginated transaction ledger filtering by transaction type (`credit`, `reserve`, `release`, `debit`, `refund`), and guarded demo top-up handler.
- Enforced strict environment and merchant checks for demo top-up (aborts with 403 Forbidden in production or on non-demo merchants).
- Built Arabic RTL mobile-first `Wallet/Index.tsx` page featuring dynamic balance breakdown cards, instant demo recharge presets (+500, +1000, +5000, +10000), and interactive ledger history.

Tests run:
- Pest Feature suite (`tests/Feature/WalletLedgerTest.php`): 9 tests, 35 assertions (credit increases balance, reserve decreases available and increases reserved, insufficient funds rejection, settle clearing reservation on success, release restoring reserved funds on failure, refund crediting available, concurrent purchase race prevention avoiding overspend, demo topup credit & audit logging, production demo topup 403 restriction).
- Total test suite: 35 passed, 219 assertions.
- Vitest suite: 3 passed.
- Lint & static analysis: TypeScript `0` errors, Pint `passed`, production build `passed` in 8.11s.

Decisions:
- Race conditions during checkout are serialized using database row locks (`lockForUpdate()`) ensuring that two simultaneous requests on a wallet with funds for only one will cleanly grant one reservation and gracefully fail the other without balance drift.

### Phase 5 — Order Core & Idempotency
Status: COMPLETE

Completed:
- Created `CreateOrderRequest` validating product existence and strictly enforcing required player/account IDs for direct top-up products.
- Implemented `OrderCreationService` featuring idempotency check (keyed on `merchant_id` + `idempotency_key`), exact wallet reservation, human-readable unique order number generation (`ORD-ymd-XXXXXX`), atomic status progression (`CREATED` -> `BALANCE_RESERVED`), audit logging, and `ProcessOrderJob` dispatching.
- Implemented `OrderController` handling order placement, idempotent status codes (HTTP 201 Created for new orders vs HTTP 200 OK for idempotent replays), order details view, and order history pagination with search and status filtering.
- Built Arabic RTL mobile-first `Orders/Index.tsx` page featuring dynamic status filter chips (`SUCCESS`, `PROCESSING`, `PENDING`, `UNKNOWN`, `FAILED`, `REFUNDED`), live search, and transaction cost details.
- Built `Orders/Show.tsx` with dynamic status stepper timeline and details.

Tests run:
- Pest Feature suite (`tests/Feature/OrderCoreTest.php`): 6 tests, 49 assertions (voucher order balance reservation, direct topup player ID validation, strict idempotency preventing duplicate orders and double wallet deduction, insufficient balance rejection, cross-merchant view authorization blocking, orders status filter and search).
- Total test suite: 41 passed, 268 assertions.
- Vitest suite: 3 passed.
- Lint & static analysis: TypeScript `0` errors, Pint `passed`, production build `passed` in 16.04s.

Decisions:
- Idempotent replays return the existing order with HTTP 200 without creating database transactions or duplicating wallet reservations.
- Order numbers follow standard merchant receipt format `ORD-ymd-XXXXXX`.

Next:
- Phase 6 — Provider Contract & Demo Providers.
