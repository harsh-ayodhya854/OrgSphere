# Modular Application Architecture

## Owner-Approved Modular Monolith Baseline

The initial architecture is a Modular Monolith, not microservices. This
direction is owner-approved; the illustrative directory layout below is a
recommendation, not an existing implementation or mandated exact structure.

Future implementation may use a modular Laravel layout beneath `app/Modules`,
with central platform modules beneath `app/Platform`.

```text
app/
  Platform/
    Identity/
    Organizations/
    Provisioning/
    DeveloperConsole/
  Modules/
    Employees/
    Attendance/
    Leaves/
    Reporting/
  Support/
    TenantContext/
    Authorization/
    Auditing/
    Storage/
database/
  central/
  tenant/
routes/
  central/
  tenant/
```

This structure is illustrative, not an existing implementation.

## Layer Responsibilities

| Layer | Responsibility |
|---|---|
| Routes | Bind HTTP/API endpoints and guards |
| Form requests | Input shape and tenant-aware validation |
| Controllers | Transport only; delegate business behavior |
| Actions/services | Domain behavior and transactions |
| Policies/services | Authorization and deny-wins rules |
| Models/entities | Persistence and focused domain behavior |
| Events | Decoupled domain notifications |
| Jobs | Resumable tenant-aware background work |
| Repositories | Only where they isolate a real infrastructure concern |

Repository interfaces are not introduced merely to wrap Eloquent.

## Module Contract

Each future module defines:

- Module boundary and responsibilities
- Database ownership
- Permission namespace
- Navigation integration
- API routes
- Internal and external dependencies
- Events
- Notifications
- Tenant migration strategy
- Activation policy

## Module Availability

Modules are tenant-activated by tenant configuration and capability checks. Platform-wide capabilities remain separate from organization-specific module activation.

## Future Module Examples

| Module | Boundary | Database ownership | Permission namespace |
|---|---|---|---|
| Attendance | Session and punch operations | Tenant | `attendance.*` |
| Leave | Leave types and requests | Tenant | `leave.*` |
| HR/Employees | Employee master records | Tenant | `employee.*` |
| Payroll | Compensation and payroll runs | Tenant | `payroll.*` |
| Reporting | Read-oriented aggregate contracts | Tenant + reporting fan-out | `report.*` |

Additional modules must define navigation, events, notifications, API boundaries and migration/rollback behavior before implementation.

## Dependency Rules

- Tenant modules depend on support infrastructure only through explicit contracts.
- Unrelated tenant modules do not read each other's tables directly unless a module contract is approved.
- Central modules must not store employee or attendance transactions.
- Reporting uses read-oriented module contracts or a reporting fan-out layer.
