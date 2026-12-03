# Authorization and RBAC Architecture

## Decision Model

Authorization combines:

1. Identity
2. Permanent system role
3. Tenant custom role
4. Permissions
5. Organization scope
6. Branch scope
7. Individual deny restrictions
8. Resource ownership
9. Business rules

The model is deny-wins. Individual restrictions are deny-only and cannot grant platform or tenant privileges.

## Permanent System Roles

Only `super_admin`, `admin` and `employee` are permanent system roles.

The Organization Owner is an ownership designation associated with an authorized Admin. It is not a role.

## Central Authorization

Central authorization uses central identities, platform capabilities and central records only.

Normal Super Admin access requires:

- Central authentication
- `super_admin`
- Valid central or selected tenant context where relevant

Developer Console access additionally requires `platform.developer_console.access`. Developer access to tenant business data additionally requires Super Admin authorization and a validated tenant context.

## Tenant Authorization

Tenant authorization uses tenant identities and tenant custom roles/permissions. Tenant custom roles cannot acquire platform privileges.

The decision is tenant context plus role plus permission plus branch/resource scope.

```mermaid
flowchart TD
    A[Request] --> B{Identity and context valid?}
    B -->|No| X[Deny]
    B -->|Yes| C{Permanent role valid?}
    C -->|No| X
    C -->|Yes| D{Individual deny exists?}
    D -->|Yes| X
    D -->|No| E{Custom role and permission match?}
    E -->|No| X
    E -->|Yes| F{Organization and branch scope match?}
    F -->|No| X
    F -->|Yes| G{Ownership and business rules pass?}
    G -->|No| X
    G -->|Yes| Y[Allow]
```

## Owner-Approved Authorization Architecture

Spatie Laravel Permission is owner-approved for organization-level custom roles
and permissions, isolated within each tenant database. It is not currently
installed; this architecture approval does not authorize package installation
or application implementation.

Platform-level Super Admin capabilities use a separate central authorization
layer backed by central identities and records. Tenant roles and permissions
must never grant platform privileges.

The tenant permission registrar, guard, models and cache must stay within the
validated tenant boundary. A global registrar must not switch between Central
and Tenant database connections at request time.

Before an authorized implementation can be used, verify package compatibility
and test registrar state, cache namespaces, guard separation, morph relations,
queue worker reuse, revocation and cross-tenant denial. These are implementation
and security-validation gates, not pending architecture selection.

## Resource Enforcement

Policies and services must enforce branch scope, ownership and business rules even when a user has a broad permission. Route middleware alone is insufficient.

## Developer and Super Admin Independence

`super_admin` and `platform.developer_console.access` are evaluated separately:

- Developer: both `super_admin` and Developer Console capability.
- Normal Super Admin: `super_admin` but no Developer Console capability.
- Central user with only Developer Console capability: no Super Admin privilege.

Developer tenant access requires central authentication, the permanent
`super_admin` role and server-validated tenant context. The Developer is not
given tenant membership or tenant custom-role grants.
