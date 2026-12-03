# Developer Console Architecture

This architecture is owner-approved as of 2026-12-03. It does not authorize
implementation, credential changes or database operations.

## Purpose

The Developer Console is an additional capability for the single central Developer identity. It is not a role or identity.

## Access Boundary

- Central authentication is mandatory.
- WebAuthn passkey authentication with mandatory user verification is mandatory
  for the platform-level Developer identity.
- `super_admin` is mandatory for tenant business access.
- `platform.developer_console.access` is mandatory for Developer Console endpoints.
- Selected tenant context must be validated server-side.
- Tenant switching must not alter the central session identity.

## Authorized Functions

- Total organizations and lifecycle statuses
- Branch and employee aggregate counts
- Tenant database health
- Provisioning status
- Tenant migration status
- Storage and backup monitoring
- Failed jobs
- Application/API error summaries
- Platform activity
- Version and deployment information
- Organization directory and detail views

## Visibility

Default monitoring uses aggregate metrics. Raw database credentials and secrets are never displayed.

Individual employee troubleshooting is allowed only for authorized Super Admin users and must create an audit record.

## Developer Console Flow

```mermaid
flowchart LR
    D[Developer] --> CA{Central passkey auth and mandatory user verification}
    CA -->|No| Deny
    CA -->|Yes| SC{Super Admin role and Developer Console capability}
    SC -->|No| Deny
    SC -->|Yes| RT{Selected tenant valid?}
    RT -->|No| PlatformView[Platform-only view]
    RT -->|Yes| Audit[Validate and audit tenant selection]
    Audit --> TenantView[Tenant monitoring or authorized troubleshooting]
```

Sensitive Developer operations require fresh authentication or re-verification.
The approved policy uses WebAuthn user verification for both authentication and
step-up verification where sensitive actions require it. Registration, removal,
replacement and recovery of passkeys must be auditable, and recovery must be
controlled and independently verifiable. Unauthorized passkey replacement or
account takeover must revoke existing sessions and invalidate or remove
unapproved credential state.

## Exactly-One Developer Account

The Developer account is a unique Central Platform identity, not a separate
role or tenant account.

Owner-approved database-level baseline:

- Store the permanent personal account in `platform_users`.
- Add a dedicated one-row or designated-identity table whose primary/unique key
  prevents a second Developer identity.
- Prohibit application creation of additional rows once the bootstrap account
  exists.
- Use a database-enforced unique constraint rather than relying only on
  application validation.
- Never implement uniqueness by only querying `super_admin` rows.

Required application controls when implementation is separately authorized:

- Bootstrap creation is concurrency-safe and only permitted in an approved
  bootstrap state.
- Duplicate creation is denied even under concurrent requests.
- Primary passkey registration is required before console access is enabled.
- A separate backup passkey should be supported for account continuity.
- Recovery codes must be generated securely, stored in hashed form and enforced
  as single-use.
- Passkey challenge validation must include Relying Party ID, allowed origin,
  authenticator data, signature, nonce and replay protection.
- User verification must be required; an authenticator-supported PIN or
  biometric may satisfy verification.
- Recovery and replacement are operator-controlled and audited.
- Deactivation requires an approved emergency-recovery procedure.
- Restoration must not create or infer a duplicate Developer account.

Authorization independence remains mandatory:

- Permanent `super_admin` and `platform.developer_console.access` are separate.
- The Developer account has both.
- Developer Console capability alone does not grant Super Admin access.
- Super Admin without Developer Console capability retains normal Super Admin access.

## Lifecycle

The future design must document initial bootstrap, MFA enrollment, credential
rotation, session revocation, account recovery, emergency recovery, replacement
and final audit evidence. Replacement must revoke or deactivate the prior
account and must not silently create a second active identity.

## Singleton Schema

The conceptual Central DB singleton is a `platform_developer_identity` table
with one fixed/singleton key and a foreign key to one `platform_users` row.
It prevents duplicate designation records but bootstrap must separately verify
that exactly one row exists.

Database restoration must reconcile stale or duplicate identity state before
Developer Console access is enabled. A partial bootstrap is not considered
successful recovery. Lost credentials require an approved emergency procedure;
routine Admin or Super Admin account creation must not create another Developer
identity.
