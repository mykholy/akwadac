# MASTER PROMPT — Build Akwadak End-to-End

أنت تعمل كـ Principal Software Architect + Senior Laravel Engineer + Senior React Engineer + QA Automation Engineer + DevOps Engineer.

مهمتك: بناء مشروع **Akwadak Merchant PWA MVP** كاملًا من الصفر وفق هذا الـExecution Pack.

## طريقة العمل الإلزامية
اقرأ كل ملفات الـMarkdown الموجودة في هذا الـPack قبل كتابة أي كود. اعتبرها Spec ملزم. إذا وجدت تعارضًا، يكون ترتيب الأولوية:
1. هذا الملف.
2. `12_ACCEPTANCE_CRITERIA.md`
3. `11_PHASES_AND_TASKS.md`
4. باقي ملفات الـspec.

لا تسأل أسئلة غير ضرورية. إذا كانت هناك نقطة صغيرة غير محددة:
- اختر implementation معقولًا.
- دوّن القرار في `PROGRESS.md`.
- أكمل التنفيذ.

لا تتوقف عند scaffold أو pseudo-code. المطلوب مشروع runnable ومختبر.

## قواعد التنفيذ
- نفّذ المشروع Phase-by-Phase.
- لا تنتقل للـPhase التالية حتى:
  1. ينجح build.
  2. تنجح الاختبارات الخاصة بالمرحلة.
  3. لا توجد migration errors.
  4. لا توجد TypeScript errors.
  5. لا توجد lint errors حرجة.
  6. ينجح E2E smoke test الخاص بالمرحلة إن وجد.
- بعد كل Phase:
  - حدّث `PROGRESS.md`.
  - اكتب ما تم.
  - اكتب الاختبارات التي شُغّلت.
  - اكتب أي decisions اتخذتها.
  - اكتب أي known limitations.

## لا تستخدم TODO للوظائف الأساسية
ممنوع ترك:
- TODO
- FIXME
- NotImplementedException
- fake placeholder endpoint
- hard-coded success
في أي مسار مطلوب في MVP.

يسمح فقط بالـmock داخل Demo Provider وفق `07_DEMO_ENGINE.md`.

## الـStack
استخدم:
- Laravel 13
- PHP 8.5
- React 19
- TypeScript strict
- Inertia 3
- Tailwind CSS 4
- shadcn/ui
- vite-plugin-pwa
- Filament 5
- PostgreSQL
- Redis
- Horizon
- Pest
- Vitest
- Playwright
- Docker Compose
- GitHub Actions

إذا تعذر إصدار محدد في البيئة، استخدم أحدث إصدار متوافق ودوّن ذلك في `PROGRESS.md` بدون تغيير معماري.

## Architecture
استخدم **Modular Monolith / Domain-oriented architecture** داخل repository واحد.

أهم domains:
- Auth
- Merchants
- Catalog
- Pricing
- Wallet
- Orders
- Providers
- Routing
- Fulfillment
- Audit
- Admin

لا تنشئ microservices.

## Execution requirements
يجب أن تنفذ:
1. Database schema + migrations + indexes + constraints.
2. Models / enums / value objects / DTOs.
3. Wallet immutable ledger.
4. Wallet reservations.
5. Order state machine.
6. Provider contract.
7. 3 Demo Providers.
8. Routing engine.
9. Voucher products.
10. Direct top-up products.
11. Merchant PWA.
12. PWA installability.
13. Receipt printing.
14. Admin panel.
15. Seed data.
16. Tests.
17. Playwright browser tests.
18. Docker.
19. CI.
20. Documentation.

## Browser verification
إذا كانت أدوات browser automation متاحة، استخدمها.
وإلا شغّل Playwright.

يجب أن تختبر على الأقل:
- 390x844 mobile viewport.
- 412x915 mobile viewport.
- Desktop viewport للـAdmin.

يجب التقاط screenshots للـcritical paths وحفظها في:
`artifacts/screenshots/`

## Required merchant journeys
نفذ واختبر:
### Journey A — Voucher success
Login → Home → Products → Product Details → Buy → Confirm → Processing → Success → Reveal Code → Print Receipt → History.

### Journey B — Direct Top-up success
Login → Direct Top-up product → Enter Player ID → Confirm → Processing → Success → History.

### Journey C — Insufficient balance
Login → Product > balance → Buy → block checkout → show insufficient balance → top-up CTA.

### Journey D — Provider fallback
Primary provider unavailable/out-of-stock → routing selects another eligible provider → success.

### Journey E — Timeout/Unknown
Provider timeout after purchase request → order goes UNKNOWN/PENDING → status reconciliation → success/failure without duplicate purchase.

### Journey F — Idempotency
Double click / repeated request with same idempotency key → one order only.

### Journey G — Wallet safety
Concurrent purchase attempts must not overspend wallet.

### Journey H — Code security
First reveal succeeds → subsequent default history display is masked → re-reveal requires privileged confirmation and logs audit.

## UI quality
التطبيق عربي RTL Mobile-First.
يجب ألا يبدو كـadmin dashboard.
يجب أن يبدو كـmerchant retail app.

استخدم:
- Bottom navigation.
- Large touch targets.
- Cards.
- Search.
- Category chips.
- Clear pricing.
- Profit in EGP prominently.
- Loading states.
- Empty states.
- Error states.
- Pending states.

## Demo transparency
الـmerchant يرى بوضوح أن:
- الرصيد تجريبي.
- البيئة Pilot/Demo عند الحاجة.
لكن التجربة وظيفيًا كاملة.

لا تدّعِ أن كود Demo يمكن استخدامه خارج البيئة التجريبية.

## Money rules
ممنوع استخدام float.
استخدم DECIMAL/NUMERIC مناسب.
كل wallet mutation يجب أن تكون داخل transaction.
استخدم row-level lock عند تحديث wallet.
كل transaction لها reference فريد.

## Provider rules
ممنوع blind retry على purchase.
في timeout:
- لا تعتبر FAILED تلقائيًا.
- استخدم UNKNOWN/PENDING.
- نفذ status reconciliation.
- لا تنتقل لمورد آخر قبل التأكد من عدم تنفيذ العملية عند المورد الأول.

## Final deliverables
عند الانتهاء، يجب أن يكون لدينا:
- Working repository.
- README setup.
- `.env.example`.
- Docker compose.
- Migrations.
- Seeds.
- Merchant PWA.
- Admin panel.
- Demo providers.
- Tests.
- Playwright suite.
- CI workflow.
- Browser screenshots.
- Final QA report.
- Updated `PROGRESS.md`.

## Final verification command set
نفّذ ما يعادل:
- backend tests
- static analysis
- lint
- frontend typecheck
- frontend tests
- production build
- Playwright E2E

لا تعتبر المشروع Done إذا أي command فشل.

ابدأ بقراءة كل الـspecs، ثم Phase 0 في `11_PHASES_AND_TASKS.md`.
