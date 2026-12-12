# Architecture decisions

These records describe project-level choices. Machine names, network addresses, local filesystem paths, service-account details, and credential values are deliberately excluded.

## DEC-001: Foundation-first scope

Build a secure, multilingual SaaS foundation before product workflows. Phase 0 establishes tenancy, health/readiness, quality checks, and the accessible design baseline. Phase 1 remains out of scope until Gate 0 evidence is complete.

## DEC-002: Health is separate from readiness

`GET /healthz` answers whether the application process can serve a request. `GET /readyz` separately checks database/schema and database-backed dependencies. Both return generic status only; neither exposes exception, connection, or credential details.

## DEC-003: Use supervised database queue workers

The maintained Windows path uses Laravel's database queue and a supervised worker. Horizon is not part of the dependency set. Reverb is also a separately supervised process. A worker must have a clear restart and shutdown policy.

## DEC-004: Keep a portable quality baseline

Use PHPUnit, Pint, PHPStan/Larastan, ESLint, and Vite. CI runs on a Linux runner with SQLite for automated tests and PHP 8.3/Node 24 for the current compatibility baseline.

## DEC-005: Keep secrets out of the repository

`.env` is ignored. `.env.example` is documentation with blank application/provider secrets, not a source of usable credentials. Generate unique credentials for each local or hosted environment; never copy runtime secrets into logs, docs, or tests.

## DEC-006: Container files are optional development templates

The Windows development path is native and does not use Docker or Compose. Container files are optional templates for non-Windows development only; they are not a production deployment recommendation and are not the canonical runtime.

## DEC-007: Treat deployment as environment-specific

Keep local services private by default. Public HTTP/TLS, reverse-proxy, and WebSocket origin settings require an explicit deployment design and must not be inferred from development configuration.

## DEC-008: PostgreSQL first; defer pgvector

PostgreSQL 16 is the intended relational database. Add pgvector only after the resource footprint, backup strategy, and operational requirements have been reviewed for the target environment.

## DEC-009: Do not equate a development host with production readiness

A successful local test or service check is not a production sign-off. Capacity, cold-start behavior, access controls, observability, backups, and recovery must be validated separately before production use.

## DEC-010: Use a least-privilege application database role

The application role must not own the database or have superuser, role-management, database-creation, or RLS-bypass privileges. Grant only the privileges required by the application and migrations.

## DEC-011: Keep CI reproducible and secretless

The GitHub Actions workflow runs formatting, static analysis, tests, frontend lint/build, and dependency audits without production credentials or service access. Workflow permissions stay read-only unless a future job documents a need for more.

## DEC-012: A client account is the tenant boundary

Model one client business/customer account as one tenant. Users and channel connections belong to that account through explicit membership and authorization. Agency/reseller access is explicit; it must not imply automatic visibility into client data.

## DEC-013: Tenant isolation is currently application-level

Tenant context, fail-closed scopes, tenant-qualified writes, tenant-aware jobs, cache keys, and private storage paths provide application safeguards. PostgreSQL Row-Level Security is not enabled. Raw SQL, query-builder bypasses, and deliberately unscoped access need explicit review.

## DEC-014: Redact logs, but never rely on redaction alone

Configured log channels and the emergency fallback redact common credential and private-payload fields before output. This is heuristic defense in depth. Application code must not log raw conversations, full webhook bodies, or unreviewed provider responses.

## DEC-015: Supervise Windows background processes

The Windows development path uses Task Scheduler for the database queue worker and Reverb rather than Horizon. Keep Reverb private until a trusted HTTPS origin and WebSocket access policy are deliberately configured.

## DEC-016: Keep object storage private and scoped

The development object store is S3-compatible, with private visibility and tenant-prefixed paths. Application access is bucket-scoped. Backup, restore, and failure-domain validation remain required before production use.

## DEC-017: Build an accessible bilingual design foundation

The current homepage is a design-system preview with English/Bangla copy, theme controls, semantic structure, visible focus, reduced-motion support, and local/system font fallbacks. Manual keyboard, screen-reader, and contrast review remains outstanding.

## DEC-018: Keep deployment no-cost and protect the existing ERP

Use the already-selected free DuckDNS route and free ACME certificate issuance; do not introduce paid DNS, hosting, or proxy services. The existing ERP site and IIS bindings remain protected. Agent Desk ingress must be a separately reviewed host/SNI route with a tested rollback, and no host changes or cold-start validation occur without an approved maintenance window. The temporary Quick Tunnel is preview-only. Keep DNS credentials in an OS-protected store, never in the repository. See `docs/deployment-design.md` for the conditional Gate 0 draft.
