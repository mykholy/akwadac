# Demo Engine

## Goal
Simulate a convincing end-to-end product without calling real supplier APIs.

## Principle
Demo Providers implement the exact same Provider Contract as production providers.

Create:
- DemoProviderA
- DemoProviderB
- DemoProviderC

## Seeded catalog
At minimum:
### Gaming
- PUBG 60 UC
- PUBG 325 UC
- Free Fire package
- PlayStation 10 USD
- PlayStation 20 USD
- Xbox 10 USD
- Steam 10 USD
- Razer Gold

### Gift Cards
- Google Play
- Apple
- Amazon-like generic shopping voucher if licensing/branding assets are unavailable

### Entertainment
- Netflix-like generic entertainment voucher if needed

### Direct Top-up
- PUBG Player ID
- Free Fire Player ID
- Mobile recharge demo

Use safe local demo assets if brand assets are not available.

## Demo pricing
Each provider gets slightly different costs.
Example:
Product X:
- A = 42.50
- B = 41.90
- C = 43.20

## Scenario engine
Scenarios:
- NORMAL_SUCCESS
- SLOW_SUCCESS
- PENDING_THEN_SUCCESS
- OUT_OF_STOCK
- CONFIRMED_FAILURE
- TIMEOUT_UNKNOWN
- PROVIDER_UNAVAILABLE

Do not use uncontrolled `rand()` for critical demonstrations.

Use deterministic behavior:
- scenario configured per provider/product
or
- seeded from order id.

## Voucher generation
Generate demo-only codes with clear internal/demo semantics.
Example:
`DEMO-PSN-K8Q2-H72P`

Store encrypted.
Do not claim code is redeemable externally.

## Direct top-up
Return:
- success/pending
- demo reference
- target identifier masked in UI

## Demo admin controls
Allow admin to set per provider:
- enabled
- scenario
- latency range
- product availability
- cost
- manual priority

## Safety
Production env must not enable Demo Providers.
Demo env must not enable real Providers by default.
