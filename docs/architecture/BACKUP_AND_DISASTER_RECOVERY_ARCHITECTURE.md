# Backup and Disaster Recovery Architecture

This backup and disaster-recovery architecture was owner-approved on
2026-12-03. It is not evidence that backup tooling is configured or a backup is
created or scheduled. No backup was created or scheduled in Phase 1.2.

## Backup Responsibility Classes

| Responsibility | Scope | Owner | Credential type |
|---|---|---|---|
| Central backup | Central DB and central configuration | Platform operations/recovery | Temporary backup/restore account |
| Tenant backup | One organization Tenant DB | Tenant recovery operations | Tenant-scoped backup account |
| Storage backup | Tenant private namespaces and required exports | Platform storage operations | Storage backup credential |
| Key recovery | Encryption key material and key references | Security/key custodian | Restricted key-management access |
| Monitoring | Backup status, integrity and restore drills | Platform operations | Read-only monitoring |

## Central Platform DB Backup

Options:

- Logical export for portability and lower-cost storage.
- Physical backup for faster large-database restore and optional point-in-time recovery.
- Managed MySQL snapshot/backup service if the deployment environment supports it.

Future policy options:

- Daily logical baseline with frequent binary-log retention.
- Daily physical baseline with continuous or frequent transaction-log backup.
- Managed snapshot intervals selected from owner RPO/RTO targets.

Requirements:

- Encrypt backup media at rest.
- Store outside the application database and application server.
- Use separate key-management access.
- Retain and rotate backups according to an owner-approved policy.
- Verify file completion and checksums or provider integrity evidence.
- Monitor backup age, failure, restore capacity and key availability.

Restore:

1. Freeze central writes and provisioning.
2. Authenticate the recovery operator.
3. Select a point or snapshot.
4. Restore the Central DB.
5. Verify organization registry, tenant registry and migration state.
6. Validate exactly one Developer account.
7. Restore required central configuration/storage references.
8. Re-enable approved central operations and audit the restore.

## Individual Tenant DB Backup

Each Tenant DB is backed up as an organization-level unit. Branches are not
separate backup units.

Options:

- Logical dump per tenant.
- Physical snapshot per tenant.
- Binary-log or managed PITR for short recovery points.

Requirements:

- Never combine tenant rows into the Central backup.
- Preserve tenant database identity, opaque name and migration history.
- Encrypt backup and isolate credentials.
- Restore only into the intended tenant scope.
- Test schema and migration-state validation.
- Verify tenant credential availability.
- Detect and report failed migrations or partial migration state.

Recovery after accidental corruption or failed migration requires:

- Suspend or block tenant access.
- Identify the last valid consistent backup/PITR position.
- Restore into isolated validation capacity when possible.
- Reconcile migration history and schema.
- Verify the tenant marker and session lifecycle state.
- Re-enable access only after integrity validation.

## Private File Storage Backup

The storage policy covers:

- Employee documents
- Attendance-related attachments
- Organization documents
- Private tenant media
- Retained exports and generated reports

Backup must preserve opaque tenant namespaces and private ACL/object metadata.
Public exports must not remain accessible after tenant suspension.

Restore requires:

- Tenant namespace mapping
- File inventory and checksum validation
- Private access policy recreation
- Database reference reconciliation
- Verification of tenant suspension/archive state

## Point-in-Time Recovery

PITR requires:

- A valid baseline backup.
- Continuous or frequent MySQL binary-log collection.
- Log retention aligned with the approved RPO.
- Key availability and credential recovery.
- Storage snapshots near the database recovery time.
- A procedure for stopping writes and selecting the recovery point.

Database and private-file recovery must use a consistent recovery plan. Restoring
a database without corresponding private files or encryption keys produces an
incomplete recovery. Binlogs must be secured because they may contain sensitive
data.

## Separate Restore Scenarios

### 1. Central DB Restoration

Prerequisites: approved recovery operator, encrypted backup, key material,
tenant registry and migration metadata.

Concerns: central identity and passkey/recovery state, organization registry,
tenant credentials and exactly one Developer account.

Impact: provisioning and central access may be unavailable.

Validation: registry integrity, Developer uniqueness, passkey/recovery state,
tenant status and audit log continuity.

### 2. One Tenant DB Restoration

Prerequisites: tenant backup/PITR, tenant credential, encryption key and private
storage snapshot.

Concerns: database/session consistency, migration state and tenant marker.

Impact: only the organization is unavailable.

Validation: schema/migration state, organization marker, session state,
employee data and private namespace access.

### 3. Multiple Tenant DB Restoration

Prerequisites: isolated tenant restore scope, Central DB availability and
orchestrated credentials.

Concerns: capacity, partial restore, tenant status and cross-tenant reporting.

Impact: affected organizations are unavailable; unaffected tenants should remain
isolated.

Validation: each tenant independently plus Central registry reconciliation.

### 4. Private File Storage Restoration

Prerequisites: storage snapshot, namespace inventory and database reference map.

Concerns: stale or missing file references and ACL restoration.

Impact: private files remain inaccessible until namespace and authorization checks
pass.

Validation: tenant isolation, checksums, sample private access and generated
export handling.

### 5. Full Platform Disaster Recovery

Prerequisites: Central DB, all required Tenant DBs, storage, keys and deployment
configuration.

Concerns: recovery ordering and consistency between Central/Tenant databases
and storage.

Impact: platform-wide outage and provisioning freeze.

Validation: Central identity and registry, Developer uniqueness, tenant database
health, storage namespaces, queue state and end-to-end tenant access.

### 6. Unsuccessful Tenant Migration

Prerequisites: migration state, last valid schema, migration logs and tenant
backup/snapshot.

Concerns: partial schema, duplicated migration and stale runtime credentials.

Impact: affected tenant unavailable; other tenants isolated.

Validation: migration history, schema compatibility, marker/session state,
integrity and a guarded retry or restore.

## Provisional RPO and RTO Targets

Owner-approved provisional targets are **RPO 24 hours** and **RTO 8 hours**.
They are not achieved service levels. Infrastructure capacity, final
retention/tooling choices and restore tests must validate these targets before
production commitments.

The following ranges are illustrative architecture-planning comparisons, not
additional selected targets:

| Option | Illustrative RPO | Illustrative RTO | Operational and financial implication |
|---|---|---|---|
| Basic | 24 hours | 24-48 hours | Lowest cost; highest data-loss and outage risk |
| Standard | 1-4 hours | 4-8 hours | Daily/periodic baseline, binary-log or periodic snapshots |
| Resilient | 15-60 minutes | 1-4 hours | Frequent snapshots/logs, prepared restore capacity |
| Near-continuous | 5-15 minutes | 15-60 minutes | Highest cost/complexity; replicated storage/PITR and rehearsal |

## Backup Tooling Comparison

| Layer | Logical | Physical/PITR | Managed provider |
|---|---|---|---|
| Method | MySQL dump/export | Physical snapshot plus binlogs | Provider snapshot/PITR |
| Storage | Object/file repository | Object/file repository | Provider storage |
| Encryption | Application or repository encryption | Application/repository/provider encryption | Provider plus separate key policy |
| Scheduling | Orchestrated job | Snapshot/binlog orchestration | Provider scheduling |
| Verification | Dump, checksum and test restore | Snapshot integrity, binlog continuity and test restore | Provider status plus independent restore test |
| Restoration | Import/validate | Restore snapshot/replay logs | Provider restore workflow plus OrgSphere validation |
| Monitoring | Job, age, size, checksum and restore test | Snapshot/binlog lag and retention | Provider alerts plus independent alerting |

No backup tooling is currently claimed as configured.

## Backup Policy Proposal

- Central DB backup and restore monitoring.
- Per-tenant organization-level backup.
- Private storage namespace backup.
- Separate encryption keys and key recovery custody.
- Retention selected from owner RPO/RTO and legal/operational requirements.
- Regular restore rehearsal and checksum verification.
- Backup account and restore account separation.
- Tenant migration snapshot before high-risk migration.
- Backup audit and alerting for failed, stale or unverifiable backups.
