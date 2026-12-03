# Central Database Schema Design

This is a conceptual schema within the owner-approved architecture baseline.
No database schema or migration has been created; names and field details
remain subject to implementation review.

## ER Overview

```mermaid
erDiagram
    PLATFORM_USERS ||--o{ PLATFORM_USER_CAPABILITIES : has
    PLATFORM_USERS ||--|| PLATFORM_DEVELOPER_IDENTITY : designates
    ORGANIZATIONS ||--o{ TENANT_DATABASES : has
    ORGANIZATIONS ||--o{ ORGANIZATION_DOMAINS : owns
    ORGANIZATIONS ||--o{ TENANT_PROVISIONING_LOGS : logs
    ORGANIZATIONS ||--o{ TENANT_MIGRATION_STATUS : tracks
    ORGANIZATIONS ||--o{ PLATFORM_AUDIT_LOGS : audits
```

The names below are provisional and must be evaluated during Phase 2.

## Table Inventory

| Table | Purpose | Key fields and constraints |
|---|---|---|
| `platform_users` | Central identities | UUID/BIGINT PK; unique email or stable subject; status; authentication/recovery state; timestamps |
| `platform_user_capabilities` | Developer and central capabilities | PK; platform user FK; capability key; unique(user, capability); grant lifecycle |
| `organizations` | Organization registry and lifecycle | PK; opaque external ID; lifecycle status; timestamps. The first-session marker is not an authority field in this database. Central monitoring obtains derived status without becoming the source of truth. |
| `tenant_databases` | Opaque tenant database registry | PK; organization FK; unique opaque name; host or cluster; status; encrypted connection metadata reference |
| `organization_domains` | Verified subdomains/custom domains | PK; organization FK; unique normalized domain; verification state; timestamps |
| `tenant_provisioning_logs` | Provisioning state history | PK; organization FK; state; request ID; result; retry count; timestamps |
| `tenant_migration_status` | Tenant migration state | PK; tenant DB FK; migration batch/version; status; error summary; timestamps |
| `platform_audit_logs` | Central and cross-tenant audit | PK; actor; action; organization/tenant nullable; target; reason; metadata; IP/device; timestamp |
| `platform_monitoring_snapshots` | Aggregate platform health | PK; metric period/type; aggregate values; tenant count; timestamp |
| `platform_error_logs` | Sanitized application/API errors | PK; severity; source; environment; fingerprint; count; first/last seen |
| `platform_bootstrap_state` | Bootstrap account and recovery state | PK; state key; secure status values; timestamps |
| `platform_webauthn_credentials` | Developer passkey credentials | PK; platform user FK; credential ID/public key metadata; sign counter; backup state; type; status; timestamps |
| `platform_recovery_codes` | Developer recovery codes | PK; platform user FK; one-way code hash; used_at; unique hash |
| `platform_developer_identity` | Single designated Developer account | Singleton key PK/unique row; valid `platform_users` FK; designation and lifecycle timestamps |

## Important Rules

- Tenant database credentials are never stored as plaintext.
- Organization names, codes and domains never determine database names.
- All tenant metadata references the organization and opaque database identity.
- Platform audit records must not contain credentials or secrets.
- Developer passkeys require mandatory user verification; the primary and separate
  backup passkeys are lifecycle-tracked credentials.
- Recovery codes are hashed and used once.
- Central tables do not hold employee, attendance or punch transactions.
- A singleton or fixed-key database constraint limits `platform_developer_identity`
  to at most one row. Before successful platform bootstrap, zero rows may exist;
  after successful bootstrap, exactly one valid row must exist.
