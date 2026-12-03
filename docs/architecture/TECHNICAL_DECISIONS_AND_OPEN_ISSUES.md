# Technical Decisions and Open Issues

## Architecture Decision Status

The owner-approved architecture baseline was recorded on 2026-12-03. The
previous open-decision recommendations below are resolved at the architecture
level. This approval does not authorize application implementation, database
changes, credentials, infrastructure configuration or production rollout.
Historical completion reports preserve the status recorded when those reports
were written.

The authoritative decision IDs, titles, rationale and implementation gates are
in the [Technical Decision Register](./TECHNICAL_DECISION_REGISTER.md).

## Finalized Architecture Baseline

- Separate central and tenant authorization. Use Spatie Laravel Permission for
  tenant custom roles/permissions within each tenant database; central
  Super Admin capabilities stay in a separate central authorization layer.
- Preserve permanent roles `super_admin`, `admin`, and `employee`. Developer is
  a designated central Super Admin identity, not another role or identity
  type. Tenant authorization never grants platform privileges.
- Separate Central/Tenant guards, providers, route/middleware boundaries,
  host-only sessions/cookies, logout and invalidation. Keep Central and Tenant
  API token domains separate; tenant tokens are tenant-bound and validated on
  every request.
- Use separate Central and Tenant cache namespaces. Tenant-specific keys
  include tenant identity; cache-store topology requires deployment-specific
  isolation validation.
- Resolve and validate tenant context for each request and job. Tenant jobs
  carry an explicit tenant identifier, validate status, use a controlled
  connection lifecycle, clear context on completion and retain only sanitized
  diagnostics.
- Envelope-encrypt tenant database credentials with master keys outside the
  application database. Use an approved protected secret manager/KMS in
  production where available. Dedicated per-tenant runtime credentials are the
  default; runtime, migration, provisioning and Central Registry credentials
  remain separate.
- Keep provisioning, Central Registry, tenant migration and tenant runtime
  privilege scopes separate. Runtime accounts have no blanket DELETE. Any
  exception is table/operation-specific, documented and separately approved.
- Provisioning is idempotent, concurrency-safe and resumable. An organization
  becomes active only after database, metadata, migration, initialization and
  integrity checks succeed; initial Admin onboarding is secure and audited.
- Keep Central and Tenant password recovery separate. Resolve tenant through a
  verified organization identifier/domain; use hashed, expiring, single-use
  tokens, throttling, generic responses, session/token invalidation and audit.
- DNS TXT is the primary custom-domain ownership check. Verification, controlled
  approval, uniqueness, re-verification on ownership change and audit precede
  activation.
- Central reporting uses controlled orchestration and aggregate output by
  default. Detailed tenant data requires explicit authorization and audit.
  Break-glass detail access is denied until a separate emergency process is
  approved.
- Central migration orchestration tracks central state centrally and tenant
  migration history per tenant. Use locks and resumable/idempotent execution;
  production changes are forward-only. Verified recovery points and explicit
  approval are required before destructive changes.
- Keep Central/tenant backup and recovery separate, encrypted, off-site,
  retention-controlled and verified through scheduled restore drills. Provisional
  objectives are RPO 24 hours and RTO 8 hours, pending infrastructure validation
  and successful restore testing.
- The Tenant DB owns `organizations.first_session_activated_at`; there is no
  duplicate authoritative Central marker. Restore reconciliation uses tenant
  data and preserves transactional, concurrency-safe activation.
- Use a Modular Monolith, not microservices, for the initial implementation.
  Attendance is the first module. Future modules have explicit boundaries,
  contracts, organization-level enablement and integrated permissions.
- Enforce at-most-one Developer identity at schema level. Zero identities are
  valid before secure bootstrap; exactly one is required after successful
  bootstrap. Preserve the owner-approved WebAuthn passkey policy in TDR-003
  and TDR-018.

## Register Reconciliation

All 18 existing TDR entries were reviewed. Fifteen entries that were previously
pending owner approval are now owner-approved at the architecture level. Two
were already owner-approved and one was previously finalized:

| TDR | Decision title | Status after approval |
|---|---|---|
| TDR-001 | Authorization and Spatie Permission | Owner-approved architecture |
| TDR-002 | Central and Tenant Authentication | Owner-approved architecture |
| TDR-003 | MFA | Previously owner-approved; unchanged |
| TDR-004 | Tenant Credential and Secret Management | Owner-approved architecture |
| TDR-005 | MySQL Least-Privilege Accounts | Owner-approved architecture; SQL/operations gated |
| TDR-006 | Domain and Organization Verification | Owner-approved architecture |
| TDR-007 | Password Reset and Account Recovery | Owner-approved architecture |
| TDR-008 | Tenant Migration and Rollback | Owner-approved architecture; execution gated |
| TDR-009 | Cross-Tenant Reporting | Owner-approved architecture; detail access gated |
| TDR-010 | Queue and Background Tenant Context | Owner-approved architecture; execution gated |
| TDR-011 | Backup and Disaster Recovery | Owner-approved architecture; targets provisional |
| TDR-012 | First-Session Marker Ownership | Owner-approved architecture |
| TDR-013 | Developer Account Uniqueness and Lifecycle | Previously finalized; unchanged |
| TDR-014 | Provisioning and Central Registry Credential Separation | Owner-approved architecture; credential operations gated |
| TDR-015 | Per-Tenant Runtime Credentials | Owner-approved architecture; credential operations gated |
| TDR-016 | Developer Singleton Schema | Owner-approved architecture; implementation gated |
| TDR-017 | Runtime DELETE Privilege Minimization | Owner-approved architecture; table-specific operations gated |
| TDR-018 | Developer WebAuthn Passkey Policy | Previously owner-approved; unchanged |

Modular Monolith boundaries are finalized in
[`MODULAR_APPLICATION_ARCHITECTURE.md`](./MODULAR_APPLICATION_ARCHITECTURE.md);
there is no separate TDR for that existing decision, and no TDR ID was added.

## Remaining Validation and Authorization Gates

These are not unresolved architecture approvals. They require real deployment
values, implementation review, testing or separate operational approval:

- Confirm Spatie package compatibility and tenant cache/registrar isolation
  before any authorized installation or implementation.
- Set token lifetimes, rotation schedule, throttling, cookie attributes and
  deployment hostname behavior before enabling authentication/API flows.
- Validate cache-store topology and isolation controls for the deployment.
- Validate secret-manager/KMS availability, key custody, rotation and recovery.
- Prepare a separate least-privilege SQL plan and obtain explicit approval
  before creating users, changing passwords or grants.
- Validate domain DNS/provider operations and controlled activation ownership.
- Define retention periods against legal and business requirements; choose
  backup tooling and verify the provisional RPO/RTO with infrastructure
  capacity and restore drills before production use.
- Define and approve the emergency break-glass procedure before any exceptional
  detailed tenant-data access.
- Approve migration run windows, retry limits, restore procedures and each
  destructive recovery operation separately.
- Validate final schema, bootstrap, credential and module implementation details
  in an explicitly authorized phase.

## Authorization Boundary

Architecture approval and documentation completion do not authorize
application code, schema creation, migrations, MySQL users/grants, credential
generation/rotation, actual tenant provisioning, WebAuthn implementation,
deployment, destructive recovery or Phase 2. Each remains subject to its
separate implementation, security or operational approval gate. Git remains
the official source-code version-control workflow; database disaster recovery
is separate.
