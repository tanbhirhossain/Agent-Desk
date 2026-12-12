# AgentDesk

A foundation for a bilingual AI-assisted sales and customer-support workspace for businesses in Bangladesh.

AgentDesk is a planned multi-tenant SaaS for Messenger, Instagram, WhatsApp Cloud API, and website chat. Product copy is intended to support Bangla, English, and Banglish conversations, grounded in verified commerce data and safe human handoff.

## Project status

This repository contains the **Phase 0 foundation**, not a finished product or production deployment. The homepage is an accessible design-system preview. Authentication flows, channel integrations, customer inboxes, and sales workflows are not yet implemented. Gate 0 remains open; Phase 1 has not started.

## Architecture baseline

- Laravel 13 on PHP 8.3 or later; PostgreSQL 16 is the intended application database.
- Tenant scoping is enforced in application code for the current foundation. PostgreSQL Row-Level Security is not enabled, and raw SQL or deliberately unscoped queries require additional review.
- The Windows-native development path uses database-backed cache, sessions, and queues, with Task Scheduler supervision for the queue worker and Reverb.
- Local S3-compatible object storage uses private, tenant-prefixed paths and least-privilege access.
- Automated tests use in-memory SQLite. The CI workflow targets Ubuntu 24.04, PHP 8.3, and Node.js 24.
- Container files are optional development templates and are not the maintained Windows runtime or a production deployment recipe.

## Local development

Prerequisites: PHP 8.3+, Composer 2, Node.js 24/npm, and a local development database. PostgreSQL 16 with `pdo_pgsql` is used for database integration; the automated test suite uses `pdo_sqlite`.

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
npm ci
npm run build
```

Configure `.env` for a disposable development database before running migrations or starting the web server. Keep `.env` and any generated credentials out of Git. Then, for a local-only preview:

```powershell
php artisan migrate
php artisan serve --host=127.0.0.1
```

Do not point these commands at a production or shared database. The example environment intentionally leaves application and provider secrets blank.

## Quality checks

```powershell
composer test
composer format-check
composer analyse
npm run lint
npm run build
npm audit --audit-level=high
```

On a prepared Windows development host, `scripts/check-foundation.ps1` runs the read-only foundation checks. `scripts/provision-runtime-tasks.ps1` changes local accounts, ACLs, user rights, and scheduled tasks; review it first and run it only on a dedicated test host. `scripts/boot.ps1` starts/checks that Windows-native runtime. The optional container helper is not for Windows.

## Security notes

- Never commit `.env`, credentials, private keys, or generated service configuration. `.env.example` contains empty secret fields.
- Container defaults, where present, are for isolated local development only. Do not reuse them in a shared or production environment; published ports are intended to stay on loopback.
- `/healthz` is a process liveness check. `/readyz` reports generic dependency status and does not return connection details.
- Log redaction is heuristic defense in depth, not complete data-loss prevention. Never log raw customer conversations or unreviewed webhook payloads.
- Tenant isolation is application-level in this foundation, not a database security boundary.

## License

This repository is publicly visible but proprietary. All rights are reserved; no permission to use, copy, modify, or distribute the code is granted unless separately authorized in writing.

## Remaining Gate 0 work

Hosted CI evidence, deployment-specific HTTPS/WSS and access controls, a cold-start validation in an approved maintenance window, object-storage backup/recovery validation, and a manual keyboard/screen-reader/contrast review remain outstanding. No production-readiness claim is made.
