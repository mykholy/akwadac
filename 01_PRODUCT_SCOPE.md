# Product Scope

## المستخدم الأساسي
Merchant / Retailer:
- بقالة.
- مكتبة.
- محل موبايل.
- محل PlayStation/Gaming.
- نقطة بيع لديها خدمات شحن أو مدفوعات.

## Problem
التاجر يريد بيع منتجات رقمية من مكان واحد بدون التعامل المباشر مع عدة موردين أو حفظ أكواد يدويًا.

## Core Value
- Catalog واحد.
- رصيد واحد.
- أسعار واضحة.
- ربح واضح.
- شراء سريع.
- كود/شحن مباشر.
- طباعة إيصال.
- History.
- موردون متعددون خلف الكواليس.

## Merchant Home
يجب أن يرى:
- الترحيب.
- الرصيد.
- "رصيد تجريبي" badge.
- زر شحن الرصيد.
- الأقسام.
- الأكثر طلبًا.
- آخر العمليات.
- منتجات مقترحة.

## Pricing
التاجر يرى:
- `تكلفتك`
- `سعر البيع المقترح`
- `ربحك المتوقع`

لا يرى:
- Provider cost.
- Provider name.
- Routing score.

## Product Types
### Voucher
يرجع:
- code
- serial
- expiry optional

### Direct Top-up
يتطلب:
- player/account/mobile identifier
- server optional
ثم يرجع transaction reference/status.

## Delivery
Voucher:
- Reveal
- Copy
- Print
- Optional share action

Direct top-up:
- Success receipt
- Transaction reference

## Demo balance
أول Merchant Demo:
- 100 EGP demo balance.
- غير قابل للسحب.
- يستخدم فقط في Demo catalog.
- ledger entry من type `demo_bonus`.

## Out of scope initially
- Real payment gateway.
- Credit/BNPL.
- Full KYC.
- Complex accounting.
- Native apps.
- Loyalty.
- Advanced BI.
- Automated WhatsApp Business API.
