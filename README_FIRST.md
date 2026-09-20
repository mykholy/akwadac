# Akwadak — Gemini Execution Pack

هذا الـPack هو المرجع التنفيذي الكامل لبناء MVP قابل للعرض على التجار وقابل للتحول لاحقًا إلى Production بدون إعادة بناء جوهر النظام.

## الهدف
بناء Merchant PWA Mobile-First لبيع المنتجات الرقمية للتجار بنظام رصيد مسبق، مع:
- Login برقم الموبايل وكلمة مرور.
- رصيد تجريبي للتاجر.
- Catalog بالأقسام والمنتجات والصور والأسعار.
- Merchant Cost + Suggested Retail Price + Expected Profit.
- Voucher / Code products.
- Direct Top-up products.
- Orders + Wallet + Immutable Ledger.
- Multi-provider routing.
- Demo providers ببيانات متغيرة وسيناريوهات حقيقية الشكل.
- Receipt printing.
- Admin Panel.
- Tests كاملة.
- Browser/E2E verification.

## الـTech Stack المطلوب
- Laravel 13
- PHP 8.5
- React 19
- TypeScript
- Inertia 3
- Tailwind CSS 4
- shadcn/ui
- PWA via Vite + vite-plugin-pwa
- Filament 5
- PostgreSQL
- Redis
- Laravel Horizon
- S3-compatible storage abstraction
- Pest
- Vitest
- Playwright
- GitHub Actions
- Docker for local development

## طريقة الاستخدام مع Gemini
1. افتح مشروع/Workspace جديد.
2. فك ضغط هذا الملف داخل الـworkspace.
3. أعطِ Gemini الملف `00_MASTER_PROMPT.md` أولًا.
4. اطلب منه قراءة جميع الملفات داخل المجلد قبل كتابة أي كود.
5. امنحه صلاحية terminal/files/browser إن كانت متاحة.
6. اجعله ينفذ الـphases بالترتيب ولا ينتقل للمرحلة التالية قبل نجاح Definition of Done.
7. عند كل Phase، يجب أن:
   - يكتب الكود.
   - يشغل الاختبارات.
   - يصلح الأخطاء.
   - يشغل Playwright/browser checks.
   - يحدّث `PROGRESS.md`.
8. لا تسمح له بتجاوز اختبارات فاشلة أو وضع TODO مكان وظيفة أساسية.

## الملفات
- `00_MASTER_PROMPT.md`: التعليمات الرئيسية لـGemini.
- `01_PRODUCT_SCOPE.md`: نطاق المنتج وتجربة التاجر.
- `02_SYSTEM_ARCHITECTURE.md`: التصميم المعماري.
- `03_DATA_MODEL.md`: الـDB schema والقيود.
- `04_BACKEND_IMPLEMENTATION.md`: مهام الـbackend.
- `05_PWA_UI_UX.md`: واجهة التاجر.
- `06_PROVIDER_ROUTING.md`: Providers + Routing + Failover.
- `07_DEMO_ENGINE.md`: محاكاة الموردين.
- `08_ADMIN_PANEL.md`: Filament Admin.
- `09_TESTING_QA.md`: Unit/Feature/E2E/Browser QA.
- `10_SECURITY_RELIABILITY.md`: Security, idempotency, money, concurrency.
- `11_PHASES_AND_TASKS.md`: الخطة التنفيذية التفصيلية.
- `12_ACCEPTANCE_CRITERIA.md`: شروط القبول النهائية.
- `13_SEED_DATA.md`: بيانات Seed المطلوبة.
- `14_ENV_AND_DEVOPS.md`: Docker/CI/CD/Env.
- `PROGRESS.md`: يتولى Gemini تحديثه أثناء التنفيذ.

## قواعد غير قابلة للتفاوض
- لا تستخدم float للأموال.
- لا تخصم الرصيد مباشرة بدون Wallet Reservation.
- لا تعمل Blind Retry لعملية شراء مورد بعد Timeout.
- كل Purchase يجب أن يكون Idempotent.
- Demo provider يجب أن يستخدم نفس Provider Contract الحقيقي.
- Demo mode يجب أن يكون معزولًا عن Production.
- Merchant لا يرى اسم المورد أو تكلفة المورد.
- Voucher codes لا تظهر في logs.
- الـPWA لا تعمل cache للـWallet/Orders/Vouchers.
- لا تستخدم microservices في الـMVP.
- لا تفصل frontend/backend إلى repositories مختلفة.
