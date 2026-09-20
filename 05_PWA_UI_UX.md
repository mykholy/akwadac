# Merchant PWA UI/UX

## General
- Arabic RTL.
- Mobile-first.
- 390px baseline.
- Clean retail feel.
- No desktop-dashboard look.
- Bottom navigation fixed.

## Bottom navigation
1. الرئيسية
2. المنتجات
3. العمليات
4. الرصيد
5. المزيد

## Login
Fields:
- رقم الموبايل
- كلمة المرور
Actions:
- دخول
- نسيت كلمة المرور (can be informational in MVP)

States:
- invalid credentials
- rate limited
- disabled merchant

## Home
Header:
- Akwadak logo
- merchant/user name
- notification icon optional

Wallet card:
- balance
- "رصيد تجريبي"
- top-up button

Sections:
- categories horizontal/grid
- popular products
- recent orders
- search entry

## Products
- search input
- category chips
- optional country filter
- cards with:
  - image
  - product name
  - denomination
  - "تكلفتك"
  - suggested retail
  - expected profit
  - availability badge
  - buy CTA

## Product Details
Voucher:
- image
- title
- region
- face value
- cost
- suggested retail
- expected profit
- purchase button

Direct top-up:
- same
- required fields:
  - Player ID / mobile / account ID
  - server/zone if needed

## Checkout
Show:
- product
- current balance
- merchant cost
- balance after purchase
- warning if insufficient
- confirm button

Prevent accidental double tap:
- disable after first submit
- still rely on backend idempotency

## Processing
Show step UI:
- تم استلام الطلب
- تم حجز الرصيد
- جاري التنفيذ

Poll order status.
Do not expose provider.

## Success Voucher
Show:
- success icon
- product
- order number
- code reveal section
- copy
- print
- optional share

After reveal:
- code masked in future history views.

## Success Direct Top-up
Show:
- success
- order number
- masked target identifier
- package
- completed state
- receipt/print

## Pending
Message:
"العملية قيد التنفيذ. لا تقم بإعادة الطلب."
Show order number.

## Failed
Message:
"لم نتمكن من تنفيذ العملية."
If funds released:
"لم يتم خصم المبلغ من رصيدك."

## Wallet
- available balance
- reserved balance optional
- top up button
- ledger history
- type labels

## Orders
Tabs:
- الكل
- ناجحة
- معلقة
- فاشلة

Card:
- product
- amount
- status
- date
- order number

## Receipt
Printable 58mm CSS.
Contains:
- Akwadak
- product
- code if authorized view
- serial optional
- order number
- timestamp
- demo disclaimer when is_demo=true

## PWA
- manifest
- icons
- standalone display
- theme metadata
- install prompt where supported
- offline fallback only for safe static shell
- never cache transactional responses

## Accessibility
- 44px+ touch targets.
- labels on inputs.
- visible focus.
- acceptable contrast.
- meaningful error text.
