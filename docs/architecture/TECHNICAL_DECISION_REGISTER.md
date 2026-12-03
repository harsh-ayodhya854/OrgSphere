# Technical Decision Register

Status values:

- **OWNER APPROVED - ARCHITECTURE BASELINE**
- **Accepted - Previously Finalized**
- **IMPLEMENTATION OR OPERATIONAL APPROVAL REQUIRED**
- **Deferred**
- **Not Applicable**

The owner-approved architecture baseline was recorded on 2026-12-03.
Architecture approval does not authorize implementation, database changes,
credential generation, infrastructure configuration or production rollout.

## TDR-001 - Authorization and Spatie Permission

- **Topic:** Central and tenant authorization, custom RBAC and package suitability.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE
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
- **Owner-approved architecture baseline:** Use Spatie Laravel Permission for organization-level custom roles and permissions, isolated within each tenant database. Keep central platform Super Admin authorization in a separate central authorization layer. Tenant roles and permissions never grant platform privileges. Do not switch a global package registrar between Central and Tenant databases at request time.
- **Reason:** Tenant-local permission storage preserves tenant isolation while keeping platform capabilities within the Central authorization boundary.
- **Implementation impact:** Central capability checks and tenant role/permission checks have separate services, tables and caches.
- **Required tests:** Cross-tenant role use, guard separation, cache contamination, PermissionRegistrar state, morph relations, worker reuse, revocation and tenant suspension.
- **Approval requirement:** The architecture choice is owner-approved. Package installation, version selection, implementation and isolation testing require separate implementation authorization.
- **Dependencies:** Guard/session boundaries, cache strategy, tenant connection lifecycle.

## TDR-002 - Central and Tenant Authentication

- **Topic:** Central platform authentication, tenant authentication, sessions and API tokens.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE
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
- **Owner-approved architecture baseline:** Use separate `central` and `tenant` guards and providers. The central provider authenticates platform identities against the Central DB; the tenant provider authenticates tenant identities only after a trusted tenant resolver validates the organization and active tenant database. Central route groups use central authentication and platform capability checks only. Tenant route groups resolve and validate tenant context, require an active organization, then apply tenant authentication, permissions and resource/branch policies. Central and tenant sessions use separate host-only cookies (`orgsphere_central_session` and `orgsphere_tenant_session`) and isolated session context. Logout and invalidation affect only their own boundary. Never allow one domain's session to authenticate the other.
- **API token baseline:** Keep Central and Tenant API authentication separate. Tenant tokens are permanently bound to one tenant; each request verifies token ownership, tenant identity and active status server-side. Do not trust a client-supplied tenant ID alone. Define expiry, rotation, revocation and audit before enabling tokens; if no approved expiry policy is configured, token issuance remains disabled.
- **Token implementation boundary:** No API token package, including Sanctum, is selected by this architecture baseline. Package selection and token implementation require separate authorization and security review.
- **Reason:** Independent authentication, session and token boundaries prevent identity or tenant context from crossing security domains.
- **Implementation impact:** Separate guard/provider configuration, central and tenant route groups, tenant-resolution and active-status middleware, boundary-specific logout/revocation, and token policies.
- **Required tests:** Central/tenant login separation, cross-domain token use, logout, suspension, tenant switching and context clearing.
- **Approval requirement:** The architecture baseline is owner-approved. Guard/provider names and middleware responsibilities above define boundaries, not existing PHP components or routes. Implementation and security testing remain unauthorized pending a separate phase approval.
- **Dependencies:** MFA, future API-token framework selection, domain
  verification, cache and session storage.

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
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE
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
- **Owner-approved architecture baseline:** Use envelope encryption for tenant database credentials. Keep master encryption keys outside the application database. Production should use a protected secret manager/KMS where one is available and approved. Never log plaintext credentials. Rotation and access events are controlled and audited.
- **Reason:** Envelope encryption separates encrypted tenant metadata from key custody, while allowing a deployment-approved KMS boundary.
- **Implementation impact:** Central tenant connection metadata, key reference/version, decryption service and rotation procedures.
- **Required tests:** Rotation, stale credential, key missing, key-loss recovery and secret logging checks.
- **Approval requirement:** The architecture is owner-approved. Provider selection, key custody, rotation intervals and recovery procedures require deployment-specific validation and operational approval. No key or credential is generated by this decision.
- **Dependencies:** Provisioning privileges, credential decryption context and backup encryption.

## TDR-005 - MySQL Least-Privilege Accounts

- **Topic:** Separate MySQL responsibilities and minimum privileges.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE; SQL PLAN AND OPERATIONS GATED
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
- **Owner-approved architecture baseline:** Separate Central Runtime, Central Migration, Database Provisioning, Central Registry, dedicated per-Tenant Runtime, Tenant Migration, Backup/Restore and Monitoring responsibilities. Database Provisioning and Central Registry never share a credential. Tenant Migration is restricted to its intended tenant database; Tenant Runtime is restricted to one tenant and required runtime operations. No blanket DELETE privilege is granted by default.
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
- **Approval requirement:** The privilege architecture is owner-approved; that approval does not authorize operational MySQL account or privilege changes. Before any MySQL user, password, grant or privilege operation, the owner must explicitly approve a detailed least-privilege SQL plan that defines each account's responsibility, documents each required privilege, specifies database scope and access boundaries, and includes a security review. Credential generation, account creation and grant execution remain separately gated.
- **Dependencies:** Credential encryption, provisioning and migration orchestration.

## TDR-006 - Domain and Organization Verification

- **Topic:** Subdomain/custom-domain ownership and organization resolution.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE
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
- **Owner-approved architecture baseline:** DNS TXT is the primary custom-domain ownership verification mechanism. A domain can be activated only after successful verification and controlled approval. Enforce unique tenant-domain mapping, require re-verification after ownership changes and audit verification, approval and activation events.
- **Reason:** DNS TXT provides explicit ownership proof while server-controlled activation and uniqueness checks prevent tenant-domain ambiguity.
- **Implementation impact:** Domain tables, verification challenges, status and cache invalidation.
- **Required tests:** Duplicate domain, takeover, expired verification, suspended tenant, renewal and DNS change.
- **Approval requirement:** The verification architecture is owner-approved. Domain-specific approval, DNS/provider configuration, renewal timing and operational ownership must be validated before enabling custom domains.
- **Dependencies:** Tenant resolution and organization lifecycle.

## TDR-007 - Password Reset and Account Recovery

- **Topic:** Separate recovery for platform and tenant identities.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE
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
- **Owner-approved architecture baseline:** Keep Central and Tenant recovery workflows separate. Resolve tenant context through a verified organization identifier or domain; never trust an arbitrary client-supplied tenant ID. Use hashed, expiring, single-use reset tokens, throttling and generic responses. On successful reset, invalidate the applicable sessions and API tokens and audit the event.
- **Reason:** Separate recovery boundaries prevent identity and tenant ambiguity and limit token replay.
- **Implementation impact:** Separate routes, reset tokens, MFA integration and audit events.
- **Required tests:** Expired/replayed tokens, cross-tenant email, suspended tenant, Developer recovery, reset revocation.
- **Approval requirement:** The architecture is owner-approved. Token lifetime, throttling thresholds, delivery channel, and the controlled Developer recovery procedure require implementation/security review before activation; recovery is disabled until those controls are configured.
- **Dependencies:** MFA, identity storage and domain resolution.

## TDR-008 - Tenant Migration and Rollback

- **Topic:** Central and tenant migration orchestration.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE; MIGRATION EXECUTION GATED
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
- **Owner-approved architecture baseline:** Use a central migration orchestration service. Keep central migration state centrally and migration history separately in each tenant database. Use concurrency locks, idempotent and resumable retries. A failure in one tenant must not roll back successful migrations elsewhere. Production schema changes are forward-only; corrective migrations are preferred to automatic rollback.
- **Recovery baseline:** Verify a recovery point before destructive changes. Destructive recovery or restore requires explicit separate approval. Record failed migration details and affected tenant; retry operations must be idempotent.
- **Reason:** Central coordination provides auditable progress while tenant-local migration history and forward fixes reduce cross-tenant failure impact.
- **Implementation impact:** Central migration state, queue jobs, migration locks and tenant versioning.
- **Required tests:** Duplicate execution, interruption, retry, partial migration, lock timeout, maintenance mode and rollback limitations.
- **Approval requirement:** The orchestration and recovery architecture is owner-approved. Runner implementation, maintenance windows, production execution and any destructive operation require separate implementation/operational approval.
- **Dependencies:** Provisioning, backup tooling and dedicated migration privileges.

## TDR-009 - Cross-Tenant Reporting

- **Topic:** Platform-wide reporting without cross-database SQL joins.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE; DETAIL ACCESS GATED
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
- **Owner-approved architecture baseline:** Central reporting uses controlled orchestration; aggregate reporting is the default. Detailed tenant business-data access requires explicit authorization and audit. Super Admin platform authority alone does not grant unrestricted tenant data access. Exceptional break-glass detail access is denied by default until a separately approved, audited emergency procedure exists.
- **Reason:** Controlled aggregation supports platform monitoring without turning platform authority into unrestricted tenant access.
- **Implementation impact:** Reporting jobs, snapshot schema, fan-out collector and audit.
- **Required tests:** Tenant isolation, partial failure, stale snapshot, pagination and cross-tenant authorization.
- **Approval requirement:** The access boundary is owner-approved. Retention period, detail-access purpose/approver and any emergency procedure require business/security validation before detailed reporting is enabled.
- **Dependencies:** Developer Console, audit, tenant status and queue context.

## TDR-010 - Queue and Background Tenant Context

- **Topic:** Tenant-safe background jobs, notifications and exports.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE; JOB EXECUTION GATED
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
- **Owner-approved architecture baseline:** Every tenant-related job carries an explicit tenant identifier, never database credentials. Resolve and validate tenant identity and active status for every execution, configure tenant connections through the controlled lifecycle, and clear connection/context on completion or failure. Retries repeat validation and cannot inherit context from another job. Failures retain tenant-safe identifiers/correlation data and sanitized diagnostics only.
- **Reason:** Per-job validation and cleanup prevent worker reuse from carrying identity or connection state across tenants.
- **Implementation impact:** Job base type, tenant context manager, cleanup middleware and failed-job audit.
- **Required tests:** Worker reuse, suspended tenant, invalid tenant ID, retry, notification/export isolation and exception cleanup.
- **Approval requirement:** The architecture is owner-approved. Queue implementation, retry limits, diagnostic retention and load testing require separate implementation/operational approval.
- **Dependencies:** Tenant registry, connection lifecycle and cache separation.

## TDR-011 - Backup and Disaster Recovery

- **Topic:** Central, tenant and storage backup and restore.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE; TARGETS PROVISIONAL
- **Context:** Source-code changes use the approved Git workflow; a separate
  local project copy is not an implementation gate. Central, tenant and private
  storage backup/recovery are separate operational responsibilities.
- **Available options:**
  1. Logical mysqldump backups plus private storage snapshot.
  2. Percona XtraBackup physical backups for point-in-time recovery.
  3. Managed database backup and snapshot infrastructure.
- **Advantages:** Logical backups are portable. Physical backups support faster/PITR recovery. Managed tooling reduces administration.
- **Disadvantages:** Logical restore is slower. Physical restore is less portable. Managed infrastructure may require platform decisions.
- **Security implications:** Backups must be encrypted and key recovery must be separate. Restore access must be audited.
- **Performance implications:** Backup load and retention affect storage and database performance.
- **Operational implications:** Restore rehearsals and monitoring are mandatory.
- **Owner-approved architecture baseline:** Maintain separate Central Registry and per-tenant database recovery procedures; use encrypted backups with protected off-site copies, defined retention, integrity verification and scheduled restore drills. Validate tenant registry, tenant database and credential consistency after restore. Provisional service objectives are RPO 24 hours and RTO 8 hours; these are targets for infrastructure validation and restore testing, not claims of achieved service levels.
- **Reason:** The baseline provides separate recovery boundaries and measurable provisional objectives without claiming deployed capability.
- **Implementation impact:** Scheduling, retention, encryption, restore runbooks and verification.
- **Required tests:** Restore sample, integrity, tenant isolation, key recovery, PITR and platform-wide rehearsal.
- **Approval requirement:** The recovery architecture and provisional targets are owner-approved. Infrastructure capacity, final retention schedule, selected tooling, key custody and target achievement require validation and separate operational approval before production use.
- **Dependencies:** Encryption key management and least-privilege backup account.

## TDR-013 - Developer Account Uniqueness and Lifecycle

- **Topic:** Enforcing exactly one personal Developer account.
- **Current status:** Accepted - Previously Finalized
- **Context:** Before secure bootstrap completes, zero Developer identities may exist. The schema must prevent more than one; after successful bootstrap, exactly one Developer identity exists in the Central DB with permanent `super_admin` and `platform.developer_console.access`, owner-approved WebAuthn passkeys and one central session.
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
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE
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
- **Owner-approved architecture baseline:** The Tenant DB is authoritative for `organizations.first_session_activated_at`; do not maintain a duplicate Central DB marker. After restore/recovery, derive and reconcile session state from authoritative tenant data while preserving transactional and concurrency-safe activation.
- **Reason:** First-session activation is a tenant-local invariant and must commit atomically with tenant session state.
- **Implementation impact:** Tenant activation service updates marker and session state in one transaction. Central registry stores no authority copy.
- **Required tests:** First activation, concurrency, failed activation, closure, new session, tenant backup restore and central restore.
- **Approval requirement:** Tenant authority and no Central mirror are owner-approved. Schema creation and activation implementation remain unauthorized.
- **Dependencies:** Tenant restore, session activation locking and Central/Tenant DB architecture.

## TDR-014 - Provisioning and Central Registry Credential Separation

- **Decision ID:** TDR-014
- **Topic:** Separation of database provisioning, Central Registry and migration credentials.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE; CREDENTIAL OPERATIONS GATED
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
- **Owner-approved architecture baseline:** Keep Database Provisioning, Central Registry, Tenant Migration and Tenant Runtime responsibilities and credentials separate. The provisioning identity has only the scope necessary for approved provisioning; Central Registry has no server-wide provisioning privileges. Use short-lived provisioning credentials where practical.
- **Reason:** Separation prevents a single credential compromise from combining server provisioning and Central application access.
- **Implementation impact:** Provisioning components, isolated connections, state records and credential secrets.
- **Required tests:** Partial failure, duplicate request, concurrency, credential expiry and cross-privilege denial.
- **Approval requirement:** Credential boundaries are owner-approved. The SQL plan, real accounts, passwords and credential operations require separate explicit operational approval.
- **Dependencies:** Central registry, encrypted credentials, migration orchestration and backup.

## TDR-015 - Per-Tenant Runtime Credentials

- **Decision ID:** TDR-015
- **Topic:** Database credential model for normal tenant operations.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE; CREDENTIAL OPERATIONS GATED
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
- **Owner-approved architecture baseline:** Use one dedicated encrypted runtime credential per Tenant DB by default. A shared pool is not an approved alternative now; it may be reconsidered only through a future owner-approved decision after equivalent database-level isolation is demonstrated.
- **Reason:** Database-level isolation is stronger and easier to audit than application-only routing.
- **Implementation impact:** Central credential registry, decryption, dynamic connections and job cleanup.
- **Required tests:** Tenant switch, worker reuse, wrong tenant, suspended tenant, rotation and connection exhaustion.
- **Approval requirement:** The credential model is owner-approved. Account creation, secret storage integration, rotation and connection limits require implementation and operational approval.
- **Dependencies:** Credential encryption, Tenant DB registry, connection lifecycle and queue architecture.

## TDR-016 - Developer Singleton Schema

- **Decision ID:** TDR-016
- **Topic:** Database-level exactly-one Developer account designation.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE; IMPLEMENTATION GATED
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
- **Owner-approved architecture baseline:** Use a dedicated `platform_developer_identity` singleton designation with a foreign key and database-enforced uniqueness. Zero rows may exist before secure bootstrap; the constraint prevents more than one; successful bootstrap must verify exactly one valid identity. Keep `super_admin` and `platform.developer_console.access` as separate authorization checks.
- **Reason:** The singleton constraint prevents duplicate designation independently of application checks while preserving the approved role/capability boundary.
- **Implementation impact:** Central schema, bootstrap lock, MFA, account lifecycle and restore reconciliation.
- **Required tests:** Duplicate designation, concurrent bootstrap, partial bootstrap, deactivation, replacement and restore.
- **Approval requirement:** The schema-level singleton pattern is owner-approved. Schema creation, one-time bootstrap and restore/recovery execution remain unauthorized until separately approved.
- **Dependencies:** Central authentication, MFA, capability model and backup recovery.

## TDR-017 - Runtime DELETE Privilege Minimization

- **Decision ID:** TDR-017
- **Topic:** Restricting physical deletion for runtime accounts.
- **Current status:** OWNER APPROVED - ARCHITECTURE BASELINE; TABLE-SPECIFIC OPERATIONS GATED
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
- **Owner-approved architecture baseline:** No blanket runtime DELETE. Any justified DELETE permission must be explicitly scoped to named tables and operations, documented, and separately approved. Sensitive deletion uses a restricted service with authorization, reason and audit; historical records default to lifecycle/correction controls that preserve original data.
- **Reason:** Historical, security and correction records require stronger integrity safeguards.
- **Implementation impact:** Table-specific grants, lifecycle states, cleanup jobs and deletion audit.
- **Required tests:** Audit/attendance/punch deletion denial, cascade protection, approved cleanup and restore.
- **Approval requirement:** The no-blanket-DELETE rule is owner-approved. Any table-specific grant, SQL change or destructive action requires a separate least-privilege plan and explicit operational approval.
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
