# Developer Passkey Owner Approval Report

## Owner-Approved Decision

Decision status: **OWNER APPROVED**

Developer authentication must use WebAuthn Passkeys:

1. WebAuthn user verification is mandatory.
2. A primary passkey must be registered for the Developer.
3. A separate backup passkey must be supported for account continuity.
4. Recovery codes must be securely generated, stored in hashed form and usable only once.
5. Passkey recovery, registration, removal and replacement events must be audited.
6. Sensitive Developer operations must require fresh authentication or re-verification.
7. Passkey recovery must follow a secure, controlled and auditable process.

The policy applies specifically to the platform-level Developer identity. It does
not automatically extend Organization Admin or Employee authentication.

Technical implementation details, including credential attestation, browser
support, recovery authorization and re-verification thresholds, remain
implementation considerations and do not weaken the approved policy.

## Technical Decision Register

- **Decision ID:** TDR-018
- **Title:** Developer WebAuthn Passkey Policy
- **Status:** OWNER APPROVED

TDR-003 was also updated to remove the unresolved central MFA method from the
Developer policy and record WebAuthn passkeys as the owner-approved approach.

## Documents Updated

- `docs/architecture/PLATFORM_IDENTITY_AND_AUTHENTICATION.md`
- `docs/architecture/DEVELOPER_CONSOLE_ARCHITECTURE.md`
- `docs/architecture/SECURITY_AND_THREAT_MODEL.md`
- `docs/architecture/TECHNICAL_DECISION_REGISTER.md`
- `docs/architecture/TECHNICAL_DECISIONS_AND_OPEN_ISSUES.md`
- `docs/architecture/CENTRAL_DATABASE_SCHEMA_DESIGN.md`
- `docs/architecture/IMPLEMENTATION_PHASE_ROADMAP.md`
- `docs/architecture/ORGSPHERE_ARCHITECTURE_OVERVIEW.md`
- `docs/architecture/BACKUP_AND_DISASTER_RECOVERY_ARCHITECTURE.md`
- `docs/architecture/ARCHITECTURE_DOCUMENTATION_INDEX.md`

## Cross-Document Consistency Review

The relevant documents consistently state:

- Developer authentication uses mandatory WebAuthn user verification.
- The primary and separate backup passkeys are supported.
- Recovery codes are stored as hashes and enforced as single-use.
- Recovery and passkey lifecycle events are audited.
- Sensitive Developer operations require re-verification.
- WebAuthn Relying Party ID and allowed-origin validation is required.
- Password-only and SMS-only fallback are not equivalent alternatives.
- The policy applies only to the platform-level Developer identity.
- The permanent authorization roles are `super_admin`, `admin`, and
  `employee`. Developer, Organization Admin, and Employee are product-facing
  identity groups, not three permanent authorization roles. Developer is one
  personal central identity with `super_admin` and the separate
  `platform.developer_console.access` capability; it is not duplicated across
  organizations or branches. Organization Admin and Employee identities are
  tenant-scoped, with permanent roles `admin` and `employee`, respectively.
  Developer Console capability alone does not grant Super Admin authority, and
  a Super Admin without that capability retains normal Super Admin authority.

## Remaining Implementation Considerations

- Exact WebAuthn library/package choice.
- Credential attestation policy.
- Implementation of challenge nonce, replay and expiry controls.
- Recovery authorization workflow and independent approval.
- Backup-passkey enrollment and removal rules.
- Exact re-verification threshold for sensitive operations.
- Browser and device coverage, without assuming biometric availability.

These items require implementation-level design and security review.
They do not change the owner-approved passkey policy.

## Authorization Boundary

Architecture approval is explicitly distinguished from implementation
authorization. No passkey authentication code, routes, middleware, credential
storage, database migration, account, passkey or recovery code was created.

No code, database, package or configuration changes were made for passkey
implementation. No MySQL operation or credential change was performed.
