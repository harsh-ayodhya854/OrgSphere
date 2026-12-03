# Technical Decision Register

Status values:

- **Accepted - Previously Finalized**
- **Recommended - Pending Owner Approval**
- **Owner Decision Required**
- **Deferred**
- **Not Applicable**

No recommendation in this register is owner-approved.

## TDR-001 - Authorization and Spatie Permission

- **Topic:** Central and tenant authorization, custom RBAC and package suitability.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Spatie Permission is not installed in the current Composer dependencies. OrgSphere requires separate central and tenant authorization, tenant-specific custom roles, permanent roles and cross-database isolation.
- **Available options:**
  1. Adopt Spatie Permission separately for central and tenant domains after isolation verification.
  2. Build maintainable central and tenant authorization services without the package.
  3. Use one package configuration with request-time database switching.
- **Advantages:** Package adoption may reduce role/permission CRUD work. A first-party service can be isolated explicitly. Separate package instances provide familiar permission APIs.
- **Disadvantages:** Request-time switching risks singleton, cache and morph contamination. Package usage requires guard, team and registrar testing. First-party services require more internal work.
- **Security implications:** A tenant permission or role must not authorize a user in another tenant. Central and tenant permission caches, guards and models must be isolated. Tenant revocation must invalidate tenant access.
- **Performance implications:** Cache namespaces and registrar state can affect authorization latency. Global package configuration can reduce safety more than it saves.
- **Operational implications:** Separate domain migrations and cache versions are operationally complex but auditable.
- **Recommended option:** Do not adopt Spatie during Phase 1. Future implementation should use explicit central and tenant authorization services. Reconsider Spatie only after package isolation tests prove separate guards, caches, morph relations and queue behavior.
- **Reason:** Package isolation cannot be proven from package declarations alone and package-supported connection switching is not sufficient evidence.
- **Implementation impact:** Central capability checks and tenant role/permission checks have separate services, tables and caches.
- **Required tests:** Cross-tenant role use, guard separation, cache contamination, PermissionRegistrar state, morph relations, worker reuse, revocation and tenant suspension.
- **Approval requirement:** Owner approval for package adoption or first-party authorization service.
- **Dependencies:** Guard/session boundaries, cache strategy, tenant connection lifecycle.

## TDR-002 - Central and Tenant Authentication

- **Topic:** Central platform authentication, tenant authentication, sessions and API tokens.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Platform Super Admin/Developer identities are central. Tenant Admin/Employee identities are tenant-local. The Developer uses one central session across organizations.
- **Available options:**
  1. Separate central and tenant guards/sessions with tenant-bound Sanctum tokens.
  2. One guard with tenant claims and server-side resolution.
  3. External identity provider for one or both domains.
- **Advantages:** Separate boundaries prevent token and session leakage. One central guard supports Developer switching. External identity may centralize MFA.
- **Disadvantages:** Separate boundaries require clear login, reset and logout flows. External identity adds infrastructure and recovery dependencies.
- **Security implications:** Tenant tokens must never switch tenant contexts. Central Super Admin access must not create tenant membership. Selected tenant context must be server validated.
- **Performance implications:** Guard and context validation add request overhead. Cache validation must remain tenant-scoped.
- **Operational implications:** Multiple session stores and revocation rules increase operational complexity.
- **Recommended option:** Separate central and tenant guards and sessions. Tenant tokens are permanently tenant-bound. Central Developer switching is represented as server-validated selected tenant context, not a tenant login.
- **Reason:** It matches the finalized identity and tenant isolation requirements.
- **Implementation impact:** Separate auth routes, middleware, logout/revocation and token tables or policies.
- **Required tests:** Central/tenant login separation, cross-domain token use, logout, suspension, tenant switching and context clearing.
- **Approval requirement:** Owner approval before implementation.
- **Dependencies:** MFA, Sanctum, domain verification, cache and session storage.

## TDR-003 - MFA

- **Topic:** Mandatory authentication for the Developer account.
- **Current status:** OWNER APPROVED
- **Context:** The platform-level Developer identity requires mandatory phishing-resistant authentication. This approval does not automatically extend to Organization Admin or Employee authentication.
- **Approved approach:** WebAuthn passkeys with mandatory authenticator user verification. A primary passkey and a separate backup passkey are supported. Recovery codes are hashed and single-use. Recovery and passkey lifecycle events are audited.
- **Security implications:** Challenge validation, Relying Party ID and allowed-origin checks, replay resistance and mandatory user verification are required. Passkey recovery and replacement require controlled approval and revocation of unauthorized sessions and credentials.
- **Operational implications:** User verification may use an authenticator-supported PIN or biometric. Biometric availability must not be assumed.
- **Implementation impact:** Central passkey credential storage and lifecycle, challenge validation, recovery-code storage and controlled recovery. Password-only and SMS-only fallback are not equivalent alternatives.
- **Required tests:** Enrollment, assertion, wrong origin/Relying Party ID, replay, missing user verification, recovery use, revoked credential, device loss and bootstrap takeover.
- **Approval requirement:** Architecture approved by the owner. Implementation remains unauthorized.
- **Dependencies:** Central identity storage, passkey credential lifecycle, audit, session revocation and controlled recovery.

## TDR-004 - Tenant Credential and Secret Management

- **Topic:** Encryption and retrieval of tenant database credentials and application secrets.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Tenant credentials must be encrypted at rest with keys separate from encrypted data.
- **Available options:**
  1. Application envelope encryption with a separately protected key.
  2. MySQL-managed or OS-managed secrets plus application wrappers.
  3. External secret manager.
- **Advantages:** Envelope encryption is controllable locally. External secret managers improve rotation and audit. OS/MySQL stores reduce application key handling.
- **Disadvantages:** Key loss can make credentials unrecoverable. External managers add operational dependency.
- **Security implications:** Never log plaintext credentials. Separate runtime, migration and provisioning credentials. Rotations must preserve rollback.
- **Performance implications:** Secret retrieval should be rare and cached only in protected process memory.
- **Operational implications:** Key backup, rotation, key escrow and emergency decryption require documented responsibilities.
- **Recommended option:** Application envelope encryption for the initial design, subject to a production secret-manager review. The key remains separate from the Central DB.
- **Reason:** It provides a bounded initial design without assuming a deployment-specific secret platform.
- **Implementation impact:** Central tenant connection metadata, key reference/version, decryption service and rotation procedures.
- **Required tests:** Rotation, stale credential, key missing, key-loss recovery and secret logging checks.
- **Approval requirement:** Owner approval of key storage and rotation responsibility.
- **Dependencies:** Provisioning privileges, credential decryption context and backup encryption.

## TDR-005 - MySQL Least-Privilege Accounts

- **Topic:** Separate MySQL responsibilities and minimum privileges.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Dedicated users and grants are deferred. Accounts must cover provisioning, migration, runtime, backup and monitoring.
- **Available options:**
  1. One root/shared account.
  2. Separate Central Runtime, Central Migration, Database Provisioning, Central Registry, dedicated Tenant Runtime, Tenant Migration and read-only Monitoring accounts.
  3. Tenant runtime plus migration accounts dynamically provisioned per tenant.
- **Advantages:** Separate accounts limit blast radius and provide auditable responsibility. Per-tenant runtime accounts provide stronger isolation but more operational complexity.
- **Disadvantages:** A root/shared account is unsafe. Per-tenant account creation and rotation require provisioning automation.
- **Security implications:** Provisioning accounts must not be ordinary runtime accounts. Tenant runtime accounts must not access Central DB or other tenants.
- **Performance implications:** Additional accounts have negligible runtime impact. Provisioning complexity affects provisioning throughput.
- **Operational implications:** Account rotation and privileged automation require explicit key and credential processes.
- **Recommended option:** Separate Central Runtime, Central Migration, Database Provisioning, Central Registry, dedicated per-Tenant Runtime, Tenant Migration, Backup/Restore and Monitoring responsibility classes. Database Provisioning and Central Registry must never share a credential. One dedicated encrypted runtime credential per Tenant DB is the default recommendation.
- **Minimum privileges:**
  - Central runtime: Central DB SELECT/INSERT/UPDATE and required stored procedure access; no DDL or blanket DELETE.
  - Central migration: Central DB DDL/DML plus migration table management.
  - Tenant runtime: SELECT/INSERT/UPDATE and required tenant functions within one dedicated tenant DB; no DDL, blanket DELETE, Central DB or provisioning access.
  - Database provisioning: narrowly approved CREATE DATABASE and database-level provisioning operations only; no Central Registry DML.
  - Central registry: approved Central DB SELECT/INSERT/UPDATE only; no CREATE DATABASE or global database-server privileges.
  - Tenant migration: tenant DDL/DML and migration history for one intended tenant; no database create/drop or cross-tenant access.
  - Backup/restore: backup privilege and specific restore scope; no interactive application login.
  - Monitoring: metadata and read-only aggregate access; no application table modification.
- **Reason:** Separation contains credential misuse and makes provisioning and runtime responsibilities auditable.
- **Implementation impact:** Account bootstrap, grants, connection metadata and rotation scripts.
- **Required tests:** Negative cross-tenant access, denied DDL for runtime users, migration success and backup restore in approved rehearsal.
- **Approval requirement:** Owner approval is mandatory before accounts or grants are changed.
- **Dependencies:** Credential encryption, provisioning and migration orchestration.

## TDR-006 - Domain and Organization Verification

- **Topic:** Subdomain/custom-domain ownership and organization resolution.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Tenant resolution may use verified subdomains, custom domains, organization code or invitation.
- **Available options:**
  1. DNS TXT verification.
  2. HTTP challenge file.
  3. Platform-controlled subdomains only.
  4. DNS TXT plus renewal checks.
- **Advantages:** DNS TXT supports custom domains and is automatable. Subdomains are simplest. HTTP challenges prove web-host control.
- **Disadvantages:** DNS changes delay activation. HTTP challenges require public routing. Subdomains do not cover custom domains.
- **Security implications:** Domain takeover and stale mapping are serious risks. Suspended organizations must stop domain access.
- **Performance implications:** Resolution cache should have bounded TTL and verification-state invalidation.
- **Operational implications:** Verification expiration and renewal require monitoring.
- **Recommended option:** Verified subdomains plus DNS TXT verification for custom domains.
- **Reason:** It supports both platform-hosted and custom-domain options while keeping mapping server-validated.
- **Implementation impact:** Domain tables, verification challenges, status and cache invalidation.
- **Required tests:** Duplicate domain, takeover, expired verification, suspended tenant, renewal and DNS change.
- **Approval requirement:** Owner approval of custom-domain support policy.
- **Dependencies:** Tenant resolution and organization lifecycle.

## TDR-007 - Password Reset and Account Recovery

- **Topic:** Separate recovery for platform and tenant identities.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Platform Super Admin, Developer, Owner, Tenant Admin and Employee have different trust boundaries.
- **Available options:**
  1. Separate central and tenant reset flows.
  2. Shared reset broker with isolated identity stores.
  3. External IdP reset for all identities.
- **Advantages:** Separate flows reduce cross-domain abuse. External IdP may simplify MFA/recovery. Shared broker can reduce code.
- **Disadvantages:** Shared broker risks identity ambiguity and tenant ambiguity. External IdP changes ownership.
- **Security implications:** Tokens must expire, be single-use and auditable. Email alone cannot resolve a tenant. Recovery abuse needs rate limits.
- **Performance implications:** Reset flows are low-volume.
- **Operational implications:** Developer recovery needs a stronger approved procedure and multiple independent checks.
- **Recommended option:** Separate central and tenant reset workflows, with tenant context validated before tenant reset.
- **Reason:** This preserves separate identity stores and prevents email ambiguity.
- **Implementation impact:** Separate routes, reset tokens, MFA integration and audit events.
- **Required tests:** Expired/replayed tokens, cross-tenant email, suspended tenant, Developer recovery, reset revocation.
- **Approval requirement:** Owner approval for Developer and Super Admin recovery procedure.
- **Dependencies:** MFA, identity storage and domain resolution.

## TDR-008 - Tenant Migration and Rollback

- **Topic:** Central and tenant migration orchestration.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Tenant databases require independent migration history and resumable provisioning/migration operations.
- **Available options:**
  1. Direct Artisan commands per tenant.
  2. Central queue orchestration with per-tenant state records.
  3. External migration runner.
- **Advantages:** Central orchestration is observable and resumable. External runners offer deployment integration.
- **Disadvantages:** Direct commands are error-prone. Queues can retain stale context.
- **Security implications:** Use migration credentials separate from runtime credentials. Validate tenant state and database identity before migration.
- **Performance implications:** Scheduling must avoid all tenants migrating concurrently. Batch or maintenance windows reduce peak load.
- **Operational implications:** Forward-only migrations are safer than automatic rollback. Partial migrations require recovery and compatibility plans.
- **Recommended option:** Central resumable migration orchestration with tenant migration state, locking, idempotency, forward-only migrations and explicit large-tenant scheduling.
- **Reason:** It supports partial failure recovery without destructive database operations.
- **Implementation impact:** Central migration state, queue jobs, migration locks and tenant versioning.
- **Required tests:** Duplicate execution, interruption, retry, partial migration, lock timeout, maintenance mode and rollback limitations.
- **Approval requirement:** Owner approval for migration runner and maintenance policy.
- **Dependencies:** Provisioning, backup tooling and dedicated migration privileges.

## TDR-009 - Cross-Tenant Reporting

- **Topic:** Platform-wide reporting without cross-database SQL joins.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Organization-level reports stay local. Platform reporting requires controlled aggregate or fan-out collection.
- **Available options:**
  1. Central snapshot collection.
  2. Fan-out queries across authorized tenants.
  3. Dedicated reporting/read model.
  4. Future analytics infrastructure.
- **Advantages:** Snapshots improve performance. Fan-out is fresher and simpler to isolate. Reporting models support scale.
- **Disadvantages:** Snapshots can be stale. Fan-out increases latency and partial-failure complexity. Read models require synchronization.
- **Security implications:** Every tenant result needs validation and audit. Employee-level detail requires separate authorization.
- **Performance implications:** Fan-out must parallelize/batch within limits and support timeouts.
- **Operational implications:** Partial tenant failure must be visible and not produce misleading totals.
- **Recommended option:** Aggregate snapshots for default global dashboards; fan-out for authorized on-demand reports; dedicated read models later if scale requires them.
- **Reason:** It avoids joins across independent databases and separates aggregate monitoring from sensitive detail.
- **Implementation impact:** Reporting jobs, snapshot schema, fan-out collector and audit.
- **Required tests:** Tenant isolation, partial failure, stale snapshot, pagination and cross-tenant authorization.
- **Approval requirement:** Owner approval of reporting data retention and detail access.
- **Dependencies:** Developer Console, audit, tenant status and queue context.

## TDR-010 - Queue and Background Tenant Context

- **Topic:** Tenant-safe background jobs, notifications and exports.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Queue worker reuse can leak in-memory tenant connections and authorization state.
- **Available options:**
  1. Tenant ID in payload and revalidate centrally.
  2. Encrypted tenant context in payload.
  3. Job performs no tenant operations.
- **Advantages:** Payload context is explicit. Revalidation prevents stale status. Tenant-free jobs avoid all context risk.
- **Disadvantages:** Payload tenant IDs can be spoofed if replayed or unsigned. Encrypted payload adds key management.
- **Security implications:** Jobs must not contain database credentials or secrets. Worker must validate tenant status and authorization/audit context.
- **Performance implications:** Resolving tenant context per job adds a central lookup and connection setup.
- **Operational implications:** Failed/suspended tenant jobs need retry policy and cleanup.
- **Recommended option:** Carry opaque tenant ID plus job type in signed/validated payload data, revalidate status centrally and configure the connection only for the job.
- **Reason:** It allows tenant work while preventing stale worker context and credential exposure.
- **Implementation impact:** Job base type, tenant context manager, cleanup middleware and failed-job audit.
- **Required tests:** Worker reuse, suspended tenant, invalid tenant ID, retry, notification/export isolation and exception cleanup.
- **Approval requirement:** Owner approval before tenant-aware queues are implemented.
- **Dependencies:** Tenant registry, connection lifecycle and cache separation.

## TDR-011 - Backup and Disaster Recovery

- **Topic:** Central, tenant and storage backup and restore.
- **Current status:** Owner Decision Required
- **Context:** Source-code changes use the approved Git workflow; a separate
  local project copy is not an implementation gate. Database, tenant and
  storage backup/recovery policy remains an owner decision, and RPO/RTO targets
  are not finalized.
- **Available options:**
  1. Logical mysqldump backups plus private storage snapshot.
  2. Percona XtraBackup physical backups for point-in-time recovery.
  3. Managed database backup and snapshot infrastructure.
- **Advantages:** Logical backups are portable. Physical backups support faster/PITR recovery. Managed tooling reduces administration.
- **Disadvantages:** Logical restore is slower. Physical restore is less portable. Managed infrastructure may require platform decisions.
- **Security implications:** Backups must be encrypted and key recovery must be separate. Restore access must be audited.
- **Performance implications:** Backup load and retention affect storage and database performance.
- **Operational implications:** Restore rehearsals and monitoring are mandatory.
- **Recommended option:** Provision per-tenant and central MySQL backups with encrypted snapshots and point-in-time capability. Select tooling after RPO/RTO approval.
- **Reason:** It supports organization-level restore and platform recovery without choosing an owner-specific RPO/RTO.
- **Implementation impact:** Scheduling, retention, encryption, restore runbooks and verification.
- **Required tests:** Restore sample, integrity, tenant isolation, key recovery, PITR and platform-wide rehearsal.
- **Approval requirement:** Owner must approve RPO/RTO, retention and production-grade rehearsal scope.
- **Dependencies:** Encryption key management and least-privilege backup account.

## TDR-013 - Developer Account Uniqueness and Lifecycle

- **Topic:** Enforcing exactly one personal Developer account.
- **Current status:** Accepted - Previously Finalized
- **Context:** Exactly one Developer account exists in the Central DB with permanent `super_admin` and `platform.developer_console.access`, owner-approved WebAuthn passkeys and one central session.
- **Available options:**
  1. One-row/dedicated singleton table with database uniqueness.
  2. Unique application flag on a platform-user record.
  3. Bootstrap-state table plus application-only validation.
- **Advantages:** A dedicated singleton table gives independent database enforcement. A unique designation on `platform_users` uses fewer tables. Bootstrap state can support recovery.
- **Disadvantages:** A unique flag without another constraint can be invalid or lost. Application-only validation is vulnerable to races and restore inconsistencies.
- **Security implications:** Duplicate Developer identities or capability inheritance would enable cross-tenant and Developer privilege abuse. Recovery and restore must preserve exactly one account.
- **Performance implications:** Singleton checks occur only during bootstrap, recovery and privilege changes.
- **Operational implications:** Replacement requires controlled deactivation/revocation and audit.
- **Recommended option:** Dedicated Central DB singleton/dedicated Developer identity designation with a database-enforced unique constraint, supplemented by concurrency-safe bootstrap and lifecycle auditing.
- **Reason:** The finalized one-account requirement needs enforcement outside application validation.
- **Implementation impact:** Central schema, bootstrap state, primary/backup passkey enrollment, hashed recovery, session revocation and replacement workflows.
- **Required tests:** Duplicate creation, concurrent bootstrap, developer/Super Admin capability combinations, passkey loss/recovery, account replacement and restore reconciliation.
- **Approval requirement:** Implementation details remain future work requiring owner approval; the exactly-one requirement itself is previously finalized.
- **Dependencies:** Central passkey authentication, authentication, capability model and restore validation.

## TDR-012 - First-Session Marker Ownership

- **Topic:** Ownership and synchronization of `organizations.first_session_activated_at`.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** The marker is authoritative for the initial zero-active-session exception and must survive session closure and creation.
- **Available options:**
  1. Authoritative in the Central Platform DB.
  2. Authoritative in the organization Tenant DB.
  3. Authority in one DB with a derived mirror in the other.
- **Advantages:** Central authority supports platform-level reporting. Tenant authority gives an atomic session activation transaction. A mirror can improve local reporting.
- **Disadvantages:** Central updates require a second transaction and restore synchronization. Tenant authority is outside central reporting but remains recoverable in tenant backup. A mirror creates divergence risk.
- **Security implications:** Central mirroring is unnecessary cross-database data exposure. Tenant authority limits marker access to tenant context.
- **Performance implications:** A tenant-only marker avoids cross-database writes.
- **Operational implications:** Tenant restore restores the marker with tenant data. Central restore does not alter it.
- **Recommended option:** Authoritative Tenant DB field in `organizations.first_session_activated_at`; no mirror.
- **Reason:** Activation is tenant-local and must be atomic with the active-session rule. Cross-database updates have no atomic transaction guarantee.
- **Implementation impact:** Tenant activation service updates marker and session state in one transaction. Central registry stores no authority copy.
- **Required tests:** First activation, concurrency, failed activation, closure, new session, tenant backup restore and central restore.
- **Approval requirement:** Owner approval to confirm tenant authority.
- **Dependencies:** Tenant restore, session activation locking and Central/Tenant DB architecture.

## TDR-014 - Provisioning and Central Registry Credential Separation

- **Decision ID:** TDR-014
- **Topic:** Separation of database provisioning, Central Registry and migration credentials.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Organization provisioning requires database creation, Central metadata writes and Tenant schema migrations. A combined credential would give both database-administration and application-level access to one compromise target.
- **Available options:**
  1. One combined provisioning credential.
  2. Separate Database Provisioning and Central Registry credentials.
  3. Isolated provisioning service/worker with short-lived credentials.
- **Advantages:** Separate credentials reduce blast radius and improve audit. Short-lived credentials limit exposure. A combined credential is simpler operationally.
- **Disadvantages:** Separate credentials require credential orchestration, state and failure reconciliation.
- **Security implications:** The database credential must not access Central application metadata. The Central credential must not create or drop databases or manage grants.
- **Performance implications:** Additional credential resolution may add provisioning latency only.
- **Operational implications:** Provisioning retry and crash recovery must identify which component completed.
- **Recommended option:** Separate Database Provisioning, Central Registry, Tenant Migration and Tenant Runtime responsibilities, with short-lived credentials where practical.
- **Reason:** It prevents one compromise from gaining both database-administration and application-registry capabilities.
- **Implementation impact:** Provisioning components, isolated connections, state records and credential secrets.
- **Required tests:** Partial failure, duplicate request, concurrency, credential expiry and cross-privilege denial.
- **Approval requirement:** Owner approval before any provisioning credential or account exists.
- **Dependencies:** Central registry, encrypted credentials, migration orchestration and backup.

## TDR-015 - Per-Tenant Runtime Credentials

- **Decision ID:** TDR-015
- **Topic:** Database credential model for normal tenant operations.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Tenant runtime access must be isolated by database, not only by application authorization.
- **Available options:**
  1. One credential per Tenant DB.
  2. Shared runtime credential pool.
  3. Hybrid routing with a tiered credential model.
- **Advantages:** Per-tenant credentials contain leakage and support independent revocation/rotation. Shared credentials reduce inventory and pools. Hybrid may balance workload.
- **Disadvantages:** Per-tenant credentials increase secret and connection inventory. Shared credentials have broad blast radius and may allow cross-database privilege.
- **Security implications:** Per-tenant credentials must have no CREATE/DROP/GRANT or Central/provisioning access.
- **Performance implications:** Connection and credential pools may exhaust database or worker limits.
- **Operational implications:** Tenant-specific rotation, stale connection cleanup and queue worker isolation are required.
- **Recommended option:** One dedicated encrypted runtime credential per Tenant DB is the default. A shared pool is only a future alternative if equivalent database-level isolation is demonstrated and separately owner-approved.
- **Reason:** Database-level isolation is stronger and easier to audit than application-only routing.
- **Implementation impact:** Central credential registry, decryption, dynamic connections and job cleanup.
- **Required tests:** Tenant switch, worker reuse, wrong tenant, suspended tenant, rotation and connection exhaustion.
- **Approval requirement:** Owner approval of the credential model and secret storage.
- **Dependencies:** Credential encryption, Tenant DB registry, connection lifecycle and queue architecture.

## TDR-016 - Developer Singleton Schema

- **Decision ID:** TDR-016
- **Topic:** Database-level exactly-one Developer account designation.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** The exactly-one Developer requirement is finalized; a uniqueness constraint is not enough to prove that exactly one row exists after bootstrap.
- **Available options:**
  1. `platform_users` designation.
  2. Separate `platform_developer_identity` row.
  3. Dedicated system-account designation.
- **Advantages:** A separate singleton table gives fixed referential and uniqueness constraints. A designation column is simpler. Dedicated system-account design may formalize bootstrap.
- **Disadvantages:** All require controlled bootstrap/recovery. Restore can leave stale identity state.
- **Security implications:** Duplicate or stale Developer identities can escalate cross-tenant access.
- **Performance implications:** Singleton validation is low-frequency.
- **Operational implications:** Replacement requires deactivation, audit and session revocation.
- **Recommended option:** Separate `platform_developer_identity` singleton table with a foreign key and database uniqueness, plus concurrency-safe bootstrap and exactly-one verification.
- **Reason:** It makes uniqueness independently enforceable and keeps role/capability authorization separate.
- **Implementation impact:** Central schema, bootstrap lock, MFA, account lifecycle and restore reconciliation.
- **Required tests:** Duplicate designation, concurrent bootstrap, partial bootstrap, deactivation, replacement and restore.
- **Approval requirement:** Owner approval of the implementation schema; finalized exactly-one requirement remains accepted.
- **Dependencies:** Central authentication, MFA, capability model and backup recovery.

## TDR-017 - Runtime DELETE Privilege Minimization

- **Decision ID:** TDR-017
- **Topic:** Restricting physical deletion for runtime accounts.
- **Current status:** Recommended - Pending Owner Approval
- **Context:** Runtime `DELETE` can remove historical or audit data if granted uniformly.
- **Available options:**
  1. Blanket runtime DELETE.
  2. Table-specific DELETE.
  3. No ordinary DELETE; separate cleanup/restricted deletion service.
- **Advantages:** Blanket DELETE simplifies cleanup but is unsafe. Table-specific or separate cleanup contains risk.
- **Disadvantages:** Lifecycle/status models require design effort and cleanup policy.
- **Security implications:** Audit, session, attendance and punch data need stronger protection.
- **Performance implications:** Soft deletion may require indexes and reporting filters.
- **Operational implications:** Physical deletion needs maintenance credentials and exception procedures.
- **Recommended option:** No blanket DELETE; table-specific minimal DELETE only for justified temporary data; restricted deletion service for approved sensitive operations.
- **Reason:** Historical, security and correction records require stronger integrity safeguards.
- **Implementation impact:** Table-specific grants, lifecycle states, cleanup jobs and deletion audit.
- **Required tests:** Audit/attendance/punch deletion denial, cascade protection, approved cleanup and restore.
- **Approval requirement:** Owner approval of table-specific grant and retention policy.
- **Dependencies:** Data schema, backup/restore and audit requirements.

## TDR-018 - Developer WebAuthn Passkey Policy

- **Decision ID:** TDR-018
- **Topic:** Developer Authentication with WebAuthn Passkeys
- **Current status:** OWNER APPROVED
- **Context:** The platform-level Developer identity is the only identity covered by this decision. Organization Admin and Employee authentication is not changed by this approval.
- **Approved approach:** Developer authentication must use WebAuthn passkeys with mandatory authenticator user verification. A primary passkey must be registered, and separate backup passkey support must be provided for account continuity. Recovery codes must be securely generated and stored only in hashed form and must be usable exactly once. Recovery and passkey lifecycle events must be audited. Sensitive Developer operations require fresh authentication or re-verification.
- **Security implications:** Validate every challenge and assertion for the expected Relying Party ID and allowed origin, and enforce nonce, signature, user-verification and replay controls. Protect recovery and replacement with strong approval, rate limits, session revocation and immutable audit evidence. Unauthorized passkey replacement or account takeover must trigger revocation and recovery. Password-only or SMS-only fallback must not be treated as an equivalent authentication method.
- **Implementation considerations:** Credential attestation and account recovery details remain implementation choices within the approved passkey policy. Storage, browser support, recovery authorization and re-verification thresholds require implementation-level security review.
- **Operational implications:** User verification may use an authenticator-supported PIN or biometric. Device loss must be handled through the separate backup passkey or a controlled, auditable recovery process.
- **Required tests:** Challenge replay and expiry; wrong origin/Relying Party ID; missing or failed user verification; primary and backup passkey lifecycle; hashed single-use recovery codes; recovery replay; removal/replacement; sensitive-action re-verification; unauthorized replacement; account takeover; and session revocation.
- **Approval requirement:** Owner architecture approval is granted. Code, credentials, database changes and application implementation are not authorized.
