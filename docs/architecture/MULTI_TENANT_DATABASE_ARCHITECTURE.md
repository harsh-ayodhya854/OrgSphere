# Multi-Tenant Database Architecture

This Central/Tenant database and context architecture is owner-approved as of
2026-12-03. No schema, connection, credential or provisioning implementation is
authorized by this approval.

## Finalized Database Model

OrgSphere uses:

- One Central Platform Database
- One separate tenant database per organization
- No database per branch

Tenant database names are opaque, for example `tenant_7f31a9c2`. Names must not be derived from organization names or codes.

## Central Responsibilities

- Platform identities
- Platform Super Admin
- Organization registry and lifecycle
- Tenant database registry
- Encrypted tenant connection metadata
- Organization domains
- Provisioning history
- Migration status
- Platform audit logs
- Platform monitoring metadata
- Platform capabilities

## Tenant Responsibilities

- Tenant users and employee identities
- Branches and departments
- Designations
- Employee records
- Session assignments
- Attendance sessions and records
- Punch records
- Leave types and requests
- Holidays
- Tenant settings
- Tenant custom roles and permissions
- Tenant audit logs

## Connection Resolution

```mermaid
sequenceDiagram
    participant R as Request
    participant A as Tenant Resolver
    participant C as Central DB
    participant T as Tenant DB

    R->>A: Domain, code, invitation or explicit selection
    A->>C: Validate server-owned tenant context
    C-->>A: Tenant status and encrypted connection metadata
    A->>A: Decrypt runtime credential and validate database identity
    A->>T: Set scoped tenant connection
    R->>T: Execute tenant operation
```

Resolution uses verified subdomains, verified custom domains, organization code or secure invitations. Email alone is not a tenant identifier.

The server must validate every selected tenant against central policy and the authenticated identity. Client-supplied organization IDs are never authoritative.

## Connection Lifecycle

- Create or configure a connection only after authorization and tenant validation.
- Maintain a stable logical connection name per tenant or isolate it through an explicit connection manager.
- Validate database name, host, status and credential scope before use.
- Reset tenant context before the request/worker finishes.
- Remove connections that are no longer needed.
- Never reuse a tenant connection after an organization switch or logout.

The exact connection manager remains an implementation choice subject to
security review.

## Migration Architecture

- Central migrations use the Central Migration credential.
- Tenant migrations use tenant migration credentials.
- Tenant migration history remains inside the tenant database.
- Central migration status records current state and last result.
- Activation occurs only after schema, migration and connectivity validation.
- Retries resume from a resumable provisioning state.
- Rollbacks must not destroy a tenant database or business data.

## First Session Marker Ownership

The owner-approved ownership decision is that the tenant database owns
`organizations.first_session_activated_at`. It is stored in the tenant
`organizations` table and updated atomically with session activation.

The Central Platform DB does not maintain a separate authoritative copy. Its
organization registry records lifecycle and provisioning status only.

No mirror is recommended because central/tenant synchronization would require
cross-database coordination for a tenant-local business invariant. That would
introduce restore ambiguity and no cross-database atomic transaction.

The tenant session activation service is responsible for setting the marker.
Activation locks the tenant organization record, rechecks overlap and active
session state, creates or updates the session state, sets the marker from NULL
to the activation timestamp, and commits one Tenant DB transaction.

If tenant restore predates the first activation, the marker and activation
history restore together. If restore is performed only after a central restore,
the central lifecycle remains independent and must not be treated as evidence
that the tenant has activated a first session.

## Per-Tenant Runtime Credentials

The preferred runtime model is one encrypted credential per Tenant DB.
Database scope is restricted to that tenant. The credential may not create or
drop databases, modify grants, access Central DB or access provisioning
credentials.

For every HTTP request or queue job, the server first validates the selected
organization and tenant status, then retrieves tenant metadata and the intended
credential, purges stale Laravel tenant connection state, configures the
connection and verifies the opaque database identity. After the operation,
tenant connection and authentication context must be cleared.

Queue workers must repeat tenant resolution and status validation for every job.
They must not reuse a prior job's connection or credential. Idle connections
should be bounded and evicted. Credential rotation must handle active
connections and revoke obsolete credentials only after overlap/retry safety is
verified.

Shared runtime credentials are not the default and may only be reconsidered as
a future alternative if equivalent database-level isolation is demonstrated and
separately approved by the owner. Shared credentials do not turn application
checks into sufficient database isolation. Per-tenant credentials remain the
required recommended default.

Ordinary tenant reports run inside tenant databases. Platform aggregates use a reporting/fan-out service that validates authorization and queries only approved tenant databases. Cross-server SQL joins are prohibited.

## Backup and Recovery

Central and each tenant database have independent, encrypted backups. Tenant restore is executed by restoring the tenant database and then validating connection metadata and tenant status. Cross-tenant restore must not combine data sources.
