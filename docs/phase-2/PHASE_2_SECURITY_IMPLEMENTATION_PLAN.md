# OrgSphere Phase 2 Security Implementation Plan

## Authority and scope

This document plans security work and grants no implementation authority. The
owner-approved source is the [Technical Decision Register](../architecture/TECHNICAL_DECISION_REGISTER.md),
[Platform Identity and Authentication](../architecture/PLATFORM_IDENTITY_AND_AUTHENTICATION.md),
[Authorization and RBAC](../architecture/AUTHORIZATION_AND_RBAC_ARCHITECTURE.md),
[Developer Console Architecture](../architecture/DEVELOPER_CONSOLE_ARCHITECTURE.md),
and [Security and Threat Model](../architecture/SECURITY_AND_THREAT_MODEL.md).

The approved design is not implemented. Package selection, credential
generation, database access, secret-management deployment, security testing
against production, and all code remain separately gated.

## Security invariants

1. Central platform identity and tenant identity are distinct; a Central
   session does not authenticate a tenant user and a tenant session does not
   authenticate a platform identity.
2. One organization maps to one Tenant DB; all of its branches share it.
   Client-supplied tenant identifiers never establish authority.
3. The only permanent authorization roles are `super_admin`, `admin`, and
   `employee`. Developer is a central identity with `super_admin` and a
   separately checked `platform.developer_console.access` capability.
4. Developer Console capability alone never grants Super Admin authority.
   Developer tenant business-data access requires Super Admin authorization
   and server-validated tenant context.
5. Tenant custom roles cannot grant central capabilities. Tenant permissions,
   guards, registrars, caches, sessions, tokens, and database connections are
   tenant-scoped.
6. Developer WebAuthn passkeys require authenticator user verification.
   Password-only or SMS-only authentication is not an equivalent fallback.
7. No raw secrets or database credentials enter logs, responses, queue payloads,
   or exception text. Runtime accounts receive no blanket physical `DELETE`.

## Identity and authentication sequence

### Central authentication (canonical Phase 3)

- Use the approved central guard/provider boundary against Central identities
  only; current Laravel `web` guard is not this implementation.
- Bootstrap no more than one Developer identity, with database singleton
  constraint and concurrency-safe bootstrap. Verify exactly one valid
  designation after bootstrap.
- Enforce passkey challenge expiry, origin and Relying Party ID, nonce,
  signature, user verification and replay resistance.
- Support a primary and separate backup passkey; store recovery codes only as
  hashes and enforce single use.
- Audit enrollment, replacement, removal, recovery, step-up, revocation, and
  account lifecycle. Require fresh authentication/user verification for
  sensitive Developer actions.
- Define central session lifecycle, session invalidation, login throttling,
  reset/recovery protections and audit retention before activation.

### Tenant authentication (canonical Phase 5)

- Resolve tenant from trusted server-side evidence and verify active Central
  registry status before tenant provider/guard queries the Tenant DB.
- Tenant Admin/Employee identities authenticate only in their Tenant DB.
- Use separate host-only Central/Tenant session cookies and logical session
  stores/contexts; no cross-domain cookie or identity fallback.
- Tenant logout/recovery invalidates only the relevant tenant session/token.
  Suspension blocks tenant access and invalidates or rejects existing access
  according to the approved lifecycle.
- API tokens remain disabled until an authorized package and explicit expiry,
  revocation, rotation, and audit policy are configured.

## Authorization and RBAC plan

| Domain | Required decision sequence |
|---|---|
| Central | Central identity and session -> `super_admin` where required -> separate platform capability -> validated organization context -> resource/action policy |
| Developer Console | Central authentication with required WebAuthn -> `super_admin` AND `platform.developer_console.access` -> server-validated tenant selection for tenant detail -> audit |
| Tenant | Server-resolved active tenant -> tenant identity -> permanent `admin`/`employee` role -> tenant custom role/permission -> deny-only restrictions -> branch/resource ownership -> business rule |

Use Spatie Laravel Permission only within the validated tenant boundary, subject
to package compatibility and security tests. Central capabilities remain in a
separate Central authorization layer. Do not switch a global permission
registrar between Central and Tenant databases at request time. Namespace
permission cache by domain and opaque tenant identity/version. Invalidate on
role, permission, suspension and lifecycle changes. Enforce branch and
resource-scope policies in services/policies, not only UI or middleware.

## Tenant isolation and credential controls

- Resolve/validate tenant status and database identity before any tenant query.
- Use one encrypted runtime credential per Tenant DB by default. A credential
  cannot access Central or another tenant and cannot create/drop databases,
  alter grants, or perform DDL.
- Keep Database Provisioning, Central Registry, Tenant Migration, Tenant
  Runtime, and Backup/Restore responsibilities/credentials separate.
- Central Registry has no database-server provisioning privileges.
- Do not log plaintext credentials, password/passkey secrets, recovery codes,
  key material, or sensitive database connection details.
- Clear connection/context after every request, exception, logout, tenant
  switch, queue success, and queue failure.
- Storage uses opaque tenant namespaces and private authorization; a public URL
  is never an access-control decision.
- Queue payloads never contain DB credentials. Every retry revalidates the
  tenant and status; jobs stop for suspended/archived organizations.

## Secret management and operations

The approved direction is envelope encryption with master keys outside the
application database; production should use a protected secret manager/KMS
where available and separately approved. Provider, key custody, key recovery,
rotation interval, secret retrieval, and deployment access are not selected.
Keep these gates explicit before implementation. Do not generate or deploy a
credential as part of planning.

## Security test gates

Before feature acceptance, require focused tests for:

- Central/Tenant login, logout, reset, session and token separation.
- Untrusted tenant ID, spoofed domain, suspended tenant, wrong database
  identity, connection cleanup, and worker reuse.
- Every permanent role/capability combination, Developer Console-only denial,
  Super Admin without Console access, and cross-tenant denial.
- Permission registrar/cache contamination, revocation, deny precedence,
  branch/resource ownership and direct endpoint access.
- Developer bootstrap races, duplicate singleton, WebAuthn origin/RP ID,
  challenge replay/expiry, missing user verification, backup credential,
  hashed single-use recovery, replacement, revocation, and step-up.
- Provisioning/registry credential separation, prohibited DDL/DML, no blanket
  runtime `DELETE`, secret/log/queue redaction, and backup restore scope.

The full matrix is in the [Testing and Quality Plan](./PHASE_2_TESTING_AND_QUALITY_PLAN.md).
Any failed boundary test blocks acceptance; do not waive a security failure
without an explicit owner-reviewed risk decision and compensating controls.

## Security discrepancy requiring documentation clarification

The [Developer Passkey Owner Approval Report](../project/DEVELOPER_PASSKEY_OWNER_APPROVAL_REPORT.md)
calls Developer, Organization Admin, and Employee the “permanent roles,” while
the current authorization architecture specifies `super_admin`, `admin`, and
`employee`, with Developer as an identity/capability. This can lead to
inconsistent role schema and authorization tests. The
[Readiness Assessment](./PHASE_2_READINESS_ASSESSMENT.md) records the exact
conflict and recommends a separately reviewed wording correction. This plan
does not edit the approved report or alter the role decision.

## Owner gates

Require explicit owner authorization for each applicable stage: central auth;
tenant auth and role storage; package/version selection; bootstrap and recovery
operators; token policy; secret manager/KMS and key custody; SQL grants;
domain/provider configuration; audit/retention; and production security
testing. See the [Owner Approval Checklist](./PHASE_2_OWNER_APPROVAL_CHECKLIST.md).
