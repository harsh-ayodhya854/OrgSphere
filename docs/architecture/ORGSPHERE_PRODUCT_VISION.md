# OrgSphere Product Vision

## Purpose

OrgSphere is a modular, multi-tenant organization management platform for organizations that need branches, employees, attendance operations and future business modules in one system.

Attendance Management is the first business module, not the complete product.

## Core Users

- Platform Super Admin
- Organization Admin/Owner
- Employee
- Authorized developer using the optional Developer Console capability

Exactly three permanent system roles are used:

1. `super_admin`
2. `admin`
3. `employee`

HR Manager, Branch Manager, Attendance Manager and similar responsibilities are tenant custom roles or permissions, not permanent system roles.

## Product Boundaries

| Scope | Responsibilities |
|---|---|
| Central platform | Identities, organizations, tenant registry, provisioning, platform audit, monitoring and platform capabilities |
| Tenant | Users, employees, branches, departments, sessions, attendance, leave, tenant policies and tenant authorization |

An organization has exactly one tenant database. Every branch in that organization shares the tenant database.

## Future Module Vision

The initial release establishes the platform foundation for:

- Human resources and employee management
- Attendance and shift management
- Leave management
- Payroll and finance
- Performance management
- Task and project management
- Asset management
- Reports and analytics
- Other organization-specific modules

## Planning Status

This document is Phase 1 architecture planning. It does not define or authorize implementation. No module, tenant database, central database, account or migration is created here.
