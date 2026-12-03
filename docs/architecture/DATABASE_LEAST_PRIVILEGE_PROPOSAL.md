# Database Least-Privilege Proposal

The least-privilege responsibility architecture is owner-approved as of
2026-12-03. Architecture-level approval does not authorize operational MySQL
account or privilege changes. Before any MySQL user, account, password, grant,
or privilege operation, a detailed least-privilege SQL plan must be prepared
and explicitly approved by the owner. It must define each account's
responsibility, document required privileges individually, specify database
scope and access boundaries, and include a security review. Credential
generation, account creation, and grant execution remain separately gated.

## Responsibility Matrix

| Account class | Purpose | Database scope | Default privileges | Temporary or persistent | Operational owner |
|---|---|---|---|---|---|
| Central Runtime | Normal Central Platform DB operations | Central DB only | SELECT, INSERT, UPDATE; no blanket DELETE | Persistent runtime | Platform application operations |
| Central Migration | Approved Central DB schema migrations | Central DB only | Migration-required DDL/DML | Temporary/phase-controlled | Authorized deployment operator |
| Database Provisioning | Create an opaque intended tenant database | Database-server provisioning scope | Narrow CREATE DATABASE and provisioning operations | Short-lived/isolated | Platform provisioning service |
| Central Registry | Register and update Central organization/tenant metadata | Central DB only | SELECT, INSERT, UPDATE for approved registry tables | Persistent or job-controlled | Central registry service |
| Tenant Runtime | Normal operations for one organization | One dedicated intended Tenant DB | SELECT, INSERT, UPDATE; no blanket DELETE | Persistent per tenant | Tenant application operations |
| Tenant Migration | Apply approved schema changes to an intended tenant database | One intended Tenant DB | Migration-required DDL/DML | Temporary/job-controlled | Authorized deployment or migration worker |
| Backup/Restore | Create backups and restore approved databases/storage | Central or individually approved tenant scope | Backup/restore privileges | Temporary/controlled | Platform recovery operator |
| Monitoring | Read-only health and aggregate metrics | Central plus approved tenant metadata scopes | SELECT/read-only metadata | Persistent read-only | Platform operations |

## 1. Central Runtime

- **Purpose:** Central identity, organization registry, provisioning metadata,
  platform audit and Developer Console platform queries.
- **Minimum privileges:** Required Central DB `SELECT`, `INSERT`, `UPDATE`;
  no blanket `DELETE`. Stored-procedure or sequence access requires separate
  justification and approval.
- **Prohibited:** DDL, tenant database creation/drop, Tenant DB access,
  provisioning credentials, grants, global configuration and backup utilities.
- **Credential lifecycle:** Persistent application credential, TLS required,
  encrypted at rest and rotated on an approved schedule or compromise.
- **Audit:** Central login, capability change, lifecycle transition and
  cross-tenant action audit; credential use is monitored centrally.
- **Failure/recovery:** Revoke or rotate only the Central runtime account.
  Tenant runtime credentials remain isolated.

## 2. Central Migration

- **Purpose:** Central schema migrations and migration-history updates.
- **Minimum privileges:** Central DB DDL and DML required by approved migration
  tooling, migration table access and required sequence privileges.
- **Prohibited:** Tenant DB access, database creation/drop, runtime application
  tables outside migration scope and privilege administration.
- **Credential lifecycle:** Short-lived deployment credential or isolated
  deployment secret, never embedded in application runtime configuration.
- **Audit:** Operator identity, migration version, database, result and
  timestamps.
- **Failure/recovery:** Stop migration, preserve migration history and use
  forward-fix or approved snapshot recovery. Never drop business data.

## 3. Tenant Runtime

- **Purpose:** Ordinary tenant HTTP, queue and reporting operations.
- **Minimum privileges:** `SELECT`, `INSERT`, `UPDATE` and required
  tenant functions/sequences in the one intended tenant database.
- **DELETE:** No blanket physical `DELETE`. Physical deletion is evaluated per
  table and granted only for a documented operational requirement through a
  separately authorized cleanup or maintenance responsibility.
- **Prohibited:** Central DB access, another tenant database, database
  create/drop, DDL, grants, global settings and provisioning/migration secrets.
- **Credential lifecycle:** Persistent dedicated per-tenant credential. Store encrypted separately; rotate after account
  status change or compromise.
- **Audit:** Tenant action audit, connection establishment, authorization denial,
  credential rotation and suspicious cross-boundary attempts.
- **Failure/recovery:** Suspend or revoke the affected tenant runtime credential
  without affecting the Central DB or other tenants.

Per-tenant credentials provide stronger isolation but increase account,
rotation and secret-volume operations. A shared tenant-runtime pool may reduce
operations only if database authorization is enforced separately and no account
can switch tenant databases.

## 4. Database Provisioning Credential

- **Purpose:** Create an opaque intended Tenant DB and perform approved
  database-level provisioning operations.
- **Minimum privileges:** Narrow database-server CREATE DATABASE and
  provisioning operations required by the approved provisioning service.
- **Prohibited:** Central Registry DML, employee/attendance access, unrelated
  global privileges, privilege administration, cross-tenant access and database
  deletion.
- **Credential lifecycle:** Short-lived and isolated; retrieve only for the
  specific provisioning operation.
- **Audit:** Organization request, opaque tenant ID, database action, operator,
  start/end state and sanitized failure reason.
- **Failure/recovery:** Preserve partial databases for retry and reconciliation.
  Never automatically drop a database that may contain business data.

## 5. Central Registry Credential

- **Purpose:** Register and update organization, tenant metadata and provisioning
  status in the Central DB.
- **Minimum privileges:** SELECT, INSERT and UPDATE only for approved Central
  registry tables and required status history.
- **Prohibited:** CREATE DATABASE, database-server administration, MySQL global
  privileges, tenant runtime DML and Tenant migration DDL.
- **Credential lifecycle:** Persistent or job-controlled only for the Central
  registry service; rotate under Central application policy and store separately
  from database-provisioning credentials.
- **Audit:** Registry actor, organization, tenant ID, lifecycle transition,
  provisioning request and timestamps.
- **Failure/recovery:** Reconcile from provisioning state; never infer database
  creation solely from a successful Central registration.

## 6. Tenant Migration Credential

- **Purpose:** Apply approved schema migrations to one already-created Tenant DB.
- **Minimum privileges:** Tenant DB DDL/DML needed for the approved migration,
  migration-history access and required sequence/procedure support.
- **Prohibited:** Database creation/drop, Central DB access, another tenant,
  global privileges and ordinary business-row access.
- **Credential lifecycle:** Temporary migration credential or migration job
  secret for the intended tenant. Do not persist as a runtime secret.
- **Audit:** Tenant ID, migration version, batch, lock, operator/service,
  start/result and retry.
- **Failure/recovery:** Preserve partial migration state, use resumable
  forward-fix/retry behavior and an approved snapshot restore if needed.

Tenant Migration must never receive provisioning privileges simply because it
also needs to create a tenant database. Database creation and migration remain
separate operations.

## 7. Backup/Restore

- **Purpose:** Approved central/tenant backup and restore operations.
- **Minimum privileges:** Backup and restore privileges only for approved
  database scope and private storage snapshot scope.
- **Prohibited:** Interactive application access, DML outside restore tooling,
  secret decryption without separate approval and cross-tenant restore leakage.
- **Credential lifecycle:** Temporary, tightly controlled credential protected
  separately from application runtime secrets.
- **Audit:** Operator, source/target scope, backup ID, restore point, result,
  verification and time.
- **Failure/recovery:** Quarantine incomplete or failed restore and require
  integrity validation before tenant availability is restored.

## 8. Monitoring

- **Purpose:** Database health, migration, storage and aggregate platform
  metrics.
- **Minimum privileges:** Read-only metadata and approved aggregate views;
  optional read-only tenant health metadata.
- **Prohibited:** Employee row access by default, credential/secret tables,
  DML/DDL and backup restore utilities.
- **Credential lifecycle:** Persistent low-privilege read-only credential,
  encrypted and rotated under operations policy.
- **Audit:** Monitoring account use and authorization for sensitive detail.
- **Failure/recovery:** Revoke monitoring account without affecting runtime or
  migration operations.

## Operational Rules

- The root account is not a production runtime, migration or provisioning
  account.
- Credentials are encrypted at rest and encryption keys remain separate.
- Tenant runtime credentials never access Central DB or provisioning credentials.
- Database names and credentials are not exposed in logs or monitoring output.
- Account naming, hosts, TLS, grants and rotation remain owner-approved future
  implementation decisions.
- Architecture approval of this proposal does not authorize account creation
  or grant execution. The detailed SQL plan and explicit operational approval
  described above are mandatory before any MySQL account or privilege change.

## Provisioning and Central Registry Credential Separation

The preferred provisioning design has separate credentials for separate
components:

- **Provisioning Service:** application orchestration, authorization, state,
  idempotency and audit; it uses Central Registry access plus an isolated
  database-provisioning interface, not both privilege sets in one credential.
- **Database Provisioning Credential:** creates the intended opaque Tenant DB,
  validates server/database identity and performs no Central application DML.
- **Central Registry Credential:** reads/writes approved organization,
  tenant metadata, provisioning status and migration status in the Central DB;
  it has no database creation or global-privilege capability.
- **Tenant Migration Credential:** performs approved schema migrations only
  within the intended Tenant DB.
- **Tenant Runtime Credential:** performs normal tenant DML only within the
  intended Tenant DB.

Status: **Owner-approved architecture baseline; SQL plan and credential operations remain separately gated.**

Alternatives:

- A combined provisioning credential reduces component count but gives
  database-creation and Central application privileges to one compromise target.
- A shared provisioning worker with short-lived credentials is more secure than
  a combined credential if each operation obtains only the required credential.
- Separate workers provide stronger isolation but require state and credential
  orchestration complexity.
- A single credential for Database Provisioning and Central Registry is not
  recommended.

Failure handling:

- Database creation succeeds but Central registration fails: retain the partial
  database, register or reconcile the opaque database through retry, and never
  create a duplicate database.
- Central registration succeeds but database creation fails: provisioning remains
  resumable and no Active status is assigned.
- Tenant DB exists but migration fails: preserve partial schema and migration
  state for retry or restore.
- Migration succeeds but initialization fails: keep the tenant Provisioning
  state and rerun initialization idempotently.
- Duplicate provisioning requests use a single organization state claim and
  opaque database-name claim.

## Per-Tenant Runtime Credential Model

The preferred runtime model is **one encrypted credential per Tenant DB**.
The credential:

- is restricted by MySQL scope to its intended database;
- cannot create or drop databases;
- cannot administer MySQL grants or global configuration;
- cannot access Central DB, provisioning credentials or migration credentials;
- is resolved only after server-side tenant validation;
- is revoked or rotated without affecting other tenant credentials;
- is purged from Laravel connection state after tenant switch/logout/job completion.

Laravel connection lifecycle is a future implementation specification:

1. Validate selected organization against central authorization and status.
2. Retrieve registered tenant metadata and encrypted credential reference.
3. Validate opaque Tenant DB identity and organization status.
4. Decrypt or retrieve the intended runtime credential through the approved secret boundary.
5. Configure and verify the intended tenant connection.
6. Purge stale tenant connections before applying a new tenant context.
7. Execute tenant queries only through scoped services/policies.
8. Clear tenant connection and authentication context after request, switch or job.

Queue workers must revalidate tenant status and resolve the tenant credential
for every job. They must not retain a previous job's connection or context.

Operational concerns:

- Many tenants increase credential inventory and rotation workload.
- Per-tenant connections may exhaust worker/database connection limits.
- Idle connections should be evicted and bounded.
- Worker concurrency and pool limits require load testing.
- Credential rotation must handle active connections, retry stale credentials
  and revoke obsolete credentials according to an approved overlap period.

Shared credential pools are a future alternative only. They are not the default
and may be reconsidered only if equivalent database-level isolation is
demonstrated and separately approved by the owner.

## Runtime DELETE Privilege Matrix

Runtime accounts receive no blanket physical `DELETE` privilege.

| Data category | Default access | Physical DELETE? | Recommended control |
|---|---|---|---|
| Platform users | SELECT/INSERT/UPDATE | Generally no | Lifecycle status/deactivation |
| Organizations | SELECT/INSERT/UPDATE | No | Lifecycle, archive and controlled restore |
| Tenant database registry | SELECT/INSERT/UPDATE | No | Provisioning state; archive history |
| Employees | SELECT/INSERT/UPDATE | No | Soft archive/deactivation |
| Branches/departments/designations | SELECT/INSERT/UPDATE | No | Soft lifecycle where used by history |
| Attendance records/punches | SELECT/INSERT/UPDATE | No | Append or correction with audit |
| Leave requests | SELECT/INSERT/UPDATE | No | Status transition; soft or policy-approved retention |
| Session records | SELECT/INSERT/UPDATE | No | Closed-history protection; no bypassing correction |
| Audit/security logs | SELECT/INSERT restricted | No | Append-only or maintenance-only protection |
| Status/provisioning history | SELECT/INSERT/UPDATE restricted | No | Preserve lifecycle history |
| Custom roles/permissions | SELECT/INSERT/UPDATE; table-specific DELETE only by an authorized service | Limited | Delete requires tenant authorization, separate approval and audit |
| Temporary processing data | SELECT/INSERT/UPDATE/DELETE as required | Justified | Short retention and cleanup responsibility |
| Queue/cache tables | Driver-specific scoped access | Justified | Separate maintenance/queue responsibility |

Soft deletion generally preserves historical state and auditability but requires
careful uniqueness and reporting rules. Physical deletion is for narrowly
approved temporary or legally/operationally authorized removal and must use
strong authorization, database constraints and audit evidence.

Audit, security, session history and financially significant future records
should not receive ordinary runtime DELETE privileges. Historical attendance
correction remains an authorized, reasoned, audited operation that preserves
original values and must not be implemented as silent physical deletion.
