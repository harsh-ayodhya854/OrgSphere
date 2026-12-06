# OrgSphere Phase 2 Owner Approval Checklist

## Purpose

Use this checklist to authorize a specific implementation scope only after
reviewing the [Master Plan](./PHASE_2_IMPLEMENTATION_MASTER_PLAN.md),
[Readiness Assessment](./PHASE_2_READINESS_ASSESSMENT.md), and applicable
database, security, and testing plans. No approval in this planning package is
implied. A Phase 2 planning review is not blanket authorization for Phase 2 or
later implementation.

## Approved architecture decisions - do not reopen as pending

The following are recorded as owner-approved architecture in the
[Technical Decision Register](../architecture/TECHNICAL_DECISION_REGISTER.md):

- Central Platform DB plus one Tenant DB per organization; branches share the
  organization's Tenant DB.
- Automatic organization DB provisioning as the approved direction.
- Central and Tenant identity, guard/provider, route, session, and token
  boundaries.
- Permanent roles `super_admin`, `admin`, and `employee`; Developer is a
  central identity, not a role, and Developer Console access is a separate
  capability.
- Tenant-local custom RBAC direction using Spatie, subject to compatibility,
  installation, implementation, and isolation verification.
- Developer WebAuthn passkeys with mandatory user verification, primary and
  separate backup passkey support, hashed single-use recovery codes, audit,
  and sensitive-action re-verification.
- Separate Database Provisioning, Central Registry, Tenant Migration, Tenant
  Runtime, and Backup/Restore responsibilities; one encrypted Tenant Runtime
  credential per tenant by default.
- No blanket physical `DELETE` for runtime accounts.
- Tenant DB owns `organizations.first_session_activated_at`.
- Encrypted Central/per-tenant database and private-storage recovery design;
  provisional RPO 24 hours and RTO 8 hours, pending operational validation.

Architecture approval does not grant schema, code, package, account, credential,
infrastructure, database, or production authorization.

## Required owner decisions and authorizations

### D1 - Already authorized bounded scope

- [x] Central-only schema and migration implementation within the approved D1
  table inventory.
- [x] Dedicated isolated local Central development database `orgsphere`.
- [x] Developer singleton and bootstrap-state schema.
- [x] D1 audit foundation.
- [x] Only `orgsphere_d1_migration@localhost` and
  `orgsphere_d1_runtime@localhost` account/grant operations.
- [x] D1 migrations, tests and verification.

Approval reference: `Owner-Authorized D1 Implementation Prompt — Phase 2 D1 Central Platform Database Foundation`.
Tenant databases/accounts, production operations, KMS/secrets, authentication,
RBAC, Developer Console, WebAuthn activation, Attendance, backup/restore
accounts and all new MySQL accounts/grants remain outside this authorization.

#### D1 final owner acceptance status

- **Implementation:** Complete as recorded in the implementation report and
  source inventory. This evidence-closure task made no implementation changes.
- **Verification:** Reported complete in earlier D1 documentation; this task
  did not repeat database, migration, rollback, or test commands.
- **Independently verified in this review:** Required source files exist;
  current branch/upstream and local/remote Git hashes were checked; final
  verification commit history was inspected.
- **Evidence unavailable:** Raw `SHOW GRANTS` output for both accounts, raw
  D1/full Laravel test console output and assertion counts, and a successful
  disposable rollback/re-migration transcript. These claims remain
  **Previously reported**, not independently established.
- **TLS limitation:** Encrypted transport was previously reported, but
  certificate identity verification through `127.0.0.1` remains unresolved
  because the local WAMP certificate CN does not match the endpoint. This is
  not production-ready TLS evidence.
- **Owner acceptance:** Accepted on 2026-12-06 for the approved D1 development
  scope only. The historical review-stage status above is preserved as a
  snapshot; formal acceptance does not imply production readiness or later
  phase authorization.

**D1 ACCEPTED — PHASE 2 D1 CLOSED WITH DOCUMENTED EVIDENCE LIMITATIONS**

Acceptance record:

- Decision: Accepted.
- Scope: Phase 2 D1 Central Platform Database Foundation only.
- Acceptance basis: Reviewed implementation and documentation with
  acknowledged evidence limitations.
- Production readiness: Not approved.
- Phase 3: Not authorized.
- Future modules: Not authorized by this decision.

### G0 - Specific implementation authorization

- [ ] Review the master plan and readiness assessment.
- [ ] Name one exact phase/sub-phase, deliverables, exclusions, and stop
  conditions.
- [ ] Approve the target environment and synthetic test-data strategy.
- [ ] Confirm the baseline commit and Git branch before implementation.
- [ ] Confirm who reviews security, database, and release evidence.

**Recommended decision:** authorize one bounded sub-phase at a time; do not
issue blanket approval for all Phases 2-11.

**If approved:** work may begin only within the named scope and all of its
preconditions. Approval does not waive later database or operational gates.

### Canonical Phase 2 - Central Platform DB

- [ ] Approve a concrete Central schema/migration scope and its table/constraint
  review.
- [ ] Approve the isolated test database and confirm its identity/data safety.
- [ ] Review and separately approve exact Central Migration and Central
  Runtime privileges.
- [ ] Approve bootstrap-state and Developer singleton schema implementation.
- [ ] Approve audit fields, sensitive-data exclusions, and retention.
- [ ] Approve migration recovery and verified-backup prerequisites.

**Recommended decision:** keep Phase 2 Central-only; do not provision Tenant
DBs or implement authentication in this phase.

**If approved:** Central migrations/services/tests may be implemented within
scope; no tenant, account, or production operation is thereby authorized.

### Least-privilege SQL and database operations

- [ ] Review the responsibility matrix in the
  [Database Implementation Plan](./PHASE_2_DATABASE_IMPLEMENTATION_PLAN.md).
- [ ] Prepare a detailed least-privilege SQL plan that defines each account's
  responsibility.
- [ ] Document each required privilege individually, including prohibited
  privileges and any justified exception.
- [ ] Specify database scope and access boundaries for every account,
  including host restrictions, target databases, and TLS.
- [ ] Review security implications, credential separation, rotation,
  revocation, and audit for the concrete plan.
- [ ] Explicitly approve the concrete operational plan before any MySQL account
  or privilege operation.
- [ ] Approve each account-creation/grant operation explicitly and identify
  operator, environment, time window, and rollback/recovery.
- [ ] Confirm the plan keeps Database Provisioning, Central Registry, Tenant
  Migration, Tenant Runtime, and Backup/Restore access separate.
- [ ] Confirm no runtime blanket `DELETE`; any exception names tables/actions
  and has separate justification/approval.

**Recommended decision:** least privilege by responsibility and database
scope; no root/shared runtime account.

**If approved:** only the explicitly named account/grant operation may occur.
No generic production credential or privilege change is authorized.

### Authentication, authorization, and Developer security

- [ ] Approve central auth library/version and security review.
- [ ] Approve WebAuthn library/version, supported authenticators, challenge
  policy, origins/RP ID, recovery authorization, and bootstrap operator.
- [ ] Approve central and tenant session stores/cookie deployment details.
- [ ] Approve any API token package, expiry, rotation, revocation, and audit
  policy before token issuance.
- [ ] Approve tenant permission package/version and cache/registrar isolation
  verification.
- [ ] Approve tenant login/reset delivery, throttling, retention, and account
  recovery operations.

**Recommended decision:** keep approved role and capability boundaries; do not
introduce a Developer role or enable token issuance without a defined policy.

**If approved:** only the selected domain and associated tests may be
implemented; no package installation or production credential is implied
unless separately authorized.

### Provisioning, secrets, and infrastructure

- [ ] Approve database topology, server/network/TLS, opaque naming, connection
  limits, and isolated provisioning test target.
- [ ] Select and approve secret manager/KMS provider, key custodian, backup/
  recovery, envelope encryption, rotation and emergency-access process.
- [ ] Approve tenant credential encryption/storage and per-tenant rotation/
  revocation procedure.
- [ ] Approve provisioning concurrency limits, retry policy, partial database
  retention/reconciliation, and onboarding flow.
- [ ] Approve domain/DNS verification provider and renewal/ownership process.
- [ ] Approve queue/cache/storage providers, namespaces, private ACLs, and
  external-service data handling.

**Recommended decision:** preserve partial provisioning state for safe retry;
do not automatically drop a tenant database.

### Business rules, Attendance, and data handling

- [ ] Approve organization, branch, employee, and assignment fields/retention.
- [ ] Approve session date/timezone, overlap, activation, correction and
  assignment-confirmation rules for implementation.
- [ ] Approve Attendance scope, punch semantics, duplicate handling, correction
  authorities, rounding/grace policies and audit retention.
- [ ] Approve leave and holiday integration boundaries.
- [ ] Approve APIs and data/report/export recipients if in scope.
- [ ] Explicitly defer GPS, geofencing, selfie attendance, payroll, and other
  future modules unless a separate scope is authorized.

**Recommended decision:** implement Attendance only after employee and session
foundations; preserve history and deny cross-tenant access.

### Backup, recovery, production, and release

- [ ] Select Central/Tenant/storage backup tooling, frequency, retention,
  encryption, off-site protection and access controls.
- [ ] Validate that provisional RPO 24h/RTO 8h are achievable; approve final
  targets before production claims.
- [ ] Approve key recovery, tenant-specific restore, Central restore ordering,
  restore validation, and tested disaster-recovery exercises.
- [ ] Approve production deployment target, monitoring/alerting, log retention,
  incident owner, and release/rollback/forward-recovery runbooks.
- [ ] Review security, performance, restore, and acceptance evidence before
  production authorization.

**Recommended decision:** production remains blocked until verified restore
evidence and independent security/release review are complete.

## Items that must remain blocked until their specific gates pass

- Any application implementation without explicit phase-specific owner
  authorization.
- Any database connection, schema/migration execution, database creation,
  MySQL user, password, grant, `REVOKE`, or privilege modification without a
  safe target and separate operational approval.
- Any secret/passkey generation, deployment, rotation, or KMS access.
- Tenant provisioning, authentication, or Developer Console activation.
- Package installation/update, production deployment, or live-system testing.
- Any destructive data operation or unapproved backup/restore.
- Phase 3 or later solely because planning documents or Phase 2 work are
  complete.

## Documentation corrections completed

- The [Developer Passkey Owner Approval Report](../project/DEVELOPER_PASSKEY_OWNER_APPROVAL_REPORT.md)
  now distinguishes permanent authorization roles from product-facing
  identity groups and states the Developer capability boundary.
- The [Database Least-Privilege Proposal](../architecture/DATABASE_LEAST_PRIVILEGE_PROPOSAL.md)
  and [Technical Decision Register](../architecture/TECHNICAL_DECISION_REGISTER.md)
  now state that architecture approval does not authorize operational MySQL
  account or privilege changes and enumerate the required detailed-plan and
  explicit owner-approval gates.
- Historical Phase 1 reports retain their original approval snapshots.
  Preserve them; use the current register and current roadmaps for present
  status.

## Authorization record

Complete only when the owner authorizes a specific next task:

| Field | Owner response |
|---|---|
| Authorized phase/sub-phase | `Owner-Authorized D1 Implementation Prompt — Phase 2 D1 Central Platform Database Foundation` |
| Explicit in-scope deliverables | Central-only migrations, foundation services/models/tests, isolated `orgsphere` local database, the two named D1 accounts and D1 verification |
| Exclusions and stop conditions | Tenant provisioning/databases/accounts; future auth/RBAC/WebAuthn activation; attendance; production; KMS; Developer Console activation; backup/restore accounts |
| Approved target environment | Local isolated WAMP MySQL development server, loopback `127.0.0.1:3306`, target `orgsphere` |
| Database/credential operations authorized (if any) | Local D1 database, baseline, the two exact `localhost` accounts and their bounded grants; no extra account or privilege |
| Required reviewers | Owner review of implementation and Git evidence |
| Approval date and reference | Actual task date: 2026-12-04; reference title above |

Until this record and all applicable gates are explicitly completed, stop after
planning and wait for owner review.

The D1 acceptance above is complete; this prospective authorization gate
continues to apply to any separate future implementation scope.
