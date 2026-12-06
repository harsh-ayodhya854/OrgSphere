# D1 Central Platform Database Implementation Report

## Status and authorization

D1 is owner-authorized, its implementation source exists in the repository,
and the owner formally accepted the Phase 2 D1 development foundation on
2026-12-06. Live MySQL, rollback/re-migration, and exact test-console claims
retain their previously reported classification where raw artifacts are
unavailable. Production readiness is not approved; no later phase is authorized.

**D1 ACCEPTED — PHASE 2 D1 CLOSED WITH DOCUMENTED EVIDENCE LIMITATIONS**

The approved boundary is Central Platform Database Foundation only. This
report does not authorize or implement tenant provisioning, authentication,
RBAC behavior, Developer Console, WebAuthn registration, Attendance, or
production operations.

## D1 table and relationship inventory

This inventory was prepared before writing Central migrations. It resolves
the conceptual Central Schema Design into a D1 implementation without
creating tenant/business data or activating future workflows.

All foreign keys use restrictive deletion behavior; no cascade may remove
identity, organization, provisioning, migration, or audit history. All
application timestamps use UTC. Local MySQL session timezone will be UTC.
The database uses `utf8mb4` and `utf8mb4_unicode_ci`. No automatic retention
or deletion period is introduced where the approved architecture leaves it
unspecified.

| Table | Purpose and required fields | Nullable fields and timestamps | Keys, relationships, and indexes | Lifecycle, sensitive-data exclusions, deletion/retention |
|---|---|---|---|---|
| `central_migrations` | Laravel Central migration ledger: `id`, `migration`, `batch` | No timestamps; no nullable fields | `id` primary key; no extra index is created by Laravel's migration repository | Migration metadata only; migration rollback may remove its own ledger rows. No credentials or application data. |
| `platform_bootstrap_state` | Singleton bootstrap state: fixed `state_key`, `status`; supported statuses are `uninitialized`, `in_progress`, `failed_recoverable`, and `initialized` | `attempt_id`, `failure_code`, `started_at`, and `completed_at` nullable; `created_at`, `updated_at` required | Fixed-value `state_key` primary key enforces at-most-one row; unique attempt ID | Initial row is `uninitialized`. No exception text, password, token, or passkey material. Rollback preserves the baseline row and refuses changed state. |
| `platform_users` | Central platform identity: `id`, `display_name`, `email`, `platform_role`, `status`; Central role is only `super_admin` | No nullable fields; `created_at`, `updated_at` required | Primary key; unique email | No password or credential fields. No Developer is seeded. Deactivate rather than delete; no retention expiry. |
| `platform_user_capabilities` | Capability assignment: `id`, `platform_user_id`, `capability`, `status`, `granted_at` | `granted_by_platform_user_id` nullable; `created_at`, `updated_at` required | Restrictive FKs to `platform_users`; unique `(platform_user_id, capability)` | Stores capability names/status only, not credentials. No physical delete. |
| `platform_developer_identity` | Designates the single Developer platform identity: fixed `singleton_key`, `platform_user_id`, `status`, `designated_at` | `revoked_at` nullable; `created_at`, `updated_at` required | Fixed-value primary key plus unique restrictive FK to `platform_users` enforces at-most-one designation | Zero rows before successful bootstrap; no row is created by D1. No credential fields. No cascade/delete. |
| `organizations` | Central organization registry: `id`, opaque tenant UUID, `legal_name`, `slug`, `status` | No nullable fields; `created_at`, `updated_at` required | Primary key; unique opaque tenant UUID and slug; status/ID index | Statuses follow the approved provisioning lifecycle: pending, provisioning, active, provisioning failed, suspended, archived. No employee, branch, session, or attendance data; no physical delete. `first_session_activated_at` remains tenant-owned. |
| `tenant_databases` | Opaque tenant database registry: `id`, `organization_id`, `opaque_database_name` (64 characters maximum), `cluster_reference`, `status` | `connection_secret_reference` nullable; `created_at`, `updated_at` required | Restrictive organization FK; unique organization FK (one DB per organization); unique opaque name; status/ID index | No tenant DB is created and no database password/ciphertext is stored here. Lifecycle metadata only; no physical delete. |
| `organization_domains` | Domain verification metadata: `id`, `organization_id`, `domain`, `verification_state` | Verification token hash and `verified_at` nullable; `created_at`, `updated_at` required | Restrictive organization FK; unique domain and token hash; organization/state index | Pending/verified/rejected state only; only a token hash is representable. Preserve verification history; no physical delete. |
| `tenant_provisioning_logs` | Provisioning history: `id`, `organization_id`, optional actor, `request_id`, `state`, `result`, retry count, start time | Failure code and completion time nullable; `created_at`, `updated_at` required | Restrictive organization/actor FKs; request ID index; organization/time index | Approved provisioning states only. No raw exception or secret-bearing detail; append-only with no D1 deletion path. |
| `tenant_migration_status` | Per-tenant migration status: `id`, `tenant_database_id`, `migration_name`, `batch`, `status` | Batch, start/completion times, and failure code nullable; `created_at`, `updated_at` required | Restrictive tenant DB FK; unique `(tenant_database_id, migration_name)`; tenant/status index | Status history only; sanitized failure code, no exception/credential contents. No physical delete. |
| `platform_audit_logs` | Central audit foundation: `id`, actor type/reference, action, result, target type/reference, `occurred_at` | Organization, correlation, reason code, metadata, source IP, and device reference nullable | Optional restrictive organization FK; actor/time, organization/time, and action/time indexes | Append-only; metadata redacts sensitive-key values. No password, token, recovery code, private key, or passkey secret. Retention period remains unresolved; no automated deletion. |
| `platform_monitoring_snapshots` | Aggregate platform monitoring: `id`, `metric_key`, period start/end, aggregate values, optional tenant count, recorded time | Tenant count nullable; aggregate values required | Unique `(metric_key, period_start)`; period-end/metric index | Aggregate-only; no employee rows, credentials, or tenant business data. Retention remains unresolved; no automated deletion. |
| `platform_error_logs` | Sanitized error aggregation: `id`, severity, source, environment, fingerprint, occurrence count, sanitized message, first/last seen | Sanitized message nullable; no raw exception, stack trace, or arbitrary request payload | Unique `(source, fingerprint)`; severity/last-seen index | Stores fingerprints and sanitized operational metadata only. Retention remains unresolved; no automated deletion. |
| `platform_webauthn_credentials` | Phase 3 credential metadata schema: `id`, `platform_user_id`, SHA-256 credential ID hash, public key, sign count, primary/backup kind, backup state, status | Transports and last-used time nullable; created/updated timestamps required | Restrictive FK to `platform_users`; unique credential ID hash; user/kind/status index | D1 creates no rows and implements no registration/assertion. No private key or passkey secret is stored. Future credential lifecycle is separately gated. |
| `platform_recovery_codes` | Phase 3 recovery schema: `id`, `platform_user_id`, one-way `code_hash` | Used and expiry times nullable; creation time required | Restrictive FK to `platform_users`; unique code hash; user/used index | D1 creates no rows and generates no codes. Plaintext recovery codes are never stored. Future recovery remains separately gated. |

The `platform_users` and capability tables define storage only. D1 does not
implement login, role resolution, permission checks, onboarding, or account
activation. The Developer singleton and bootstrap service do not create a
Developer identity or credentials. A transition to `initialized` will require
one active designated `super_admin`, its active Developer Console capability,
and an active primary credential record; D1 does not perform WebAuthn
registration or validate an assertion.

## D1 local MySQL least-privilege plan

### Verified target and transport

- Server: WAMP MySQL Community Server 8.4.7, local service
  `wampmysqld64`, loopback endpoint `127.0.0.1:3306`.
- Target schema: `orgsphere`; read-only `information_schema` verification
  found it absent. The candidate D1 account names were also absent.
- Server defaults: `utf8mb4` / `utf8mb4_unicode_ci`; system timezone is
  India Standard Time. Laravel connections will explicitly use UTC.
- TLS supports 1.2 and 1.3; a local CA and server certificate are present.
  The WAMP-generated certificate CN does not match `127.0.0.1`. D1 accounts
  will require SSL and remain bound to loopback; certificate hostname
  verification cannot be enabled without an out-of-scope server certificate
  or global configuration change. The local connection will use the CA and
  encryption, with that identity-verification limitation recorded.
- MySQL matches TCP connections to `127.0.0.1` as `localhost` for account
  authentication in this instance. This was confirmed by the root session's
  `CURRENT_USER()` and the D1 connection rejection for `@127.0.0.1`; account
  grants must therefore use the more restrictive local host `localhost` while
  the application endpoint remains `127.0.0.1`.
- The server's `IDENTIFIED BY RANDOM PASSWORD` returned a nine-character
  password in this local configuration. To avoid relying on that weak length,
  the two D1 passwords are generated from MySQL `RANDOM_BYTES(32)`, encoded as
  URL-safe text, and supplied to the exact local accounts without being logged
  or printed.
- The existing local administrative account has the rights needed for this
  one-time setup. It will not be configured as a runtime or migration
  account. MySQL general logging and binary logging were observed disabled.
- Target schema absence means no existing database rows require backup or
  recovery. No unrelated schema or the Attendance Management database is in
  scope.

### Account responsibilities and exact scope

| Account | Host | Allowed scope | Planned grants | Explicitly excluded |
|---|---|---|---|---|
| `orgsphere_d1_migration` | `localhost` | `orgsphere` schema only | Database-scoped `CREATE`, `ALTER`, and `REFERENCES` on `orgsphere.*`; `SELECT` and table-scoped `DROP` only on the D1 tables for guarded rollback; `SELECT`, `INSERT`, and `DELETE` only on `central_migrations` for Laravel migration tracking | Global privileges, database create/drop, grants, bootstrap-state DML, unrelated schemas, runtime use |
| `orgsphere_d1_runtime` | `localhost` | Selected D1 runtime tables only | `SELECT` on bootstrap state, platform users, capabilities, Developer designation, and WebAuthn metadata; `UPDATE` on bootstrap state; `INSERT` on platform audit logs | `DELETE`, DDL, migration ledger, organization/provisioning writes, credential/capability/identity writes, other databases, grants, global privileges |

The schema is created by the one-time local administrator only after its
absence is confirmed. Accounts use 32-byte MySQL-generated random passwords
with `REQUIRE SSL`; credentials are written only to ignored `.env` entries and
never printed, logged, or committed. Runtime database access uses the Central
Runtime account. Central migrations use the separate Central Migration
account and `central_migrations` ledger. The migration account receives
table-level `DROP` only on the named D1 tables needed for a guarded local
rollback; it receives no schema/database drop grant.

The Laravel migration repository table is initialized through
`migrate:install` by the one-time administrator, then receives the narrowly
scoped tracking grants above. MySQL 8.4.7 rejected a table-level grant on the
not-yet-created bootstrap table (error 1146). To avoid widening migration
privileges, the migration account receives no bootstrap-state `INSERT`;
the one-time administrator inserts only the initial `uninitialized` row after
the Central migrations complete. D1 migration `down()` methods must refuse
to drop tables containing application data; only that baseline row is
permitted during rollback.

### Planned SQL (reviewed before execution)

The target-specific operations are limited to the following statements and
the table-level grants in the account matrix. Each password is generated by
MySQL's `RANDOM_BYTES(32)`, URL-safe encoded in memory, and quoted only in the
one-time account statement; no literal secret is placed in source, output, or
logs.

```sql
CREATE DATABASE `orgsphere`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'orgsphere_d1_migration'@'localhost'
  IDENTIFIED BY '<32-byte MySQL-generated value>' REQUIRE SSL;
CREATE USER 'orgsphere_d1_runtime'@'localhost'
  IDENTIFIED BY '<32-byte MySQL-generated value>' REQUIRE SSL;

GRANT CREATE, ALTER, REFERENCES ON `orgsphere`.* TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, INSERT, DELETE ON `orgsphere`.`central_migrations`
  TO 'orgsphere_d1_migration'@'localhost';

GRANT SELECT ON `orgsphere`.`platform_bootstrap_state`
  TO 'orgsphere_d1_runtime'@'localhost';
GRANT SELECT ON `orgsphere`.`platform_users`
  TO 'orgsphere_d1_runtime'@'localhost';
GRANT SELECT ON `orgsphere`.`platform_user_capabilities`
  TO 'orgsphere_d1_runtime'@'localhost';
GRANT SELECT ON `orgsphere`.`platform_developer_identity`
  TO 'orgsphere_d1_runtime'@'localhost';
GRANT SELECT ON `orgsphere`.`platform_webauthn_credentials`
  TO 'orgsphere_d1_runtime'@'localhost';
GRANT UPDATE ON `orgsphere`.`platform_bootstrap_state`
  TO 'orgsphere_d1_runtime'@'localhost';
GRANT INSERT ON `orgsphere`.`platform_audit_logs`
  TO 'orgsphere_d1_runtime'@'localhost';
```

After successful migrations, the one-time local administrator inserts the
single baseline row:

```sql
INSERT INTO `orgsphere`.`platform_bootstrap_state`
  (`state_key`, `status`, `created_at`, `updated_at`)
VALUES
  ('platform', 'uninitialized', UTC_TIMESTAMP(), UTC_TIMESTAMP());
```

The migration account also receives `SELECT, DROP` only on each of the
following named tables, after they have been created:

```sql
GRANT SELECT, DROP ON `orgsphere`.`platform_bootstrap_state` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`platform_users` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`platform_user_capabilities` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`platform_developer_identity` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`organizations` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`tenant_databases` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`organization_domains` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`tenant_provisioning_logs` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`tenant_migration_status` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`platform_audit_logs` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`platform_monitoring_snapshots` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`platform_error_logs` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`platform_webauthn_credentials` TO 'orgsphere_d1_migration'@'localhost';
GRANT SELECT, DROP ON `orgsphere`.`platform_recovery_codes` TO 'orgsphere_d1_migration'@'localhost';
```

No `GRANT OPTION` or global privilege is permitted. The migration account
has database-scoped `ALTER` because the installed Laravel/MySQL migration
driver requires it for approved migration constraints and indexes; it has no
database create/drop privilege. Runtime-table DML is not migration-table
administration and remains outside the runtime account scope.
Password rotation replaces the password for only the named account; revocation
drops only that exact `'orgsphere_d1_migration'@'localhost'` or
`'orgsphere_d1_runtime'@'localhost'` account.

## Implementation and evidence classification

This section separates implemented source from historically reported execution:

- Documented and implemented: Central configuration, the 15-table schema, models,
  services, health command, bootstrap service and audit foundation.
- Previously reported execution: migrations 1-5 against the isolated local `orgsphere` database
  with `orgsphere_d1_migration@localhost`.
- Previously reported migration status: all 5 migrations were recorded in
  `central_migrations` with status `Ran` for batch 1/2 as applicable.
- Previously reported schema inspection: all 15 inventory tables were visible
  to the migration account.
- Previously reported baseline inspection: one `platform` bootstrap row
  existed with `uninitialized`.
- Implemented singleton tests cover duplicate and invalid-FK behavior;
  previously reported live database inspection found no Developer designation.
- Implemented bootstrap tests cover retry, stale-attempt and
  initialized-prerequisite behavior; prior reports state they passed with
  SQLite-backed tests. No WebAuthn row or Developer identity was created.
- Previously reported privilege evidence: both accounts authenticate as `@localhost`; runtime allowed
  bootstrap UPDATE and audit INSERT were verified; runtime DELETE, DDL and
  unrelated-schema access were denied.
- Previously reported migration checks: CREATE in `orgsphere`,
  migration-ledger access and migration status were verified; database
  creation and unrelated-schema access were denied.
- Previously reported TLS result: both D1 accounts connected with TLS and
  `TLS_AES_256_GCM_SHA384` when certificate verification is disabled. A
  certificate-verifying connection through `127.0.0.1` currently fails because
  the WAMP certificate CN does not match the endpoint. Identity verification
  remains unresolved and is not production-ready.
- Previously reported backup: an SQL backup of the pre-migration database was created locally
  outside the repository with zero pre-existing data rows.
- Automated test counts are previously reported: the Central foundation suite passes 10 tests with 51
  assertions; the full Laravel suite passes 12 tests with 53 assertions.
- Configuration correction: `DB_CONNECTION` now selects `central` and
  `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=false` is explicit for the documented
  local CN mismatch; TLS encryption remains enabled.
- Previously reported rollback: a named disposable MySQL database
  `orgsphere_d1_verification_20261205` was absent, freshly migrated,
  baseline-seeded, rolled back with all five migrations, re-migrated, and
  verified with 15 tables and five migration-ledger rows. The disposable
  database was then removed. No rollback was performed against `orgsphere`.

No credentials, secret values, or database dumps belong in this report.
