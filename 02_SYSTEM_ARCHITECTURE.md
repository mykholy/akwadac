# System Architecture

## High-level
Merchant PWA
→ Laravel Application
→ Catalog / Pricing / Wallet / Orders
→ Routing Engine
→ Provider Adapters
→ External Providers

## Architecture style
Modular Monolith.

Suggested namespace:
- `App\Domain\Merchants`
- `App\Domain\Catalog`
- `App\Domain\Pricing`
- `App\Domain\Wallet`
- `App\Domain\Orders`
- `App\Domain\Providers`
- `App\Domain\Routing`
- `App\Domain\Fulfillment`
- `App\Domain\Audit`

## Boundaries
### Catalog
Owns:
- categories
- brands
- canonical products
- product metadata

### Provider
Owns:
- provider credentials/config
- provider SKU mapping
- provider cost
- provider availability
- provider balance snapshot
- provider health metrics

### Pricing
Owns:
- merchant price
- suggested retail
- markup rules
- optional merchant-specific rules

### Wallet
Owns:
- available
- reserved
- immutable ledger
- reservation/release/settlement

### Orders
Owns:
- lifecycle
- state machine
- purchase request
- provider attempts
- idempotency

### Routing
Owns:
- candidate selection
- eligibility
- scoring
- selection
- fallback policy

### Fulfillment
Owns:
- voucher storage/reveal
- direct top-up response
- receipt view model

## Request flow
1. Merchant requests quote/product.
2. App shows merchant price.
3. Merchant confirms.
4. Transaction:
   - lock wallet
   - validate available balance
   - create order
   - reserve balance
5. Dispatch `ProcessOrderJob`.
6. Routing engine selects provider.
7. Provider adapter executes.
8. Result maps to SUCCESS/PENDING/UNKNOWN/FAILED.
9. Wallet settlement or release occurs.
10. Fulfillment generated.
11. UI polls until terminal state.

## PWA
Cache only static assets.
Do not cache:
- wallet
- order status
- vouchers
- checkout
- auth-sensitive pages

## Realtime
MVP: polling.
Later optional: Reverb/Echo.

## Storage
- Product images via filesystem abstraction.
- Voucher secrets encrypted in DB.
- Do not store voucher codes in logs.
