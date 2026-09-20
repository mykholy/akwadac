# منصة أكوادك لتوزيع المنتجات الرقمية (Akwadak Merchant PWA Platform)

منصة B2B متكاملة وعالية الاعتمادية لتوزيع البطاقات الرقمية والشحن الفوري للألعاب والخدمات، مبنية كـ **Modular Monolith** باستخدام **Laravel 11 / PHP 8.4+**، واجهة تاجر PWA بـ **React 19 / Inertia.js / Tailwind CSS v4**، ولوحة إدارة بـ **Filament v5**.

---

## 🚀 المميزات المعمارية الأساسية

1. **التعامل المالي الصارم (Zero Floats for Money)**:
   - تمثيل جميع المبالغ المالية عبر Value Object مخصص `App\Domain\Shared\ValueObjects\Money`.
   - استخدام مكتبة `bcmath` بمقياس دقة ثابت **6 خانات عشرية** (`scale = 6`) لمنع أي خطأ تقريب حسابي.
2. **سجل محفظة مالي غير قابل للتعديل (Append-Only Immutable Ledger)**:
   - منع التعديل المباشر على الأرصدة؛ كل حركة تمثل قيداً محاسبياً جديداً (`WalletTransaction`).
   - قفل تنافسي على مستوى قاعدة البيانات (`lockForUpdate()`) لضمان عدم حدوث سباق بيانات (Race Conditions) وتفادي الأرصدة السالبة تماماً.
   - دورة حياة مالية ثلاثية: **حجز (Reserve) ➔ تسوية (Settle) أو إفراج (Release)**.
3. **آلة حالات صارمة للطلبات (Strict Order State Machine)**:
   - `PENDING` ➔ `RESERVED` ➔ `PROCESSING` ➔ `SUCCESS` / `FAILED` / `UNKNOWN` / `REFUNDED`.
   - منع أي انتقال عشوائي أو غير مصرح به، وحفظ السجل الزمني الكامل لكل مرحلة (`OrderHistory`).
4. **محرك توجيه ذكي للموردين (Smart Routing Engine)**:
   - تقييم الموردين بناءً على التكلفة، معدل النجاح، زمن الاستجابة، وحالة قاطع الدائرة (`CircuitBreaker`).
   - حماية من المحاولات العمياء (Never Blind-Retry): عند انتهاء مهلة المورد يوضع الطلب في `UNKNOWN` وتتدخل خدمة المطابقة (`ReconciliationService`) لمنع الشراء المكرر.
   - عزل تام لبيانات وهوية الموردين عن واجهة التاجر.
5. **تطبيق ويب تقدمي (Mobile-First Arabic PWA)**:
   - تصميم عربي أصيل (RTL) مستوحى من هوية **Emerald & Slate Dark Mode** مع خط **Cairo**.
   - دعم كامل لشاشات الهواتف الذكية (390px / 412px) بدون أي تمرير أفقي.
   - معاينة وطباعة إيصالات الطابعات الحرارية مقاس **58 مم**.
   - كشف آمن لكود البطاقة لأول مرة، وإخفائه مع اشتراط كلمة المرور لإعادة الكشف.
6. **لوحة تحكم إدارة شاملة (Filament v5 Admin Panel)**:
   - إدارة التجار، المنتجات، الموردين، قواعد التسعير، ومسارات التوجيه.
   - شاشة تفاعلية حية **Demo Engine Controls** لتبديل سيناريوهات الموردين وفصل قواطع الدوائر بدون لمس قاعدة البيانات.

---

## 🔑 بيانات الدخول التجريبية (Demo Credentials)

| الحساب | الرابط | بيانات الاعتماد | الصلاحية والرصيد |
| :--- | :--- | :--- | :--- |
| **متجر النور (تاجر - PWA)** | `http://127.0.0.1:8000/login` | الهاتف: `01000000000`<br>كلمة المرور: `Demo123!ChangeMe` | مالك المتجر • رصيد تجريبي **50,000.00 ج.م** |
| **محمود كاشير (موظف)** | `http://127.0.0.1:8000/login` | الهاتف: `01011111111`<br>كلمة المرور: `Demo123!ChangeMe` | موظف متجر (صلاحيات بيع واستعلام فقط) |
| **مدير المنصة (Admin)** | `http://127.0.0.1:8000/admin` | البريد: `admin@akwadak.com`<br>كلمة المرور: `Admin123!ChangeMe` | كامل صلاحيات لوحة تحكم Filament |

---

## 🛠️ التثبيت والتشغيل المحلي (Quick Start)

### المتطلبات
- **PHP 8.4+** مع ملحقات: `bcmath`, `pdo_pgsql`, `redis`, `intl`, `mbstring`, `zip`.
- **Composer 2.x**.
- **Node.js 22+** و **npm**.
- **PostgreSQL 16+** و **Redis 7+**.

### خطوات التثبيت
```bash
# 1. تثبيت حزم PHP والـ Node
composer install
npm ci

# 2. إعداد ملف البيئة
cp .env.example .env
php artisan key:generate

# 3. تجهيز قاعدة البيانات وتوليد البيانات الأولية
php artisan migrate:fresh --seed

# 4. بناء أصول واجهة المستخدم (PWA Assets)
npm run build

# 5. تشغيل خادم التطوير
php artisan serve --host=127.0.0.1 --port=8000
```

يمكن أيضاً تشغيل خادم التطوير السريع للواجهة بـ `npm run dev` في طرفية منفصلة.

---

## 🧪 تشغيل حزم الاختبارات (Running Tests)

المشروع مغطى بحزم اختبارات شاملة على كافة المستويات:

```bash
# 1. اختبارات الباك إند (Pest PHP - 84 اختبار، 440 تأكيد)
./vendor/bin/pest

# 2. اختبارات مكونات الفرونت إند (Vitest)
npm run test

# 3. التحقق من توافق الأنواع (TypeScript Strict Check)
npm run typecheck

# 4. فحص وتنسيق الكود (Laravel Pint)
./vendor/bin/pint --test

# 5. اختبارات المتصفح الشاملة (Playwright E2E)
npx playwright test
```

> **ملاحظة:** يتم حفظ جميع لقطات شاشات اختبارات Playwright تلقائياً في المجلد `artifacts/screenshots/`.

---

## 🔌 كيفية إضافة مورد جديد (Adding a New Provider)

لإضافة مورد خارجي جديد (مثل مزود بطاقات أو شحن ألعاب):

1. أنشئ فئة جديدة تنفذ الواجهة `App\Domain\Providers\Contracts\ProviderInterface`:
   ```php
   namespace App\Domain\Providers\Adapters;

   use App\Domain\Providers\Contracts\ProviderInterface;
   use App\Domain\Providers\DTOs\PurchaseRequestDTO;
   use App\Domain\Providers\DTOs\PurchaseResultDTO;
   use App\Domain\Providers\DTOs\ProviderHealthDTO;

   class MyNewProviderAdapter implements ProviderInterface
   {
       public function purchase(PurchaseRequestDTO $request): PurchaseResultDTO { ... }
       public function checkStatus(string $providerReference): PurchaseResultDTO { ... }
       public function checkHealth(): ProviderHealthDTO { ... }
   }
   ```
2. قم بتسجيل المحول داخل `App\Domain\Providers\Services\ProviderRegistry`.
3. اضبط إعدادات الـ SKU والتكلفة من لوحة الإدارة في `Admin -> Provider Products`.
4. سيتكفل محرك التوجيه وقاطع الدائرة (`CircuitBreaker`) تلقائياً بإدخال المورد في معادلة المفاضلة والمراقبة الحية.

---

## 🧠 آلية عمل محرك التوجيه (Routing Engine)

يعمل المحرك (`OrderRoutingService`) وفق الخوارزمية التالية:
1. **التصفية المبدئية (Candidate Filtering)**:
   - استبعاد الموردين ذوي قاطع الدائرة المفتوح (`CircuitState::OPEN`).
   - استبعاد الموردين غير المتاحين بالمخزون (`available == false`).
   - استبعاد الموردين ذوي البيئة غير المتوافقة.
2. **احتساب النقاط (Score Calculation)**:
   - احتساب وزن السعر (الأقل تكلفة يحصل على النسبة الأعلى).
   - احتساب وزن استقرار المورد وتاريخ استجاباته.
   - إضافة أي أفضلية يدوية (`priority`) محددة من لوحة الإدارة.
3. **التنفيذ والتعامل مع الفشل**:
   - محاولة التنفيذ مع المورد الفائز بالترتيب الأول.
   - إذا كان الخطأ تصنيف **نقص مخزون أو عدم توفر مسبق** ➔ يسمح بالانتقال للمورد الثاني فوراً.
   - إذا كان الخطأ **انقطاع اتصال أو انتهاء مهلة بعد إرسال الأمر** ➔ يُمنع الانتقال لأي مورد ثانٍ منعاً للتكرار المالي، ويتحول الطلب لحالة `UNKNOWN` لمعالجته عبر المطابقة لاحقاً.

---

## 🎛️ لوحة التحكم التجريبية (Demo Scenario Controls)

يمكنك التوجه إلى: `http://127.0.0.1:8000/admin/demo-controls`  
لتجربة الحالات التالية فورياً وبدون إعادة تشغيل السيرفر:
- **NORMAL_SUCCESS**: تنفيذ فوري وناجح.
- **SLOW_SUCCESS**: محاكاة تأخر الاستجابة واستمرار شريط التقدم ثم النجاح.
- **OUT_OF_STOCK**: محاكاة نفاد الكمية ورؤية محرك التوجيه ينتقل تلقائياً للمورد البديل.
- **TIMEOUT_UNKNOWN**: محاكاة انقطاع الاتصال بعد الطلب ودخول الطلب في مرحلة المعالجة الحذرة.
- **تبديل قاطع الدائرة**: فصل (`Trip`) قاطع دائرة أي مورد يدويًا لمشاهدة استبعاده الفوري من التوجيه.

---

## 🖨️ الطباعة الحرارية (Thermal Printing 58mm)

- تدعم نافذة الإيصال المعاينة المباشرة المخصصة للطابعات الحرارية مقاس **58 مم** و **80 مم**.
- يتم إخفاء أزرار الواجهة تلقائياً في أمر الطباعة عبر شريحة CSS `@media print`.
- يتم تضمين باركود الطلب، الرمز التسلسلي، كود التفعيل، وتنبيه البيئة التجريبية بشكل منسق يضمن عدم تشوه الخطوط.

---

## 🔒 الأمان وتدقيق العمليات (Security & Audit)

- **تشفير الأكواد**: تخزن الأكواد الرقمية مشفرة بـ `AES-256-CBC` ولا تفك شفرتها إلا عند طلب الكشف المعتمد.
- **حجب السجلات**: لا تظهر أرقام البطاقات، كلمات المرور، أو رموز PIN في سجلات الخادم (`laravel.log`).
- **سجل تدقيق شامل**: كل عملية دخول، خروج، كشف كود، نسخ، أو طباعة تسجل في جدول `audit_logs` مع عنوان IP وبصمة المتصفح.
