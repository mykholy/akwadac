# Filament Admin

## Auth
Separate admin guard or admin role.
Require secure login.
2FA optional MVP but recommended if easy.

## Dashboard
Cards:
- merchants count
- orders today
- success rate
- pending/unknown orders
- wallet totals
- provider health

## Merchants
- list/search
- create merchant
- activate/suspend
- add demo balance
- view wallet
- view orders
- view audit
- reset password workflow

## Catalog
- categories CRUD
- brands CRUD
- products CRUD
- product type
- images
- active state
- metadata fields

## Providers
- list
- environment
- enabled
- health
- rolling success
- latency
- balance snapshot
- circuit state
- manual priority

## Provider Product Mapping
- internal product
- provider
- SKU
- provider cost
- currency
- availability
- metadata

## Pricing
- default markup
- product override
- merchant override optional
- suggested retail rule

## Orders
View:
- order number
- merchant
- product
- current status
- status history
- wallet reservation/settlement
- provider routing decision
- attempts
- fulfillment status

## Routing Debug
Show:
- candidates
- reject reason
- scores
- selected provider
- attempts

## Demo Controls
- provider scenario
- artificial latency
- stock toggle
- cost edit
- circuit toggle

## Audit
Search:
- actor
- merchant
- event
- subject
- date
