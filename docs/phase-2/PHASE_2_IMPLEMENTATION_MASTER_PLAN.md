# OrgSphere Phase 2 Implementation Master Plan

## Status and authority

This planning and readiness package itself does not grant blanket authorization
for code, database, credential, infrastructure, deployment, or operational
changes. Within Phase 2, the specifically authorized D1 Central Platform Database
Foundation work package is completed and formally owner-accepted as of
2026-12-06 (see [D1 implementation status](#d1-implementation-status) below).
D1 acceptance does not authorize any additional work package; any remaining
Phase 2 work and every later phase require their own explicit owner
authorization.

The approved architecture baseline is recorded in the
[Technical Decision Register](../architecture/TECHNICAL_DECISION_REGISTER.md).
The canonical phase numbers and existing acceptance gates remain in the
[Implementation Phase Roadmap](../architecture/IMPLEMENTATION_PHASE_ROADMAP.md).
This document maps work packages to that roadmap; it does not rename, reorder,
or replace its phases.

## Product and architecture baseline

- OrgSphere is a modular-monolith organization management platform.
- The Central Platform Database stores platform identities, organization and
  tenant registry metadata, provisioning state, and platform audit/monitoring
  data.
- Each organization has one separate tenant database. All of its branches share
  that database; there is no database-per-branch design.
- Automatic organization database provisioning is the approved direction, but
  its implementation and database operations are not authorized.
- Central platform responsibilities and tenant business data remain logically
  and technically separated.
- Permanent authorization roles are `super_admin`, `admin`, and `employee`.
  The Developer is a central identity with `super_admin` and the separate
  `platform.developer_console.access` capability. Developer Console is not a
  role. The Owner is an ownership designation, not another role.
- The Developer WebAuthn passkey policy and the Central/Tenant authentication
  boundary are approved architecture. Neither has been implemented.
- Attendance is the first planned business module. Other modules are future
  work, not existing functionality.
- No planned sequence below overrides a pending operational approval, the
  explicit owner-authorization gate, or the boundaries in the
  [Development Rules](../project/DEVELOPMENT_RULES.md).

## Scope boundary

### Included in this planning package

- Dependency-aware implementation sequencing mapped to canonical Phases 2-11.
- Readiness evidence and unresolved prerequisites.
- Central/Tenant schema and least-privilege implementation planning.
- Security, identity, authorization, testing, release, and recovery plans.
- Explicit owner approval and Git checkpoints.

### Excluded

- Application code, migrations, schemas, database connections or operations.
- MySQL users, grants, credentials, passkeys, secrets, or production settings.
- Package installation or changes to Composer/npm manifests or lockfiles.
- Tenant provisioning, authentication, attendance, or any other feature.
- Production deployment, backup creation, restoration, or infrastructure
  configuration.
- Changes to the canonical architecture decisions or phase roadmap.

## D1 implementation status

D1 Central Platform Database Foundation implementation is complete and
formally owner-accepted for the approved D1 development scope on 2026-12-06.
This D1 status does not declare the entire Phase 2 complete if independent
deliverables remain; any genuinely remaining independent Phase 2 deliverables
are separately gated, and whether any remain outside D1 requires owner
clarification.
The exact D1 account identities and database-scoped grants are recorded in
`D1_CENTRAL_DATABASE_IMPLEMENTATION_REPORT.md`. Tenant provisioning, tenant
accounts, authentication, RBAC, WebAuthn activation, Attendance, production
operations and secret/KMS integration remain deferred.
The D1 source inventory and Git/remote evidence were inspected. Live MySQL
grant, privilege, rollback/re-migration, and exact test-count results remain
**Previously reported** where raw evidence is unavailable. These evidence
limitations are accepted for D1 closure without being promoted to independent
verification. Production readiness is not approved. Phase 3 is not started and
awaits separate owner authorization; future modules remain deferred.

**D1 ACCEPTED — PHASE 2 D1 CLOSED WITH DOCUMENTED EVIDENCE LIMITATIONS**

## Phase 2 scope confirmation

Canonical Phase 2 is **Central Platform Database Foundation only**. WP2.1-WP2.3
plan Central persistence, Central schema, and its exit review. They do not
authorize the separate implementation areas below:

| Future area | Canonical phase | Boundary |
|---|---:|---|
| Tenant Database foundation and tenant provisioning | Phase 4 | One Tenant DB per organization; separately authorized and operationally gated |
| Central authentication and WebAuthn implementation | Phase 3 | Central identity only; approved passkey policy does not authorize implementation |
| Tenant authentication and RBAC | Phase 5 | Tenant identities and permissions only after validated tenant context |
| Developer Console | Phase 6 | Requires central authentication, Super Admin, separate capability, and audit |
| Organization and branch management | Phase 7 | Tenant-scoped organization data |
| Session management | Phase 8 | Tenant-scoped lifecycle and activation rules |
| Attendance | Phase 9 | First business module, only after its identity, organization, employee, and session dependencies |
| Other future business modules and reporting | Phase 10 | Individually scoped and separately approved |

Phase 2 may establish approved Central schema structures needed by later work,
but it does not activate authentication, WebAuthn, tenant connections,
provisioning, or business features. Every future phase requires its own
explicit owner authorization; no Phase 2 approval automatically authorizes a
later phase.

## Gate G0 - Authorization and readiness

**Objective:** Establish that a narrowly scoped implementation task can begin
safely.

**Dependencies:** Owner review of this plan and the
[Readiness Assessment](./PHASE_2_READINESS_ASSESSMENT.md), plus resolution or
explicit acceptance of applicable blockers.

**Scope and expected artifacts:** Owner approval for a named phase/sub-phase;
verified repository state; selected target environment; approved database,
credential, secret-management, backup, and recovery prerequisites where
applicable. This planning task creates documents only.

**Security and isolation:** Do not read `.env` contents or use unapproved
credentials. Do not connect to either database service. Preserve all unrelated
work. Do not introduce a tenant or central connection without a validated,
approved design.

**Database impact:** None during G0. Any future database operation requires
separate approval and a safe, isolated target.

**Tests and acceptance:** Owner has identified the exact authorized scope,
prerequisites, environment, test data, success criteria, and stop conditions.
Git status and upstream are understood; no unrelated changes will be staged.

**Recovery:** No implementation to roll back. If a prerequisite is missing,
stop and return the precise blocker; do not improvise credentials, grants, or
infrastructure.

**Approval and Git checkpoint:** Explicit, phase-specific owner authorization
is mandatory. Record the approved scope and baseline commit before work.

## Proposed implementation sequence

The work packages below preserve the canonical roadmap. Each later package
requires its own authorization; completing an earlier phase does not authorize
the next one.

### WP2 - Central Platform Database Foundation

Maps to canonical **Phase 2**. It is the only package that could be called
"Phase 2 implementation"; this planning document itself did not authorize it
(D1 was subsequently authorized separately and accepted on 2026-12-06, while any
remaining Phase 2 deliverables remain separately gated).

**Why first:** Central identity, organization registry, bootstrap state, and
migration history are prerequisites for tenant lifecycle and central
authentication. Building tenant features before these boundaries exist would
encourage unsafe shared-schema or hard-coded context shortcuts.

#### WP2.1 - Central persistence boundary and migration baseline

- **Objective:** Establish the approved Central DB boundary and a controlled,
  repeatable Central migration mechanism.
- **Scope:** Only after approval, define central migration paths/connections,
  configuration validation, deployment-only migration execution, and the
  initial schema acceptance harness. Do not create tenant databases or tenant
  routes in this sub-phase.
- **Dependencies:** G0 approvals; concrete, approved Central migration
  credential plan; verified disposable test database and recovery approach.
- **Expected components:** Central migration configuration, central schema
  migrations and test helpers, with names reviewed against the conceptual
  [Central Schema Design](../architecture/CENTRAL_DATABASE_SCHEMA_DESIGN.md).
- **Technical design:** Keep Central migration history and DDL separate from
  ordinary Central runtime access. Prefer forward-compatible migrations;
  enforce constraints in the database as well as application services.
- **Security and tenant isolation:** Runtime credentials cannot run DDL or
  access tenant DBs. Do not infer tenant identity from a database name or
  client-supplied value. No tenant database is configured at application
  startup.
- **Database impact:** Central DB only. Never run against production or an
  unverified database.
- **Tests and acceptance:** Empty-database install, migration ordering,
  constraints, repeatability, failure reporting, and runtime/migration
  privilege separation pass in isolated test infrastructure.
- **Recovery:** Prefer forward-fix. Before any destructive migration, require a
  verified backup and separately approved recovery plan; never use an automatic
  drop/recreate rollback.
- **Owner approval:** Named sub-phase authorization, Central connection
  strategy, exact SQL privileges, test target, and migration/recovery plan.
- **Git checkpoint:** Review and commit only central configuration, migration,
  and focused tests authorized for this sub-phase; inspect the full diff and
  preserve other work.

#### WP2.2 - Central registry, identity, and bootstrap schema

- **Objective:** Implement only the approved Central schema foundation.
- **Scope:** Central platform identities, capabilities, organization and
  tenant-database registry metadata, domain verification state, provisioning
  and migration status, platform audit/monitoring metadata, bootstrap state,
  Developer credential/recovery records, and the Developer singleton
  designation where approved by the schema review.
- **Dependencies:** WP2.1; schema-by-schema owner review; verified migration and
  backup strategy.
- **Expected components:** Central migrations, constraints, narrowly scoped
  data-access/services, and schema-focused tests. Avoid creating a second
  Developer role or storing tenant business transactions centrally.
- **Technical design:** Use opaque tenant identifiers; keep organization names
  and domains out of database-name construction. Enforce unique registry and
  singleton constraints in the database. Permit zero Developer designations
  before bootstrap but prevent more than one; successful bootstrap must verify
  exactly one.
- **Security and tenant isolation:** No plaintext tenant credentials, password
  or passkey secrets in logs; no tenant employee, attendance, punch, or other
  business rows in Central. Never treat a central registry record as proof that
  a tenant database is safe or active.
- **Database impact:** Central only. No account creation, grant execution, or
  tenant schema changes.
- **Tests and acceptance:** Required uniqueness, foreign-key, lifecycle,
  singleton-at-most-one, bootstrap-state, audit-secret exclusion, and migration
  failure tests pass.
- **Recovery:** Preserve the pre-migration Central recovery point; reconcile
  bootstrap and registry state before enabling dependent services.
- **Owner approval:** Schema details, singleton enforcement, audit retention,
  migration privilege SQL, and any bootstrap data handling.
- **Git checkpoint:** One reviewable schema/API boundary change per commit;
  include migration tests and an explicit schema diff.

#### WP2.3 - Central service boundary and Phase 2 exit review

- **Objective:** Verify Central persistence behavior without starting
  authentication or provisioning.
- **Scope:** Central registry and audit services, validation, error handling,
  structured logging, and authorized read/write boundaries for Phase 2 only.
- **Dependencies:** WP2.2 and approved Central runtime credential design.
- **Expected components:** Small platform services/actions and tests. Introduce
  repository abstractions only where they isolate a real persistence or
  infrastructure concern.
- **Security and tenant isolation:** Central services cannot read tenant
  business records; deny-by-default behavior and sanitized failures are
  required.
- **Database impact:** Central only.
- **Tests and acceptance:** Contract, authorization-boundary, transaction,
  failure, logging-redaction, and migration tests pass; no Phase 3 routes or
  passkey implementation is included.
- **Recovery:** Forward-fix schema and service behavior; restore only under the
  approved Central recovery procedure.
- **Owner approval:** Phase 2 acceptance review before authorization for Phase
  3.
- **Git checkpoint:** Final Phase 2 review commit/tag only if specifically
  authorized; verify remote state and release notes.

### WP3 - Platform Identity, Authentication, and Developer Passkeys

Maps to canonical **Phase 3**.

- **Objective:** Implement central authentication and platform authorization
  under the approved identity boundary.
- **Why here:** Central identity persistence from WP2 is a prerequisite; tenant
  identity cannot be safely introduced through the Central provider.
- **Scope:** Central Super Admin identity, one Developer identity, mandatory
  WebAuthn user verification, primary and separate backup passkeys, hashed
  single-use recovery codes, central session, capability checks, secure
  bootstrap, audit, re-verification, reset/recovery policy, throttling and
  lifecycle.
- **Dependencies:** Phase 2 acceptance; approved library/version and security
  review; operationally controlled bootstrap and recovery.
- **Expected components:** Central guards/providers/routes, passkey and
  recovery services, policies, audit events, isolated migrations, and tests.
- **Security and isolation:** `super_admin` and
  `platform.developer_console.access` are independent checks. No tenant
  membership or tenant authentication is created. Validate origin, Relying
  Party ID, challenge, nonce, signature, user verification, expiry, replay,
  rate limits, session invalidation, and account recovery.
- **Database impact:** Central identity/authentication tables only.
- **Tests and acceptance:** Full passkey lifecycle, wrong origin/RP ID, replay,
  missing user verification, recovery replay, singleton bootstrap races,
  revocation, session isolation, and sensitive-action step-up tests pass.
- **Recovery:** Approved controlled Developer recovery only; no second active
  Developer or password-only/SMS-only fallback.
- **Owner approval:** Phase 3 scope, library/version, bootstrap operator,
  recovery controls, token issuance policy, and security review.
- **Git checkpoint:** Separate commits for central auth baseline, WebAuthn
  lifecycle, and security fixes; each reviewed and remotely verified.

### WP4 - Organization Provisioning and Tenant Database Lifecycle

Maps to canonical **Phase 4**.

- **Objective:** Provision one isolated tenant database per organization and
  track it safely from request to verified Active state.
- **Why here:** Requires the Central registry and authorized central operator;
  tenant authentication must wait until the database lifecycle is verifiable.
- **Scope:** Idempotent organization creation, opaque tenant ID/name claim,
  database creation orchestration, encrypted connection metadata, tenant
  migrations, initial settings/roles, secure Owner onboarding, status/history,
  retries, concurrency, and partial-failure reconciliation.
- **Dependencies:** Phase 2 and 3 acceptance; explicit approval of concrete
  least-privilege SQL plan and operational grant changes; database topology,
  secret manager, TLS, backup/recovery, migration and rollback decisions;
  verified isolated test server.
- **Expected components:** Central state machine, isolated provisioning and
  registry clients, tenant migration runner, connection lifecycle manager, and
  failure audit.
- **Security and tenant isolation:** Separate Database Provisioning, Central
  Registry, Tenant Migration, Tenant Runtime and Backup/Restore credentials.
  Never combine server-level database creation privileges with Central
  application DML. Validate tenant identity/status before connecting. Do not
  auto-drop partial databases or business data.
- **Database impact:** Central metadata plus one specifically authorized tenant
  DB per organization; production operations remain separately gated.
- **Tests and acceptance:** Idempotency, parallel requests, duplicate claims,
  partial failures at every step, retry/resume, wrong database identity,
  migration failure, secret redaction, and cross-database privilege denials
  pass.
- **Recovery:** Keep partial state for reconciliation; retry safely or use an
  explicitly approved recovery/removal procedure. No automatic destructive
  cleanup.
- **Owner approval:** Concrete SQL plan, credentials and key custody, approved
  test server, provisioning limits, backup/restore gates, onboarding and
  production operation.
- **Git checkpoint:** Separate schema, state machine, migration runner, and
  security/negative-test commits.

### WP5 - Tenant Authentication and Tenant RBAC

Maps to canonical **Phase 5**.

- **Objective:** Authenticate Admin and Employee identities only inside one
  active, validated tenant.
- **Why here:** Requires repeatable provisioning and tenant DB lifecycle.
- **Scope:** Tenant guard/provider, tenant login/logout/reset, tenant custom
  roles/permissions using the approved Spatie direction, deny-wins policies,
  resource/branch rules, tenant session/cookie and cache separation, suspension
  and revocation.
- **Dependencies:** Phase 4; separately approved package/version; cache-store,
  session, email and recovery policy validation.
- **Expected components:** Tenant auth route group, context resolver, guard,
  policies, tenant permission services, cache namespace strategy, audit and
  tests.
- **Security and tenant isolation:** Resolve and validate tenant before guard
  queries; never trust a client tenant ID. Tenant roles cannot grant platform
  privileges. Clear context and connection on logout, error, and worker reuse.
- **Database impact:** Only the selected tenant DB after server validation.
- **Tests and acceptance:** Tenant isolation, guard boundary, suspension,
  revocation, permission-cache isolation, deny precedence, branch/resource
  scope and context cleanup pass.
- **Recovery:** Revoke the affected tenant sessions/credential only; do not
  modify Central identity state as a tenant recovery shortcut.
- **Owner approval:** Phase 5, package/version, tenant login/reset policy,
  token expiry, cookies/session store and permission model.
- **Git checkpoint:** Auth boundary, authorization rules, and tenant isolation
  test commits remain separate and reviewed.

### WP6 - Developer Console and Controlled Tenant Navigation

Maps to canonical **Phase 6**.

- **Objective:** Provide central aggregate monitoring and audited, authorized
  tenant navigation.
- **Why here:** Requires both central identity and validated tenant context;
  it must not become an alternative tenant identity.
- **Scope:** Aggregate organization/tenant health, provisioning/migration
  status, failed-job/error summaries, and tightly controlled detail access.
- **Dependencies:** Phases 3-5, explicit capability matrix, audit and privacy
  review.
- **Expected components:** Central Console routes/views/services, aggregate
  queries, tenant-selection workflow, and immutable audit events.
- **Security and tenant isolation:** Require central authentication,
  `super_admin`, and `platform.developer_console.access` independently.
  Validate each selected tenant server-side; aggregate by default. Never expose
  credentials.
- **Database impact:** Central reads plus authorized tenant aggregate reads
  only; no cross-tenant SQL joins.
- **Tests and acceptance:** Capability combinations, wrong/suspended tenant,
  audited tenant selection, redaction, and aggregate isolation pass.
- **Recovery:** Disable Console capability or affected navigation path without
  disabling tenant users or weakening central authentication.
- **Owner approval:** Phase 6, metrics/detail visibility, access logging and
  retention policy.
- **Git checkpoint:** Aggregate-only capability, sensitive detail path, and
  audit/test changes reviewed separately.

### WP7 - Organization, Branch, and Employee Management

Maps to canonical **Phase 7**.

- **Objective:** Establish tenant-local organization structure and employee
  records.
- **Why here:** Attendance requires stable employee, branch, department, and
  designation identities.
- **Scope:** Tenant organization settings, branches, departments, designations,
  employee master records, user linkage, import/validation only if separately
  approved, and branch/resource policies.
- **Dependencies:** Phase 5 tenant authentication/RBAC; tenant schema review.
- **Expected components:** Tenant module services, migrations, requests,
  policies, audit, and tests.
- **Security and tenant isolation:** Organization boundaries are mandatory;
  branch scope is enforced in services/policies, not just menus or routes.
- **Database impact:** Selected tenant DB only.
- **Tests and acceptance:** Uniqueness, lifecycle, branch scope, employee
  ownership, role restrictions, and audit history pass.
- **Recovery:** Use lifecycle/deactivation rather than destructive deletion;
  preserve relationships and history.
- **Owner approval:** Phase 7 data fields, import rules, retention, and
  authorized user-management flows.
- **Git checkpoint:** Organization, branch, employee, and policy increments
  have focused schema and feature tests.

### WP8 - Session Management

Maps to canonical **Phase 8**.

- **Objective:** Implement tenant-defined attendance periods and safe activation.
- **Why here:** Sessions depend on tenant employees and organization scope and
  are prerequisites for attendance transactions.
- **Scope:** `draft`, `scheduled`, `active`, `closed`; Admin-defined dates with
  no hardcoded January-December or April-March cycle; employee-session
  assignments; explicit Admin confirmation; activation marker and audit.
- **Dependencies:** Phase 7; tenant-local organization row and transaction/
  concurrency strategy.
- **Expected components:** Session module, activation transaction, overlap
  validation, assignment workflows, audit and tests.
- **Security and tenant isolation:** Inclusive overlap across every session
  state; zero active sessions before first activation; exactly one expected
  thereafter. Draft cannot receive attendance. Closed sessions are read-only
  except reasoned, audited correction. Previous assignments are suggestions
  only; no silent copying of attendance, punches, leave, or history.
- **Database impact:** Tenant DB only; `organizations.first_session_activated_at`
  is tenant-authoritative and set atomically with first activation.
- **Tests and acceptance:** Inclusive boundary dates, timezone, concurrent
  activation, transaction rollback, first marker persistence, assignment
  confirmation and closed-session correction tests pass.
- **Recovery:** Restore/reconcile session and marker from the same tenant
  recovery point; do not infer marker state from Central.
- **Owner approval:** Phase 8 date/timezone and correction policy details.
- **Git checkpoint:** Schema, activation transaction, and concurrency tests
  reviewed as a coherent unit.

### WP9 - Attendance, Punches, Leave, and Holidays

Maps to canonical **Phase 9** and is the first business module.

- **Objective:** Deliver a complete, auditable attendance workflow after its
  identity, organization, employee, and session prerequisites.
- **Why here:** Attendance depends on tenant authorization, employee/branch
  structure, assignments, and active session rules.
- **Scope sequence:** Attendance records/statuses; punch-in/out event history;
  authorized manual correction with reason and immutable prior values; leave
  and holiday integration within separately accepted boundaries; reports;
  audit and any explicitly approved API contract.
- **Dependencies:** Phases 5, 7, and 8; approved attendance policy and
  timezone/date rules.
- **Expected components:** Attendance module services, tenant migrations,
  policies, record and punch workflows, audit, UI/API only if authorized, and
  tests.
- **Security and tenant isolation:** All operations require validated tenant,
  employee, branch/resource, session and permission context. Preserve punch and
  correction history. Never allow draft-session attendance. Closed-session
  changes require the authorized reasoned correction path.
- **Database impact:** Tenant DB only; no attendance transactions in Central.
- **Tests and acceptance:** Duplicate/idempotent punches, status transitions,
  timezone/date edges, assignments, permission denial, correction history,
  leave/holiday boundaries, reports and cross-tenant denial pass.
- **Recovery:** Use tenant restore and append-only correction/audit evidence;
  do not rewrite or copy history across sessions.
- **Owner approval:** Phase 9 and attendance business rules, correction roles,
  rounding/grace periods, leave/holiday scope, and any API.
- **Git checkpoint:** Records/punches, correction workflow, leave/holiday
  boundaries, reports, and security fixes are separate reviewable commits.

GPS, geofencing, selfie attendance, payroll, and other future modules are not
part of the initial Attendance MVP. Extension points may be documented, but
implementation requires an explicit future scope and approval.

### WP10 - Reporting, Notifications, and Additional Modules

Maps to canonical **Phase 10**.

- **Objective:** Add only owner-selected read-oriented reporting and future
  modules after the core attendance workflow is stable.
- **Why here:** Reports and notifications depend on trustworthy tenant data and
  mature authorization/audit boundaries.
- **Scope:** Tenant-local reports, export authorization, notifications, and
  module activation contracts; new business modules are individually scoped.
- **Dependencies:** Phase 9 acceptance; privacy, retention, storage, and
  notification-channel review.
- **Expected components:** Reporting contracts/fan-out, tenant-safe exports,
  queue jobs, notification services, module contracts, and tests.
- **Security and tenant isolation:** Validate tenant and recipient at generation
  and delivery. Keep files private and tenant-namespaced. No cross-tenant
  distribution without an explicitly audited platform action.
- **Database impact:** Read-oriented tenant queries and approved aggregate
  snapshots; no cross-database joins.
- **Tests and acceptance:** Tenant-safe report filters, pagination, export
  access, queue context revalidation, notification recipient scope and cleanup
  pass.
- **Recovery:** Rebuild derived reports; retain authoritative tenant records;
  expire/revoke generated exports under an approved retention policy.
- **Owner approval:** Each module, report, data exposure, channel, retention,
  and any external service.
- **Git checkpoint:** One module or report contract per reviewed commit; no
  speculative future modules.

### WP11 - Security, Performance, Observability, and Deployment

Maps to canonical **Phase 11**.

- **Objective:** Demonstrate operational and security readiness before any
  production commitment.
- **Why last:** Meaningful load, restore, monitoring, and security evidence
  requires the authorized system and workflows to exist.
- **Scope:** Threat-model validation, performance/load testing, metrics/logging,
  deployment automation, operational runbooks, backup scheduling and restore
  rehearsal, disaster recovery and release criteria.
- **Dependencies:** Prior approved features; production topology, providers,
  budgets, retention, access control, and operational owners selected.
- **Expected components:** Deployment and operations configuration, dashboards,
  alerts, runbooks, security evidence, restore reports and release checklist.
- **Security and tenant isolation:** Minimize secrets and privileges; redact
  logs; audit central and tenant actions; verify tenant boundaries under load,
  worker reuse, failover, backup restore, and key loss.
- **Database impact:** Separate Central and per-tenant backup/restore plans;
  production schema changes are forward-only absent separately approved
  recovery.
- **Tests and acceptance:** Security review, load/capacity thresholds, restore
  rehearsal, access-control audit, failure injection, and recovery objectives
  are evidenced and owner-accepted.
- **Recovery:** Follow approved Central, tenant, storage, and key recovery
  runbooks. Provisional RPO 24 hours and RTO 8 hours are targets to validate,
  not achieved commitments.
- **Owner approval:** Production owner approval, selected infrastructure,
  final RPO/RTO and retention, restore evidence, and deployment authorization.
- **Git checkpoint:** Release candidate is tagged only after full review,
  signed/approved change record as required, push verification, and rollback/
  recovery runbook review.

## Cross-cutting engineering rules

### Application structure

Use the approved Modular Monolith direction. Keep `Platform` responsibilities
and tenant modules explicit; the illustrative layout in
[Modular Application Architecture](../architecture/MODULAR_APPLICATION_ARCHITECTURE.md)
is not an existing project structure or a required exact directory tree.
Controllers remain transport-focused; domain behavior belongs in focused
actions/services. Add repositories only to isolate a real infrastructure
boundary. Define naming, validation, failure semantics, logging redaction, and
audit contracts during the authorized phase design.

### Database and tenant context

Use one Central DB and one Tenant DB per organization. Branches share their
organization's Tenant DB. Resolve tenant context server-side, validate active
status and database identity before connecting, and clear connection/context
on request completion, exception, logout, and every queue job. Tenant
migrations are independently tracked and resumable. See the
[Database Implementation Plan](./PHASE_2_DATABASE_IMPLEMENTATION_PLAN.md).

### Identity, permissions, and passkeys

Keep Central and Tenant providers, sessions, cookies, tokens, permission
registrars, and caches separate. Tenant context must be validated before the
tenant guard queries a database. The permanent roles are `super_admin`,
`admin`, and `employee`; do not introduce a Developer role. The WebAuthn
policy is approved for the Developer identity, but package selection and
implementation require a separate authorization. See the
[Security Implementation Plan](./PHASE_2_SECURITY_IMPLEMENTATION_PLAN.md).

### Storage, queue, cache, logging, and audit

Tenant files use opaque tenant namespaces and private authorization. Queue
payloads contain no DB credentials; workers revalidate tenant identity/status
for every execution and clear context on success and failure. Central and
tenant caches are namespaced. Logs contain correlation and opaque scope data,
not secrets or raw credentials. Use the approved
[Storage, Queue, and Tenant Context](../architecture/STORAGE_QUEUE_AND_TENANT_CONTEXT.md)
and [Performance and Observability](../architecture/PERFORMANCE_AND_OBSERVABILITY.md)
baselines.

## Required acceptance and stop conditions

No phase is accepted merely because its code compiles. Each requires:

1. Approved phase scope and explicit owner authorization.
2. Focused tests plus required regression, authorization, tenant-isolation,
   concurrency, and failure tests.
3. Reviewed schema/migration impact and approved recovery path.
4. Security review appropriate to the capability and data involved.
5. Complete diff review; only task-authorized files staged.
6. Meaningful Git commit and normal push to the configured branch when safe.
7. Verification of remote commit and final working-tree status.

Stop and report if the repository is dirty with unrelated work, remote diverges,
credentials/permissions are unavailable, the target database is ambiguous, a
migration fails, tenant identity cannot be validated, a security test fails, or
an operation exceeds the approved scope. Never resolve a blocker with a force
push, reset, restore, destructive database action, or silent fallback.

## Linked planning documents

- [Readiness Assessment](./PHASE_2_READINESS_ASSESSMENT.md)
- [Database Implementation Plan](./PHASE_2_DATABASE_IMPLEMENTATION_PLAN.md)
- [Security Implementation Plan](./PHASE_2_SECURITY_IMPLEMENTATION_PLAN.md)
- [Testing and Quality Plan](./PHASE_2_TESTING_AND_QUALITY_PLAN.md)
- [Git and Release Checkpoints](./PHASE_2_GIT_AND_RELEASE_CHECKPOINTS.md)
- [Owner Approval Checklist](./PHASE_2_OWNER_APPROVAL_CHECKLIST.md)
