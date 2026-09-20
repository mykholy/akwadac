# Environment & DevOps

## Environments
- local
- demo/staging
- production

## Local Docker
Services:
- app/php
- postgres
- redis
- optional mailpit
- node can run host-side or containerized

## `.env.example`
Include:
- APP_ENV
- APP_URL
- DB
- REDIS
- SESSION
- QUEUE
- FILESYSTEM
- DEMO_MODE
- DEMO_PROVIDER_ENABLE flags
- provider credential placeholders
- SENTRY optional

Never commit real provider secrets.

## Demo environment
- demo providers enabled.
- real providers disabled by default.
- seeded demo merchant.
- demo banner/badge.
- safe fake vouchers.

## Production
- demo providers disabled.
- no demo topup route.
- secure cookies.
- HTTPS.
- queue workers via Horizon.
- scheduler configured.
- monitoring enabled.

## GitHub Actions
Jobs:
1. backend
   - composer install
   - Pint check
   - Larastan/PHPStan
   - Pest
2. frontend
   - npm ci
   - ESLint
   - TypeScript
   - Vitest
   - build
3. e2e
   - start services
   - migrate/seed test DB
   - run Playwright

## Health checks
Application:
- app health
- DB
- Redis
- queue optional
Do not expose secrets.

## Deployment docs
Document:
- migrate
- cache config/routes/views
- restart Horizon
- build assets
- scheduler
- rollback notes
