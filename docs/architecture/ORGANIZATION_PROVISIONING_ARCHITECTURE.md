# Organization Provisioning Architecture

The provisioning architecture, including separation of Database Provisioning,
Central Registry, Tenant Migration and Tenant Runtime responsibilities, is
owner-approved as of 2026-12-03. No provisioning, credential or database
operation is authorized by this documentation.

## Provisioning States

- Pending
- Provisioning
- Active
- Provisioning Failed
- Suspended
- Archived

## Option A Flow

```mermaid
sequenceDiagram
    participant SA as Super Admin
    participant     P as Provisioning Service
    participant C as Central DB
    participant D as Tenant Database

    SA->>P: Create organization
    P->>C: Validate details and uniqueness
    P->>P: Generate opaque tenant identifier
    P->>D: Create tenant database using Database Provisioning Credential
    P->>C: Store encrypted connection metadata
    P->>D: Execute approved tenant migrations
    P->>D: Initialize settings and roles
    P->>C: Verify tenant state
    P->>C: Mark Active
    P->>SA: Secure initial Owner invitation
```

## Requirements

Provisioning must be:

- Idempotent
- Retryable
- Resumable
- Concurrency-protected
- Fully audited

Partial databases are preserved for safe retries. A database containing business data is never automatically dropped.

No initial Owner invitation is sent until the tenant is successfully marked Active.

## Concurrency

Provisioning state transitions use state claims and database transactions or locks. A provisioning operation cannot create multiple tenant databases for the same organization.

## Failure Handling

Provisioning history records:

- State transitions
- Migration status
- Failure code
- Sanitized error detail
- Retry count
- Operator or platform identity
- Start and completion timestamps

The platform distinguishes infrastructure failure, migration failure, validation failure and integrity failure.

## Activation Verification

Before `Active`:

- Database connectivity succeeds.
- Database identity matches the registry.
- Required schema and migration state is valid.
- Default settings and tenant authorization baseline exist.
- Integrity checks pass.

Suspended organizations stop tenant access. Archived organizations have a separate lifecycle policy and no ordinary operational access.

## Initial Session State

Provisioning the tenant database does not activate or create a required active
session. The tenant `organizations.first_session_activated_at` field starts at
NULL. It is not set by provisioning or Owner invitation.

## Provisioning Credential Boundary

Provisioning is performed by separate responsibilities:

- The Provisioning Service authorizes, orders and audits the workflow.
- The Database Provisioning component uses a short-lived database credential
 to create only the intended opaque Tenant DB.
- The Central Registry component uses a Central DB application credential to
 register tenant metadata and provisioning status.
- The Tenant Migration component uses a migration credential to migrate only
 the newly or intended Tenant DB.
- After provisioning, normal tenant operations use one dedicated encrypted
  Tenant Runtime credential restricted to that Tenant DB.
- The initialization component uses scoped tenant migration/setup access rather
 than runtime or database-creation credentials.

The application must not place database-creation privileges and Central
Registry application DML in one ordinary provisioning credential.

The workflow remains idempotent:

- Central registration and opaque database-name claims are concurrency-protected.
- A repeated request resumes the existing provisioning state.
- Database creation is retried without silent duplicate creation.
- Migration and initialization are retried from resumable state.
- Partial databases are preserved for reconciliation or safe recovery.
- The organization becomes Active only after connectivity, schema and integrity
 verification succeeds.
