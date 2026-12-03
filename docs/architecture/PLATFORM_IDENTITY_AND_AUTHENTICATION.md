# Platform Identity and Authentication

## Authentication Domains

Central and tenant authentication are separate.

| Domain | Identities | Storage | Scope |
|---|---|---|---|
| Central | Platform Super Admin and Developer identity | Central DB | Platform |
| Tenant | Tenant users and employees | Tenant DB | One tenant |

## Central Super Admin

The central `super_admin` identity authenticates in the central domain. Normal Super Admin endpoints require central authentication and permanent `super_admin` authorization.

## Developer Account

Exactly one personal Developer account exists centrally. It has:

- Permanent `super_admin`
- `platform.developer_console.access`
- Mandatory WebAuthn passkey authentication with user verification
- One authenticated central session

The Developer is not a separate role or a tenant identity. It must not impersonate an Admin or Employee. Tenant switching requires server-validated tenant context and Super Admin authorization.

Developer tenant access and cross-tenant access are audited.

## Central Login Flow

```mermaid
sequenceDiagram
    participant U as Central User
    participant A as Central Auth
    participant M as WebAuthn Passkey
    participant P as Central Policy

    U->>A: Credentials
    A->>M: Passkey challenge for Developer authentication
    M-->>A: Verified WebAuthn assertion with mandatory user verification
    A->>P: Resolve super_admin and capabilities
    P-->>U: Central session
```

The Developer authentication policy is owner approved: WebAuthn passkeys are
mandatory and authenticator user verification is required. User verification
may use an authenticator-supported method such as a device PIN or biometric,
so biometric availability must not be assumed.

The Developer must register a primary passkey and may maintain a separate
backup passkey for account continuity. Passkey registration and assertion
must validate the expected Relying Party ID and allowed origin, and each
challenge must be validated for origin, relying-party, nonce, signature and
replay resistance. Password-only and SMS-only fallback are not equivalent
alternatives to this policy.

## Tenant Admin Login

Tenant Admin and Employee sessions are bound to one tenant. Resolution must verify domain or invitation, organization status and tenant context before authentication.

## Tenant Employee Login

Employee authentication resolves the tenant first and then the tenant identity. It uses tenant role and permission authorization plus employee ownership rules.

## Tenant Switching

Tenant switching is permitted only for authorized central Super Admin/Developer sessions. The selected tenant is validated against central registry and status. Tenant Admin and Employee sessions do not switch tenant context.

## API Tokens

Sanctum guard and token boundaries remain an unresolved implementation decision. Any tenant token must be permanently bound to its original tenant. A token must not silently switch organizations or create a new tenant connection.

## Suspension and Logout

Organization suspension blocks tenant login and invalidates or rejects existing tenant access, including API access where the policy requires it. Central login is revoked through central session invalidation. Tenant logout revokes only tenant sessions/tokens.

## Password Reset

Central and tenant password-reset workflows must remain separate. The implementation must verify tenant context, organization status and account ownership before issuing a reset.

## Developer Account Uniqueness

Exactly one personal Developer account is a finalized requirement.

The Central DB must enforce uniqueness through a dedicated Developer identity
designation or one-row bootstrap record, rather than only through application
queries. Application bootstrap must additionally enforce concurrency-safe
creation and prevent a duplicate active account.

The account lifecycle includes initial bootstrap, primary and backup passkey
registration, recovery-code issuance, passkey removal/replacement, credential
rotation, session revocation and controlled replacement. Recovery codes must
be securely generated, stored only in hashed form and usable exactly once.
Passkey recovery, registration, removal and replacement events must be audited.
A duplicate or restored account state is a security incident.

## Developer Singleton Schema Proposal

The preferred conceptual design is `platform_developer_identity`:

- one singleton row or fixed singleton key;
- foreign key to exactly one valid `platform_users` row;
- database uniqueness preventing a second designation;
- no separate Developer role;
- separate authorization checks for `super_admin` and
  `platform.developer_console.access`.

Uniqueness alone guarantees at most one Developer. Successful bootstrap
must additionally use a controlled transaction/lock and verify exactly one
designation before Developer Console access is enabled.

Replacement is controlled, not a routine creation flow. It requires authorized
recovery, strong identity verification, MFA recovery controls, audit evidence,
revocation of the old identity/sessions/tokens, designation of the replacement
platform identity and post-replacement verification.
