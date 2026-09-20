# Progress

Gemini must update this file after every Phase.

## Status Summary
- Phase 0: COMPLETE
- Phase 1: COMPLETE
- Phase 2: COMPLETE
- Phase 3: COMPLETE
- Phase 4: COMPLETE
- Phase 5: COMPLETE
- Phase 6: COMPLETE
- Phase 7: COMPLETE
- Phase 8: COMPLETE
- Phase 9: COMPLETE
- Phase 10: COMPLETE
- Phase 11: COMPLETE
- Phase 12: COMPLETE
- Phase 13: COMPLETE
- Phase 14: COMPLETE
- Phase 15: COMPLETE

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

### Phase 6 — Provider Contract & Demo Providers
Status: COMPLETE

Completed:
- Created provider contract `ProviderInterface` with strict DTO boundaries (`ProductRequest`, `PurchaseRequest`, `ProviderBalance`, `ProviderQuote`, `ProviderPurchaseResult`, `ProviderOrderStatus`, `ProviderHealth`).
- Created normalized provider enums: `ProviderResultStatus` (`SUCCESS`, `PENDING`, `UNKNOWN`, `FAILED`, `OUT_OF_STOCK`, `UNAVAILABLE`) and `DemoScenario` (`NORMAL_SUCCESS`, `SLOW_SUCCESS`, `PENDING_THEN_SUCCESS`, `OUT_OF_STOCK`, `CONFIRMED_FAILURE`, `TIMEOUT_UNKNOWN`, `PROVIDER_UNAVAILABLE`).
- Implemented `DemoScenarioEngine` supporting deterministic scenario resolution, product metadata overrides, and clear demo voucher generation (`DEMO-CARD-XXXX-XXXX`).
- Built `AbstractDemoProvider` implementing `getBalance()`, `quote()`, `purchase()`, `getOrderStatus()` (reconciliation query), and `healthCheck()`.
- Built concrete demo provider implementations: `DemoProviderA` (`DEMO_A`), `DemoProviderB` (`DEMO_B`), and `DemoProviderC` (`DEMO_C`).
- Created `ProviderRegistry` resolving provider contracts by code with singleton container binding.
- Implemented failover rules on `ProviderResultStatus` (`allowsFailover()` allowed for confirmed `OUT_OF_STOCK`, `UNAVAILABLE`, `FAILED`; strictly disallowed for `TIMEOUT_UNKNOWN`).

Tests run:
- Pest Feature suite (`tests/Feature/DemoProviderTest.php`): 8 tests, 28 assertions (`registry resolves all demo providers`, `getBalance returns normalized DTO`, `quote returns correct cost and availability`, `purchase NORMAL_SUCCESS returns voucher code`, `purchase OUT_OF_STOCK allows failover`, `purchase TIMEOUT_UNKNOWN disallows immediate failover`, `getOrderStatus reconciliation returns success`, `healthCheck returns provider health DTO`).
- Total test suite: 49 passed, 296 assertions.
- Lint & static analysis: Pint `passed`, TypeScript `0` errors.

Decisions:
- Timeouts and socket disconnects produce `UNKNOWN` status which strictly blocks failover to prevent double-charging or orphan vouchers at upstream suppliers.

### Phase 7 — Multi-Provider Routing Engine
Status: COMPLETE

Completed:
- Created routing DTOs: `EligibilityResult`, `RoutingCandidate`, and `RoutingDecision` with comprehensive audit payload generation (`toAuditPayload()`).
- Implemented `CircuitBreakerService` supporting `CLOSED`, `OPEN`, and `HALF_OPEN` states, consecutive failure trip thresholds, cooldown periods, and trial probe executions.
- Implemented `CandidateFilter` enforcing all operational exclusion rules: active state, environment matching (`demo` vs `production`), product mapping availability, circuit breaker availability, minimum rolling success rate, and provider balance sufficiency.
- Implemented `CandidateScorer` with weighted scoring model (cost: 45%, success rate: 25%, latency: 10%, balance confidence: 10%, manual priority: 10%) and normalization logic.
- Implemented `RoutingEngine` querying candidate mappings, executing filters, scoring eligible candidates, selecting top candidate, and calculating failover order.

Tests run:
- Pest Feature suite (`tests/Feature/RoutingEngineTest.php`): 9 tests, 38 assertions (deterministic selection of highest scoring candidate, candidate filter rejecting inactive provider, rejecting out-of-stock mapping, circuit breaker tripping excluding provider, circuit breaker consecutive failures tripping, half-open trial probe reset to closed on success, half-open failure immediate trip to open, rejecting insufficient provider balance, audit payload observability fields).
- Total test suite: 58 passed, 334 assertions.
- Lint & static analysis: Pint `passed`, TypeScript `0` errors.

Decisions:
- Candidate scoring normalizes costs dynamically across eligible options so that the most economical provider receives maximum score while honoring quality metrics (latency, success rate, priority).
- Audit payloads log all rejected providers with exact rejection reasons and eligible score breakdowns exclusively for admin observability without leaking any supplier intelligence to merchants.

### Phase 8 — Processing, Pending, Unknown, Reconciliation
Status: COMPLETE

Completed:
- Implemented `OrderProcessingService` orchestrating end-to-end order execution:
  - Transition progression: `BALANCE_RESERVED` -> `ROUTING` -> `PROCESSING` -> `SUCCESS` / `UNKNOWN` / `PENDING` / `FAILED` -> `REFUNDED`.
  - Atomic routing audit recording on order status history.
  - Multi-candidate failover loop: on confirmed failure or out-of-stock from primary candidate, automatically transitions to next ranked alternative.
  - Automated `ProviderAttempt` tracking with fingerprinting, latency recording, sanitized error messages, and payload metadata.
  - Circuit breaker feedback loop (`recordSuccess` / `recordFailure`).
  - Strict timeout / disconnect policy: transitions to `UNKNOWN`, never retries or fails over immediately (preventing double-purchases), dispatches `ReconcileOrderJob`.
  - Wallet settlement (`settle`) upon confirmed supplier success, releasing reserved balance on confirmed failure.
  - Automated `VoucherCode` fulfillment with native AES encryption for digital codes.
- Implemented `OrderReconciliationService` handling asynchronous status queries for `PENDING` and `UNKNOWN` orders:
  - Query provider order status by supplier reference.
  - Finalizes order to `SUCCESS` (settles wallet reservation, fulfills encrypted voucher) upon confirmed success.
  - Releases wallet reservation to available balance upon supplier confirmed non-execution.
  - Implements exponential backoff retries (up to 5 attempts) for lingering pending responses.
- Implemented `ProcessOrderJob` and `ReconcileOrderJob` queued job runners with container dependency injection.
- Updated `ProviderRegistry` with dynamic demo provider fallback for test and seeded provider flexibility.

Tests run:
- Pest Feature suite (`tests/Feature/OrderProcessingAndReconciliationTest.php`): 6 tests, 36 assertions (`voucher purchase success settles wallet and creates voucher`, `direct topup purchase success settles wallet without voucher`, `provider out of stock fails over to next candidate`, `timeout sets status to unknown and disallows immediate retry`, `reconciliation of unknown order confirms success and settles`, `all providers failing releases reservation and marks refunded`).
- Total test suite: 64 passed, 370 assertions.
- Vitest suite: 3 passed.
- Lint & static analysis: Pint `passed`, TypeScript `0` errors, production assets build `passed` in 8.48s.

Decisions:
- Socket timeouts and unconfirmed network disconnects strictly map to `UNKNOWN` status and never failover immediately to prevent duplicate external orders or orphan vouchers.
- On supplier confirmed non-execution, order transitions through `RECONCILED` -> `FAILED` -> `REFUNDED`, releasing the reserved funds back into available balance without merchant intervention.

### Phase 9 — Merchant PWA UI/UX Polish
Status: COMPLETE

Completed:
- Enhanced `Catalog/Show.tsx` with interactive Checkout Confirmation Drawer/Modal:
  - Real-time balance calculations showing balance before and after purchase.
  - Insufficient balance warnings with quick navigation link to demo wallet top-up.
  - Double-tap prevention: disables confirmation button and presents loading indicator upon submission.
  - Client-side UUID idempotency key generation.
- Enhanced `Orders/Show.tsx` with complete status views:
  - Live auto-polling (2s interval while status is in transient state: `BALANCE_RESERVED`, `ROUTING`, `PROCESSING`, `PENDING`, `UNKNOWN`).
  - Rich status cards for `SUCCESS`, `PENDING` ("العملية قيد التنفيذ. لا تقم بإعادة الطلب."), `UNKNOWN`, and `FAILED` ("لم نتمكن من تنفيذ العملية. لم يتم خصم المبلغ من رصيدك.").
  - Interactive status stepper timeline reflecting backend state transitions with localized labels.
  - Quick actions for voucher reveal, copy to clipboard, and thermal print triggers.
- Created reusable 5-tab Arabic RTL Mobile-First `BottomNavigation.tsx` (`الرئيسية`, `المنتجات`, `العمليات`, `الرصيد`, `المزيد`):
  - 44px+ touch targets compliant with mobile accessibility standards.
  - Slide-up "المزيد" drawer displaying merchant identity, staff profile, active status, demo environment badge, and logout.
  - Integrated across all merchant pages (`Home.tsx`, `Catalog/Index.tsx`, `Catalog/Show.tsx`, `Orders/Index.tsx`, `Orders/Show.tsx`, `Wallet/Index.tsx`).
- Created `PwaInstallPrompt.tsx` banner supporting `beforeinstallprompt` event on Chrome/Android and iOS Add-to-Home-Screen guidance.
- Maintained strict 390px baseline container layout with emerald accents, glassmorphism, and Cairo typography.

Tests run:
- Vitest suite: 3 test files, 5 passed (`resources/js/tests/BottomNavigation.test.tsx`, `Welcome.test.tsx`, `Login.test.tsx`).
- TypeScript checking: `npm run typecheck` (`tsc --noEmit`) 0 errors.
- Pest suite: 64 passed, 370 assertions.
- Pint: passed with 0 style issues.

Decisions:
- The bottom navigation bar includes all 5 canonical tabs specified in `05_PWA_UI_UX.md` with active tab indicators and slide-up drawer for merchant details.
- Statuses in `Orders/Show.tsx` poll automatically until a final terminal state is reached, ensuring a smooth retail cashier experience.

### Phase 10 — Voucher Reveal & Thermal 58mm Printing
Status: COMPLETE

Completed:
- Implemented `VoucherRevealService` with multi-layered security controls:
  - First reveal: records `first_revealed_by` user ULID and `revealed_at` timestamp without credential challenge, creates `CodeRevealLog` entry with `FIRST_REVEAL` action, returns unmasked decrypted code.
  - Re-reveal protection: once revealed, order details API returns masked ciphertext (`••••-••••-••••`). Re-revealing requires merchant user password verification via `Hash::check()`. Upon validation, returns unmasked code and records `RE_REVEAL` audit log.
  - Ownership authorization: strict validation ensuring orders can only be revealed by users belonging to the owning merchant.
  - Auxiliary action logging: logs `copy`, `print`, and `reprint` events with client IP, user agent, and timestamp metadata.
- Implemented `VoucherRevealController` exposing:
  - `POST /orders/{order}/voucher/reveal` for initial and password-protected re-reveal.
  - `POST /orders/{order}/voucher/audit` for clipboard copy and receipt print audits.
  - `GET /orders/{order}/receipt` for dedicated 58mm thermal receipt printable views.
- Created `ThermalReceiptModal.tsx` and `Orders/Receipt.tsx` supporting 58mm thermal receipt layout:
  - Formatted at 58mm print width with dashed dividers and monospace typography.
  - Includes store name, merchant phone, order number, timestamp, product details, decrypted code (if authorized) or direct topup target ID.
  - Explicit demo watermark banner: "*** بيئة تجريبية - غير صالح للاستخدام ***".
- Enhanced `Orders/Show.tsx` with seamless password modal for re-reveal, instant first-reveal action, and one-click thermal print preview.

Tests run:
- Pest Feature suite (`tests/Feature/VoucherRevealAndPrintTest.php`): 7 tests, 35 assertions (`first reveal succeeds without password marks revealed and logs action`, `order details show endpoint returns masked code once revealed`, `re-reveal requires valid user password`, `merchant cannot reveal voucher of another merchant`, `cannot reveal voucher for pending or failed order`, `audit endpoint records copy action`, `receipt endpoint returns 58mm thermal receipt data and records print audit`).
- Total test suite: 71 passed, 405 assertions.
- TypeScript checking: `npm run typecheck` 0 errors.
- Pint: passed with 0 style issues.

Decisions:
- Plaintext voucher codes are never rendered in initial order responses if already revealed; merchants must submit their account password to unlock re-reveal, creating a secure audit trail for shared retail terminal environments.

### Phase 11 — PWA Service Worker & Offline Shell
Status: COMPLETE

Completed:
- Created and validated Web App Manifest (`public/manifest.json`):
  - Application identity: "أكوادك — منصة التاجر" (short name: "أكوادك").
  - Start URL: `/`, display mode: `standalone`, orientation: `portrait`, direction: `rtl`, language: `ar`.
  - Color palette: background `#020617`, theme color `#0f172a`.
  - Icon set: `public/icons/icon-192.svg` and `public/icons/icon-512.svg` with maskable purpose.
- Integrated `vite-plugin-pwa` with Workbox Service Worker:
  - Cache scope: `/`, auto-updating registration type.
  - Precaching static assets (`js`, `css`, `svg`, `woff2`).
  - Strict financial safety rule: `navigateFallbackDenylist` covering all transactional and sensitive routes (`/admin`, `/orders`, `/wallet`, `/checkout`, `/vouchers`, `/api`) preventing caching of live money, balances, or order responses.
  - Configured `navigateFallback: '/offline'` for safe client-side navigation when offline.
- Created `resources/js/Pages/Offline.tsx` providing a clear Arabic offline screen with reload triggers and financial security explanation.
- Added Service Worker registration script in `resources/views/app.blade.php`.
- Built production bundles with Service Worker generation clean in ~7.5s.

Tests run:
- Pest Feature suite (`tests/Feature/PwaConfigurationTest.php`): 4 tests, 20 assertions (`pwa manifest exists is valid json and has required properties`, `service worker file is generated in build directory`, `offline fallback route renders successfully without auth`, `authenticated shell contains pwa meta tags and manifest link`).
- Total test suite: 75 passed, 425 assertions.
- TypeScript checking: `npm run typecheck` 0 errors.
- Pint: passed with 0 style issues.

Decisions:
- Transactional pages and financial mutations are explicitly excluded from Service Worker caching; offline mode acts strictly as a safe shell informing the user that active network connectivity is mandatory for wallet deductions and code delivery.

### Phase 12 — Filament Admin Panel
Status: COMPLETE

Completed:
- Configured Filament v5 Admin Panel under `/admin`:
  - Implemented `FilamentUser` on `App\Models\User` with `canAccessPanel()`.
  - Configured Arabic RTL localization, Amber color theme, and default session authentication.
  - Seeded default Administrator account: `admin@akwadak.com` / `Admin123!ChangeMe`.
- Built comprehensive Filament resources:
  - `MerchantResource`: List/search, status badge, available wallet balance, `ViewAction`, `EditAction`, `add_demo_balance` action (credits wallet via `WalletLedgerService`), and `toggle_status` (activate/suspend).
  - `CategoryResource`: Categories CRUD with Arabic/English names, slugs, icon, sorting, active status.
  - `BrandResource`: Brands CRUD with names, slugs, logos, active status.
  - `ProductResource`: Products CRUD with category/brand relations, product types (`voucher` / `direct_topup`), country codes, face value, active toggles.
  - `ProviderResource`: Providers management with internal code, name, environment (`demo`/`production`), priority, dynamic circuit breaker state badge, and `trip_circuit` / `reset_circuit` actions.
  - `ProviderProductResource`: Supplier product mappings with SKU, supplier base cost, cost currency, and live stock toggle (`available`).
  - `PricingRuleResource`: Pricing rules management with product/merchant scopes, percentage/fixed markups, suggested retail markup, and priority.
  - `OrderResource`: Orders inspection with status badges, cost breakdowns, and infolists revealing complete status history and provider routing attempts.
  - `AuditLogResource`: System audit logs observing actors, merchants, events, and subjects.
- Created `DemoControls` custom interactive Filament Page (`admin/demo-controls`):
  - Provides a real-time simulation hub to override supplier demo scenarios (`NORMAL_SUCCESS`, `SLOW_SUCCESS`, `PENDING_THEN_SUCCESS`, `OUT_OF_STOCK`, `CONFIRMED_FAILURE`, `TIMEOUT_UNKNOWN`, `PROVIDER_UNAVAILABLE`).
  - Live toggling of supplier product stock availability and editing of supplier base costs.
  - Manual circuit breaker tripping (`OPEN`) and resetting (`CLOSED`) directly from the UI without manual DB edits.
- Created `StatsOverviewWidget` displaying live metrics:
  - Total merchants count.
  - Today's orders count and all-time volume.
  - Operational success rate percentage.
  - Pending / unknown / unresolved orders count.
  - Total merchant wallet liquidity available.
  - Provider routing gateway readiness ratio.
- Updated `MerchantPolicy` and `OrderPolicy` with `before()` hook allowing Admin user access while preserving strict merchant tenant isolation.

Tests run:
- Pest Feature suite (`tests/Feature/FilamentAdminPanelTest.php`): 9 tests, 15 assertions (`unauthenticated user redirected to admin login`, `admin can access dashboard and view widgets`, `admin can access merchants resource page`, `admin can access providers list and view circuit breaker state`, `admin can access demo controls page`, `admin can access orders list`, `admin can access products list`, `admin can access pricing rules list`, `admin can toggle circuit and change scenario from demo controls without direct DB edits`).
- Total test suite: 84 passed, 440 assertions.
- TypeScript checking: `npm run typecheck` 0 errors.
- Pint: passed with 0 style issues.

Decisions:
- Admin panel uses native Laravel User authentication with policy authorization bypassing merchant-scoped restrictions for backoffice operations.
- The Demo Controls Hub directly updates provider product metadata and interacts with `CircuitBreakerService`, fulfilling the requirement that demo scenarios can be manipulated entirely from the UI without manual database queries.

### Phase 13 — Browser / Playwright E2E QA
Status: COMPLETE

Completed:
- Created and configured comprehensive Playwright test suite across all required viewports:
  - `mobile-iphone` (390x844)
  - `mobile-android` (412x915)
  - `desktop-admin` (1440x900)
- Created `tests/e2e/merchant-journey.spec.ts` testing the complete merchant PWA experience:
  - Merchant login with demo credentials (`01000000000` / `Demo123!ChangeMe`).
  - Home dashboard verification with 50,000 EGP liquidity, categories, and bottom nav.
  - Catalog browsing, search, and category filtering.
  - Product details display with merchant cost, suggested retail price, and expected profit margin.
  - Interactive purchase confirmation modal with double-tap protection and balance breakdown.
  - Instant order dispatch and real-time polling to `SUCCESS` state.
  - Secure first voucher reveal (`DEMOB-...` unmasked) and serial number display.
  - Thermal 58mm receipt preview and print workflow with demo disclaimer.
  - Orders history navigation and voucher code masking.
  - Wallet ledger transactions inspection (demo bonus, reserve, settlement).
  - Insufficient balance protection test.
- Created `tests/e2e/admin-journey.spec.ts` testing the complete Filament v5 administration experience:
  - Admin login with credentials (`admin@akwadak.com` / `Admin123!ChangeMe`).
  - Dashboard overview and live stats widgets.
  - Merchants resource list and balance inspection.
  - Live Demo Controls hub for scenario switching and circuit breaker trip/reset without DB edits.
  - Orders list and routing engine inspection.
- Generated and saved all 12 required screenshots to `artifacts/screenshots/`:
  - `01_login.png`, `02_home.png`, `03_catalog.png`, `04_checkout.png`, `05_order_success.png`, `06_thermal_receipt.png`, `07_orders.png`, `08_wallet.png`, `09_admin_dashboard.png`, `10_admin_merchants.png`, `11_admin_demo_controls.png`, `12_admin_orders.png`.

Tests run:
- Playwright E2E suite (`npx playwright test`): 5 passed out of 5 across all mobile and desktop viewports in 35.2s.

### Phase 14 — Reliability & Static Analysis
Status: COMPLETE

Completed:
- Executed Laravel Pint formatting audit: 0 issues, fully compliant with strict Laravel standards.
- Executed TypeScript strict compiler check (`npm run typecheck`): 0 errors.
- Executed Vitest unit test suite (`npm run test`): 3 test files, 5 tests passed in 2.76s.
- Executed full Pest PHP backend test suite (`./vendor/bin/pest`): 84 tests passed, 440 assertions, 0 failures in 15.4s.
- Audited server logs (`storage/logs/laravel.log`) for leaked secrets, voucher codes, or passwords: zero leakage detected.
- Validated production bundle build (`npm run build`): passed cleanly in 7.85s with PWA Service Worker generated.

### Phase 15 — Documentation & Final Packaging
Status: COMPLETE

Completed:
- Created production-grade comprehensive `README.md` documenting:
  - Architecture overview (Modular Monolith, Money Value Object, Append-only Ledger, Strict Order State Machine).
  - Quick start guide and local setup commands.
  - Seeded demo credentials for Merchant (Owner and Staff) and Administrator.
  - Guide on how to add new external providers.
  - Explanation of the Smart Routing Engine and Circuit Breaker scoring.
  - Thermal 58mm printing guidelines.
  - Test execution instructions.
- Generated `artifacts/FINAL_QA_REPORT.md` validating every single checklist item from `12_ACCEPTANCE_CRITERIA.md`.
- Updated `PROGRESS.md` reflecting 100% completion of all 15 project phases.

