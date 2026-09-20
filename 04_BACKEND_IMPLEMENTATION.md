# Backend Implementation Tasks

## Auth
- Mobile + password login.
- Session auth with HttpOnly secure cookie.
- Rate limit login.
- Merchant active check.
- Logout.
- Current user endpoint/page props.
- Authorization policies.

## Catalog
- Category listing.
- Search.
- filters:
  - category
  - brand
  - country
  - type
- Product details.
- Availability based on at least one eligible provider mapping.
- No provider info exposed.

## Pricing
Implement:
- provider effective base cost selection for pricing source.
- merchant markup.
- suggested retail.
- expected profit.

Output:
- merchant_cost
- suggested_retail_price
- expected_profit
- currency

Pricing should be deterministic and testable.

## Wallet
Services:
- `CreditWallet`
- `ReserveFunds`
- `ReleaseReservation`
- `SettleReservation`
- `RefundOrder`

All within DB transactions.
Use row lock.
Create ledger row for every mutation.
Reject insufficient funds.

## Orders
Create state machine:
- CREATED
- BALANCE_RESERVED
- ROUTING
- PROCESSING
- PENDING
- UNKNOWN
- SUCCESS
- FAILED
- REFUNDED
- RECONCILED

Enforce allowed transitions.

## Order creation
Input:
- product id
- product-specific payload
- idempotency key

Flow:
- validate product
- validate input
- calculate price
- lock wallet
- reserve
- create order
- dispatch processing job
- return order

Same idempotency key:
- return existing order
- never create duplicate

## Processing job
- state ROUTING
- call routing engine
- create provider_attempt
- state PROCESSING
- execute provider
- map result
- settle wallet on success
- pending/unknown reconciliation
- release on confirmed failure

## Reconciliation job
For PENDING/UNKNOWN:
- query provider status
- use bounded retries with backoff
- never duplicate purchase
- finalize success/failure
- log history

## Fulfillment
Voucher:
- save encrypted code/serial
- first reveal endpoint
- masked history
- re-reveal auth/PIN
- audit logs

Direct top-up:
- receipt-ready completion data
- provider reference hidden from merchant if desired; internal reference separate

## API/Inertia endpoints
Recommended:
- login/logout
- home
- products index
- product show
- order create
- order show/status
- order history
- voucher reveal
- receipt
- wallet
- wallet transactions
- demo top-up only in demo env

## Jobs
- ProcessOrderJob
- ReconcileOrderJob
- RefreshProviderHealthJob
- optional SyncProviderCatalogJob

## Events
- OrderStatusChanged
- WalletChanged
- VoucherRevealed
- ProviderCircuitChanged

## Audit
Log:
- login
- logout
- order created
- wallet adjustment
- code reveal/re-reveal
- print/reprint
- admin edits
