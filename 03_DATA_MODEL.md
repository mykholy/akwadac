# Data Model

استخدم PostgreSQL migrations مع foreign keys, unique constraints, indexes.

## merchants
- id ULID/UUID
- name
- phone
- status enum(active,suspended)
- is_demo boolean
- timestamps

Indexes:
- unique phone

## merchant_users
- id
- merchant_id
- name
- phone
- password
- role enum(owner,staff)
- pin_hash nullable
- last_login_at
- timestamps

Constraints:
- unique(phone)
- FK merchant_id

## wallets
- id
- merchant_id unique
- currency char(3) default EGP
- available_balance NUMERIC(20,6)
- reserved_balance NUMERIC(20,6)
- timestamps

Check:
- available_balance >= 0
- reserved_balance >= 0

## wallet_transactions
Append-only.
- id
- wallet_id
- type enum(demo_bonus,credit,reserve,release,debit,refund,adjustment)
- amount NUMERIC(20,6)
- currency
- reference_type
- reference_id
- balance_available_after NUMERIC(20,6)
- balance_reserved_after NUMERIC(20,6)
- metadata jsonb
- created_at

Indexes:
- wallet_id, created_at
- reference_type, reference_id
- type

No update/delete through app services.

## categories
- id
- name_ar
- name_en nullable
- slug
- icon/image
- sort_order
- active

## brands
- id
- name
- slug
- image
- active

## products
Canonical catalog.
- id
- category_id
- brand_id nullable
- name_ar
- name_en nullable
- slug
- product_type enum(voucher,direct_topup)
- country_code nullable
- face_value NUMERIC(20,6) nullable
- face_currency char(3) nullable
- image
- active
- metadata jsonb
- timestamps

## providers
- id
- code unique
- name internal
- environment enum(demo,production)
- active
- manual_priority integer
- config encrypted/json or config ref
- timestamps

## provider_products
- id
- provider_id
- product_id
- provider_sku
- provider_cost NUMERIC(20,6)
- cost_currency
- available boolean
- provider_metadata jsonb
- last_synced_at nullable
- timestamps

Unique:
(provider_id, provider_sku)
(provider_id, product_id) if mapping is one-to-one; otherwise use extra dimension key.

## pricing_rules
- id
- product_id nullable
- merchant_id nullable
- markup_type enum(fixed,percentage)
- markup_value NUMERIC(20,6)
- suggested_retail_markup nullable
- priority
- active
- timestamps

## orders
- id ULID/UUID
- order_number unique human readable
- merchant_id
- merchant_user_id
- product_id
- status enum
- product_type
- merchant_cost NUMERIC(20,6)
- currency
- input_payload jsonb encrypted where needed
- idempotency_key
- selected_provider_id nullable
- provider_reference nullable
- is_demo boolean
- created_at
- updated_at
- completed_at nullable

Unique:
(merchant_id,idempotency_key)

Indexes:
merchant_id, created_at
status
product_id
selected_provider_id

## order_status_history
- id
- order_id
- from_status nullable
- to_status
- reason nullable
- metadata jsonb
- created_at

## provider_attempts
- id
- order_id
- provider_id
- attempt_number
- status enum(created,sent,success,pending,unknown,failed,reconciled)
- provider_reference nullable
- request_fingerprint
- started_at
- finished_at nullable
- latency_ms nullable
- error_code nullable
- error_message_sanitized nullable
- metadata jsonb
- timestamps

Never store secrets/voucher code here.

## voucher_codes
- id
- order_id unique
- code_encrypted
- serial_encrypted nullable
- expiry_at nullable
- revealed_at nullable
- first_revealed_by nullable
- timestamps

## code_reveal_logs
- id
- order_id
- merchant_user_id
- action enum(first_reveal,re_reveal,copy,print,reprint)
- device/session metadata
- created_at

## provider_health_metrics
- id
- provider_id
- success_rate_rolling NUMERIC(8,5)
- latency_ms_p50
- latency_ms_p95
- balance_snapshot NUMERIC(20,6) nullable
- circuit_state enum(closed,open,half_open)
- calculated_at

## audit_logs
- id
- actor_type
- actor_id
- merchant_id nullable
- event
- subject_type nullable
- subject_id nullable
- metadata jsonb sanitized
- created_at

## Important
- Encrypt voucher secrets.
- Encrypt sensitive direct top-up input where appropriate.
- Use casts/value objects.
- No money float anywhere.
