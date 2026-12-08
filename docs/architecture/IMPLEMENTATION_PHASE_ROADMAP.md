# Implementation Phase Roadmap

Phase 1 planning and documentation are complete. Phase 1.1 reconciled the
documentation and technical decisions; the owner-approved architecture
baseline was recorded on 2026-12-03.
Neither architecture approval nor documentation completion authorizes later
implementation. Historical completion reports retain their original status.

## Current governance

- Every authorized project change must follow the official Git workflow in
  [`../development/GIT_WORKFLOW.md`](../development/GIT_WORKFLOW.md).
- The separate local OrgSphere source-code backup workflow is discontinued.
  Database and production backup, restore, retention and disaster-recovery
  requirements remain in force.
- Architecture baseline: owner-approved 2026-12-03; implementation and
  operational actions remain separately gated.
- Developer WebAuthn Passkey policy: owner-approved.
- Central vs Tenant authentication, guard, provider, route, middleware, session
  and token boundaries: owner-approved architecture.
- MySQL users and privileges: bounded, local, D1-specific grant operations for
  `orgsphere_d1_migration@localhost` and `orgsphere_d1_runtime@localhost` were
  explicitly authorized for D1 only (historical grant verification remains
  **Previously reported** where raw output is unavailable); tenant provisioning
  credentials, additional MySQL accounts, production accounts/grants, global
  privileges, and other database-server operations remain separately gated (D1
  authorization is not blanket MySQL administration authorization).
- Phase 2 D1 Central Platform Database Foundation: completed and owner-accepted
  2026-12-06 for the approved D1 development scope only. Any genuinely remaining
  independent Phase 2 deliverables are separately gated; whether any remain
  outside D1 requires owner clarification.
- Production readiness: not approved.
- Phase 3: Platform Identity, Authentication, MFA and Authorization —
  all four implementation increments completed, security-reviewed, Pint-clean,
  and tested (`29 tests, 229 assertions` in SQLite test suite); the two
  `database/migrations/central_phase3/` migrations have not yet been executed
  against live local Central MySQL, and production readiness and live MySQL
  execution/runtime grants remain separately gated (awaiting owner acceptance).
- Future modules: deferred and not authorized.

## Phase 1.1 - Architecture reconciliation

- Objective: reconcile Phase 0/Phase 1 evidence and produce an owner-review baseline.
- Status: Documentation execution completed; architecture baseline subsequently approved
- Scope: inventory, stale-reference correction, session marker decision, technical register and completion report.
- Out of scope: implementation, database operations, package changes and backup creation.
- Approval gate: architecture baseline approved; implementation authorization remains separate.

## Phase 1.2 - Final architecture clarification

- Objective: clarify privilege separation, marker ownership, recovery and Developer uniqueness.
- Status: documentation execution completed; architecture baseline subsequently approved
- Scope: least privilege, backup/recovery, Developer account architecture and documentation alignment.
- Out of scope: implementation, database operations, package changes and backup creation.
- Approval gate: architecture baseline approved; implementation authorization remains separate.

## Phase 1.3 - Final security and schema clarification

- Objective: separate provisioning credentials, refine tenant runtime isolation, Developer singleton enforcement and DELETE minimization.
- Status: documentation execution completed; architecture baseline subsequently approved
- Scope: security/schema clarification and consolidated technical decisions.
- Out of scope: implementation, database operations, package changes and backup creation.
- Approval gate: architecture baseline approved; implementation authorization remains separate.

## Phase 1.3.1 - Final architecture documentation correction

- Objective: reconcile the five Phase 1.3 review findings.
- Status: Documentation correction completed; architecture baseline subsequently approved
- Scope: runtime DELETE policy, provisioning credential separation, Tenant runtime credential priority, Developer identity ER relationship and Phase 1.1 status wording.
- Out of scope: implementation, database operations, package changes and backup creation.
- Approval gate: architecture baseline approved; implementation authorization remains separate.

## Phase 2 - Central Platform Database Foundation

- D1 status: Completed and formally owner-accepted on 2026-12-06 for the
  approved D1 development scope only.
- D1 evidence limitations: Retained as documented and not independently promoted.
- D1 implementation: Closed; do not reopen or repeat.
- Additional independent Phase 2 deliverables: Their existence and exact
  remaining scope require owner clarification; no additional Phase 2
  implementation is authorized by D1 acceptance.
- Production readiness: Not approved.
- Objective: Design and implement central platform persistence.
- Prerequisites: Owner-approved architecture baseline, bounded local D1
  least-privilege accounts (`orgsphere_d1_migration@localhost` and
  `orgsphere_d1_runtime@localhost`) authorized for D1 only, and explicit owner
  authorization for D1 (satisfied for D1; any additional Phase 2 or database
  work requires separate explicit authorization).
- Scope: Central migrations, registry, bootstrap state.
- Out of scope: Tenant provisioning and application authentication.
- Database: Central only.
- Security: Separate migration/runtime credentials.
- Tests: Schema, uniqueness, lifecycle and audit tests.
- Rollback: Forward migrations or approved snapshot restore.
- Approval gate: D1 formally accepted and closed on 2026-12-06; any remaining
  independent Phase 2 deliverable, tenant/production database operation, or
  Phase 3+ work requires its own explicit owner approval.

## Phase 3 - Platform Identity, Authentication, MFA and Authorization

- Status: Not started; awaiting separate explicit owner authorization.
- Authorization: Not granted by D1 acceptance.
- Objective: Central login and platform authorization.
- Prerequisites: Central DB and owner-approved Developer passkey policy.
- Scope: Central users, Developer WebAuthn passkeys, super-admin guards and capability checks.
- Out of scope: Tenant login and provisioning.
- Database: Central.
- Tests: Passkey registration/assertion, primary/backup lifecycle, hashed single-use recovery, wrong origin/Relying Party ID, replay, re-verification, role/capability and session invalidation.
- Approval gate: Security review and explicit implementation authorization.

## Phase 4 - Organization Provisioning and Tenant Database Management

- Objective: Automatic tenant provisioning and lifecycle.
- Prerequisites: owner-approved backup, credential, migration and rollback
  architecture; deployment-specific validation and separate operational
  approval; explicit implementation authorization.
- Scope: Organization creation, provisioning, tenant registry, retry and suspension.
- Out of scope: Tenant business modules.
- Database: Central and created tenant databases.
- Tests: Idempotency, concurrency, partial failure and retry.
- Approval gate: Database and privilege approval.

## Phase 5 - Tenant Authentication and Custom RBAC

- Objective: Tenant Admin/Employee authentication and deny-wins authorization.
- Prerequisites: Tenant provisioning plus separately authorized tenant
  authentication and RBAC implementation.
- Scope: Tenant guard, custom roles, permissions and suspension.
- Out of scope: Developer Console.
- Database: Tenant.
- Tests: Cross-tenant isolation, guard, cache and deny precedence.
- Approval gate: Authorization design review.

## Phase 6 - Developer Console and Navigation

- Objective: Central Developer Console and tenant/branch switching.
- Prerequisites: Central identity and tenant context.
- Scope: Monitoring, organization directory and audited tenant navigation.
- Out of scope: Employee troubleshooting without audit.
- Database: Central plus read-only tenant aggregate access.
- Tests: Capability enforcement, cross-tenant audit and sensitive access.
- Approval gate: Developer role/capability review.

## Phase 7 - Organization, Branch and Employee Management

- Objective: Tenant organization structure and employees.
- Prerequisites: Tenant identity and RBAC.
- Scope: Branches, departments, designations and employee records.
- Out of scope: Attendance execution.
- Database: Tenant.
- Tests: Scope, ownership and data isolation.

## Phase 8 - Session Management

- Objective: Draft-to-closed session lifecycle.
- Prerequisites: Employee and organization foundations.
- Scope: Sessions, assignments and activation locking.
- Out of scope: Punch or leave implementation.
- Database: Tenant.
- Tests: Inclusive overlap, concurrency, activation marker and read-only closure.

## Phase 9 - Attendance, Punches, Leave and Holidays

- Objective: Core first business module.
- Prerequisites: Tenant users and session lifecycle.
- Scope: Attendance, punches, leave and holidays.
- Database: Tenant.
- Tests: Session state, timezone, history corrections and leave rules.

## Phase 10 - Reports, Notifications and Additional Modules

- Objective: Reporting and future module expansion.
- Scope: Exports, notifications and modular activation.
- Database: Reporting fan-out plus tenant databases.
- Tests: Cross-tenant report isolation and module boundaries.

## Phase 11 - Security, Performance and Deployment

- Objective: Production readiness.
- Scope: Threat validation, load testing, observability, backup rehearsal and deployment.
- Tests: Penetration/security review, failover, restore and audit.
- Approval gate: Production owner approval.
