# Providers & Routing

## Provider Contract
Create a strict interface with DTOs.

Suggested methods:
- `getBalance(): ProviderBalance`
- `quote(ProductRequest): ProviderQuote`
- `purchase(PurchaseRequest): ProviderPurchaseResult`
- `getOrderStatus(string $reference): ProviderOrderStatus`
- `healthCheck(): ProviderHealth`

Optional catalog sync:
- `getCatalog(): ProviderCatalog`

## Provider result status
Normalize all providers to:
- SUCCESS
- PENDING
- UNKNOWN
- FAILED
- OUT_OF_STOCK
- UNAVAILABLE

## Candidate filters
Exclude providers when:
- inactive
- wrong environment
- product mapping disabled
- product unavailable
- circuit open
- insufficient provider balance if known
- unsupported region/currency
- hard maintenance flag
- health below hard threshold

## Scoring
Configurable weighted score, default example:
- cost: 45%
- rolling success rate: 25%
- latency: 10%
- provider balance confidence: 10%
- manual priority: 10%

Normalize metrics before scoring.

## Product-specific override
Admin can:
- prefer provider for a product
- disable mapping
- change manual priority

## Failover
Allowed only for:
- confirmed unavailable before purchase
- confirmed out-of-stock before purchase
- confirmed failed purchase where provider guarantees non-execution

Not allowed immediately after:
- timeout after purchase request
- ambiguous network disconnect
- 5xx with unclear execution semantics

Those cases become UNKNOWN/PENDING and require reconciliation.

## Circuit breaker
Maintain:
- CLOSED
- OPEN
- HALF_OPEN

Open based on configurable consecutive failure or rolling threshold.
Demo must include circuit behavior tests.

## Routing observability
Admin order details should show:
- eligible providers
- rejected providers + reason
- calculated score
- selected provider
- provider attempts
- latency/status

Merchant never sees this.
