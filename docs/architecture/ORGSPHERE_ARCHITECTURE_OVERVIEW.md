# OrgSphere Architecture Overview

The architecture baseline described here was owner-approved on 2026-12-03.
Implementation, database, credential and infrastructure actions remain
separately gated.

## Architectural Style

OrgSphere uses a modular monolith for the initial release. It has a central Laravel application with explicit platform and tenant module boundaries. It does not introduce microservices.

```mermaid
flowchart LR
    Browser[Web Browser / API Client] --> Resolver[Tenant and Identity Resolver]
    Resolver --> Central[Central Platform Services]
    Resolver --> Tenant[Tenant Module Services]
    Central --> CentralDB[(Central Platform Database)]
    Tenant --> TenantDB[(One Tenant Database)]
    Central --> Provisioner[Provisioning Service]
    Provisioner --> TenantDB
    Tenant --> Storage[(Tenant Storage)]
    Tenant --> Queue[Tenant-Aware Queue]
```

## Major Boundaries

| Boundary | Responsibility |
|---|---|
| Central identity | Central login, owner-approved Developer passkeys, platform role and capabilities |
| Tenant identity | Tenant login, tenant role and permissions |
| Organization provisioning | Tenant database lifecycle and migrations |
| Tenant runtime | Operational tenant data and business rules |
| Developer Console | Optional Super Admin monitoring and controlled tenant navigation |
| Shared infrastructure | HTTP, queue, mail, storage, cache and observability |

## Request Flow

1. Resolve the central or tenant context without trusting client organization identifiers.
2. Authenticate through the appropriate guard.
3. Validate organization and tenant status.
4. Resolve the tenant connection into a server-owned context.
5. Execute tenant authorization and resource ownership checks.
6. Run the module operation.
7. Audit security-sensitive and cross-tenant actions.

Central and tenant authentication, database connections, authorization caches and sessions are separate security boundaries.

## Performance and Observability

- Pool or manage database connections only after tenant validation.
- Index organization/status, domain, branch, employee, session, date and audit query fields according to measured access patterns.
- Cache only tenant-safe public data with tenant-specific namespaces and explicit invalidation.
- Separate central and tenant metrics and queues.
- Use correlation IDs across HTTP, queue, audit and reporting operations.
- Central monitoring uses aggregate tenant health; sensitive detail requires authorization and audit.
- Cross-tenant reports use a reporting/fan-out layer rather than joins across tenant databases.

## Module Rules

- Modules own their domain services and data migrations.
- Modules expose behavior through explicit contracts rather than direct database access to unrelated modules.
- Platform services do not store ordinary tenant transactions.
- Tenant modules never query another tenant database.
- New modules require tenant migration support and permission namespaces.
