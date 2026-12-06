# OrgSphere Phase 2 Database Implementation Plan

## Purpose and authorization boundary

This document plans database work only. It creates no database, schema,
migration, account, grant, credential, or connection and authorizes none of
those operations. Any implementation needs a separately approved phase scope,
concrete least-privilege SQL plan, safe target, and explicit operational
authorization.

The authoritative architecture is the
[Technical Decision Register](../architecture/TECHNICAL_DECISION_REGISTER.md),
[Multi-Tenant Database Architecture](../architecture/MULTI_TENANT_DATABASE_ARCHITECTURE.md),
[Central Schema Design](../architecture/CENTRAL_DATABASE_SCHEMA_DESIGN.md),
and [Tenant Schema Design](../architecture/TENANT_DATABASE_SCHEMA_DESIGN.md).
The D1 Central table inventory has been implemented and reviewed in
`D1_CENTRAL_DATABASE_IMPLEMENTATION_REPORT.md`; future tenant tables remain
conceptual and separately gated.

## D1 execution status

Earlier reports record migrations 1-5 as `Ran` in the local isolated
`orgsphere` database and record the two exact account identities as
`orgsphere_d1_migration@localhost` and `orgsphere_d1_runtime@localhost`.
Those runtime, migration-ledger, denied-operation, and schema-access claims
remain **Previously reported** because live read-only grant evidence was not
available in this closure pass. The disposable target
`orgsphere_d1_verification_20261205` and its rollback/re-migration claim
remain **Previously reported** because no raw success log was found. The
actual `orgsphere` database was not modified during this evidence closure task.

### D1 owner acceptance status — 2026-12-06

The owner accepted the D1 development foundation with the evidence limitations
recorded in the D1 Evidence Closure Report. Historical migration, grant,
denial-test, test-count, and rollback claims remain **Previously reported**
where raw evidence is unavailable. Production readiness is not approved;
Phase 3 and future modules remain unauthorized. This acceptance does not
authorize any database operation.

## Non-negotiable database boundaries

- One Central Platform DB.
- One dedicated Tenant DB per organization; all organization branches share
  that DB.
- No database per branch and no cross-tenant SQL joins.
- Central DB owns platform identities, organization/tenant registry,
  provisioning/migration status, platform capabilities, and platform audit
  metadata.
- A Tenant DB owns tenant users, employees, branches/departments/designations,
  session/attendance/leave data, tenant roles/permissions, and tenant audit.
- Central does not mirror tenant employee or attendance transactions.
- `organizations.first_session_activated_at` is authoritative in the Tenant DB
  and is committed atomically with first-session activation.
- Tenant database names are opaque and are not derived from organization
  names, codes, or domains.

## Implementation sequence

### D0 - Target and approval gate

Before any authorized database work:

1. Owner approves a specific phase/sub-phase and target environment.
2. Identify the Central DB server/version/charset/collation and tenant topology.
3. Verify a disposable isolated test target; prove no production/valuable-data
   target is selected.
4. Prepare and obtain explicit owner approval for a detailed least-privilege
   SQL plan, separately from the architecture baseline. It must define each
   account's responsibility, list required privileges individually, specify
   database scope and access boundaries, and include security implications
   reviewed for the concrete target.
5. Approve credential/key custody, backup, restore, retention and failure
   runbook for the target.
6. Define connection TLS, hosts, database naming, network restrictions, limits,
   rotation and audit responsibilities.

Until all applicable items are approved, no database connection or operation
is permitted by this plan.

### D1 - Central Platform DB schema (canonical Phase 2)

Suggested schema order:

1. Migration metadata and Central bootstrap-state constraints.
2. `platform_users`, central role/capability assignments, and the dedicated
   `platform_developer_identity` singleton designation.
3. `organizations`, opaque `tenant_databases` registry, and verified
   `organization_domains`.
4. Provisioning and tenant migration status/history.
5. Platform audit and aggregate monitoring/error metadata.
6. Developer WebAuthn credential and hashed recovery-code tables as required
   for Phase 3; creating a table does not authorize authentication behavior.

Keep Central DDL on the Central Migration credential; ordinary runtime access
must not execute DDL. Enforce foreign keys, uniqueness, lifecycle constraints,
and singleton-at-most-one at the database layer where applicable. Zero
Developer designations can exist before secure bootstrap; successful bootstrap
must verify exactly one valid designation. Do not place employee, attendance,
punch, or leave transactions in Central.

**Acceptance:** Fresh install, migration-order and repeatability tests,
constraint tests, migration/runtime privilege separation, safe failure
reporting, and audit-secret redaction pass on an isolated target.

### D2 - Tenant schema baseline (canonical Phases 4-5)

Tenant schemas are not part of Phase 2 Central DB implementation. When
separately authorized, use this conceptual order:

1. Tenant identity and exactly one tenant-local `organizations` row.
2. Branches, departments, designations, and employee master records.
3. Tenant users, tenant custom roles/permissions and isolated permission
   storage.
4. Session lifecycle and employee-session assignments.
5. Attendance records and punch events.
6. Leave types/requests, holidays, and tenant audit as approved.

Every tenant migration has tenant-local history plus Central status metadata;
the Central status is monitoring, not a substitute for the tenant migration
record. Migration runners must validate the intended tenant identity, serialize
or safely bound concurrency, and resume without migrating a different tenant.

**Acceptance:** Tenant A migration cannot access tenant B or Central business
data; each tenant is independently versioned; failed migrations preserve
diagnostic and recovery state without silently dropping data.

### D3 - Organization and tenant provisioning (canonical Phase 4)

The approved direction is automatic provisioning, not permission to execute
it. The future workflow is:

1. Authorize and validate organization request centrally.
2. Claim one opaque tenant ID/database name under a unique, concurrency-safe
   state transition.
3. Create only the intended Tenant DB with the Database Provisioning
   responsibility.
4. Store encrypted connection metadata through the Central Registry
   responsibility.
5. Apply approved tenant migrations with the Tenant Migration responsibility.
6. Initialize approved defaults with appropriately scoped migration/setup
   access.
7. Verify database identity, schema, status, and integrity.
8. Mark Active only after validation; then initiate secure Admin/Owner
   onboarding.

Provisioning must be idempotent, retryable, resumable, concurrency-protected,
and audited. Keep partial databases for reconciliation; never automatically
drop a database that could contain business data. A failed stage must not mark
an organization Active.

### D4 - Runtime connection and tenant context

Before tenant access: resolve a server-owned organization reference; verify
organization and tenant status; retrieve the intended encrypted credential;
clear stale Laravel connection state; configure the approved connection; verify
the opaque database identity; then enter tenant scope. Clear connection and
context on success, exception, logout, tenant switch, and every queue job.
Workers repeat Central validation for every job; no credential is carried in a
payload.

Long-running workers must not inherit a prior job's tenant connection/cache.
Connection pooling/persistent connections require measured capacity and
isolation testing before separate approval.

## Migration and rollback rules

- Central and every Tenant DB have separate migration histories.
- Never run a migration command against an unverified database target.
- Production migrations are forward-only by default; prefer a corrective
  migration over automatic rollback.
- Snapshot/backup before a high-risk schema change only after verifying the
  backup is restorable and operationally approved.
- On a failure, stop the affected migration, preserve state and logs, record
  the exact tenant/phase, and use an approved retry or restore plan.
- A restore or removal is a separately approved operation; never drop tenant
  databases automatically.
- Migration state and audit diagnostics must omit passwords, raw credentials,
  secret values, and sensitive employee data.

## Credential responsibility and privilege plan

This is a responsibility-level plan, not executable SQL. Exact account names,
hosts, database names, TLS options, object-level grants, rotation, and the
final SQL must be reviewed and approved separately. No account or grant may be
created or changed based on this document alone.

| Responsibility | Scope and minimum planned access | Explicitly excluded |
|---|---|---|
| Central Runtime | Central DB only; necessary `SELECT`, `INSERT`, `UPDATE` for runtime tables | Tenant DBs, DDL, database creation/drop, grant administration, blanket `DELETE` |
| Central Migration | Central DB migration DDL/DML and migration history only | Tenant DBs, database-server administration, runtime use |
| Database Provisioning | Narrow server/database-level ability to create the single intended opaque Tenant DB | Central application DML, tenant business data, grant administration, unrelated databases, automatic database drop |
| Central Registry | Approved Central organization/tenant metadata `SELECT`/`INSERT`/`UPDATE` only | Database creation/drop, global/server privileges, Tenant Runtime DML |
| Tenant Migration | DDL/DML required to migrate one intended Tenant DB and its migration history | Central DB, other tenants, database create/drop, ordinary runtime use |
| Tenant Runtime | Required `SELECT`/`INSERT`/`UPDATE` and functions only inside one dedicated Tenant DB | Central DB, other tenants, DDL, database create/drop, provisioning secrets, blanket `DELETE` |
| Backup/Restore | Time- and scope-bounded access for approved Central or individual tenant recovery | Interactive application use, unrelated tenants, unapproved secret decryption |
| Monitoring | Read-only metadata and approved aggregate health scopes | Employee-row access by default, DML/DDL, credentials, restore operations |

Database Provisioning and Central Registry credentials must never be combined.
Tenant Runtime must be one encrypted credential per Tenant DB by default.
Tenant Migration is separate from Tenant Runtime and provisioning. No runtime
account receives blanket physical `DELETE`; any named-table exception needs a
documented justification, exact grant, and explicit operational approval.

### Least-privilege approval gate

Architecture-level approval does not authorize operational MySQL account or
privilege changes. Before any MySQL user, password, grant, privilege change, or
account operation:

1. Prepare a detailed least-privilege SQL plan.
2. Define each database account's responsibility.
3. Document each required privilege individually.
4. Specify database scope and access boundaries.
5. Review the security implications.
6. Obtain the owner's explicit approval of the concrete operational plan.

Credential generation, account creation, and grant execution remain separately
gated. The responsibility matrix is not executable SQL and does not authorize
an operation. This plan contains no `CREATE USER`, `GRANT`, or `REVOKE`
commands.

## Backup, restore, and data recovery

Database recovery is separate from Git/source-code version control. The
approved architecture requires independent encrypted Central and per-tenant
database backups, protected keys, integrity verification, retention, and
restore drills. Provisional RPO 24 hours and RTO 8 hours are not achieved
service levels; capacity, frequency, retention, tooling and restore evidence
must validate them before production commitments.

Before high-risk migration/provisioning:

- Confirm the target-specific database and storage recovery point.
- Verify backup age/integrity and restore access.
- Define tenant-scoped recovery and Central registry reconciliation.
- Preserve tenant marker, migration history, credentials/metadata references,
  private storage namespace, and audit continuity.
- Re-enable access only after schema, identity, tenant scope, and integrity
  validation.

See the approved
[Backup and Disaster Recovery Architecture](../architecture/BACKUP_AND_DISASTER_RECOVERY_ARCHITECTURE.md).

## Required database tests

See the [Testing and Quality Plan](./PHASE_2_TESTING_AND_QUALITY_PLAN.md) for
full coverage. At minimum, verify empty install, migration repeatability,
constraints, singleton concurrency, Central/Tenant denial, credential scope,
wrong database identity, tenant migration isolation, idempotent provisioning,
partial failure/retry, connection cleanup, migration privilege denial,
no-blanket-DELETE, backup restore integrity, and tenant-specific recovery.
