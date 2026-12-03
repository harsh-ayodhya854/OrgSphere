# OrgSphere

**Organization Management Platform**

### One platform. Multiple organizations. Multiple business modules.

OrgSphere is designed to help manage multiple organizations through a
centralized platform architecture and organization-specific tenant
environments. Its modular direction is intended to support business modules
that organizations can use as the platform evolves.

## Project Overview

Attendance Management is the initial implementation focus, not a feature set
that is already available. Future roadmap possibilities include:

- Leave Management
- Payroll
- Expenses and Finance
- Recruitment
- Performance Management
- Projects and Tasks
- Asset Management
- Reports and Analytics

These are planned possibilities. They are not represented as implemented
modules.

## Core Architecture Overview

The approved architectural direction is:

1. A Central Platform Database holds platform-level responsibilities.
2. Each organization has a separate tenant database.
3. All branches belonging to one organization share that organization's tenant
   database.
4. Automatic provisioning of an organization's tenant database is the
   approved direction.
5. Central platform responsibilities and tenant organization responsibilities
   remain logically separated.

Central responsibilities include platform identity, organization registry,
tenant database registry, provisioning status, and platform-level audit and
monitoring. Tenant responsibilities include organization users, branches,
employees, and business-module data. The database and provisioning architecture
is documented direction, not implemented application functionality.

## Roles and Access

- The product-facing access groups are Developer, Organization Admin, and
  Employee. In the authorization model, the permanent roles are `super_admin`,
  `admin`, and `employee`; Developer is a designated central identity, not an
  additional permanent role.
- **Developer:** A designated central platform identity with the permanent
  `super_admin` role. Developer Console access is a separate
  capability/interface, not a role. Central Super Admin authority remains
  distinct from tenant business-data access, which additionally requires
  server-validated tenant context and applicable authorization.
- **Organization Admin:** An organization-scoped identity with the permanent
  `admin` role. An Owner is an ownership designation, not another permanent
  role.
- **Employee:** An organization-scoped identity with the permanent `employee`
  role. Access is controlled by assigned permissions, organization scope, and
  applicable branch/resource rules.

Tenant custom roles and permissions do not grant platform privileges. See the
[Authorization and RBAC architecture](docs/architecture/AUTHORIZATION_AND_RBAC_ARCHITECTURE.md)
for the approved access principles.

## Current Development Status

- The repository contains a fresh Laravel project foundation.
- Phase 1 architecture planning and related documentation phases are complete.
  The owner-approved architecture baseline was recorded on 2026-12-03; see the
  [technical decision register](docs/architecture/TECHNICAL_DECISION_REGISTER.md).
- Central vs Tenant authentication, guard, provider, route, middleware, session,
  and token boundaries are owner-approved architecture. They are not yet
  implemented and remain subject to separate phase authorization.
- Git workflow adoption is complete. Git is the official and mandatory
  version-control workflow for authorized project changes.
- The application remains a foundation; Attendance Management, central and
  tenant databases, tenant provisioning, and OrgSphere authentication are not
  implemented.
- Attendance implementation and Phase 2 are not authorized merely because
  documentation is complete. Future phases require explicit owner approval.

See the [project roadmap](docs/project/PHASE_ROADMAP.md) and
[Git workflow migration report](docs/project/GIT_WORKFLOW_MIGRATION_REPORT.md).

## Technology Stack

Versions below are read from the project manifests and lockfiles:

| Technology | Verified project version / status |
| --- | --- |
| PHP | `^8.3` requirement in `composer.json` |
| Laravel Framework | `v13.44.1` locked in `composer.lock` (`^13.0` requirement) |
| Laravel Tinker | `v3.2.0` locked in `composer.lock` |
| PHPUnit | `12.5.45` locked development dependency |
| Vite | `7.3.8` locked in `package-lock.json` |
| Tailwind CSS | `4.3.5` locked in `package-lock.json` |
| Axios | `1.21.1` locked in `package-lock.json` |
| Laravel Vite plugin | `2.1.0` locked in `package-lock.json` |
| Database | MySQL is configured; no OrgSphere database or user is provisioned |

The project files do not pin Node.js or npm versions. The
[environment setup record](docs/project/ENVIRONMENT_SETUP.md) contains a dated
local tool-version snapshot. Laravel's official
[documentation](https://laravel.com/docs) is a framework reference, not a
statement that OrgSphere features are implemented.

The lockfiles describe dependency versions, not completed product
functionality. Central/tenant persistence, automatic provisioning,
authentication, and business modules remain future implementation work.

## Project Documentation

- [Git workflow](docs/development/GIT_WORKFLOW.md) — required source-control
  workflow for authorized changes.
- [Development rules](docs/project/DEVELOPMENT_RULES.md) — scope and approval
  boundaries.
- [Project overview](docs/project/PROJECT_OVERVIEW.md) — current project
  context.
- [Phase roadmap](docs/project/PHASE_ROADMAP.md) — phase and approval status.
- [Implementation phase roadmap](docs/project/IMPLEMENTATION_PHASE_ROADMAP.md)
  — project-level implementation gates.
- [Product vision](docs/architecture/ORGSPHERE_PRODUCT_VISION.md) — product
  scope and future module direction.
- [Architecture overview](docs/architecture/ORGSPHERE_ARCHITECTURE_OVERVIEW.md)
  — architecture planning boundaries.
- [Multi-tenant database architecture](docs/architecture/MULTI_TENANT_DATABASE_ARCHITECTURE.md)
  — central and tenant database responsibilities.
- [Organization provisioning architecture](docs/architecture/ORGANIZATION_PROVISIONING_ARCHITECTURE.md)
  — planned provisioning direction.
- [Authorization and RBAC architecture](docs/architecture/AUTHORIZATION_AND_RBAC_ARCHITECTURE.md)
  — approved role and access principles.
- [Technical Decision Register](docs/architecture/TECHNICAL_DECISION_REGISTER.md)
  — owner-approved architecture baseline and implementation/operational gates.
- [Architecture decision finalization report](docs/project/ARCHITECTURE_DECISIONS_FINALIZATION_REPORT.md)
  — approval reconciliation, validation and remaining gates.
- [Architecture implementation roadmap](docs/architecture/IMPLEMENTATION_PHASE_ROADMAP.md)
  — future phases; not an implementation authorization.

## Local Development Setup

Use a PHP version satisfying the project's `^8.3` requirement and Composer.
Node.js and npm are needed for the frontend toolchain; the repository does not
pin their versions.

From the project directory, prepare a local environment without overwriting an
existing `.env` file:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
php artisan key:generate
npm ci
npm run build
php artisan serve
```

For frontend hot reload, skip the one-time build command and run `npm run dev`
in a separate terminal while `php artisan serve` is running.

The sample environment points to a local MySQL database named `orgsphere`, but
no OrgSphere database, MySQL user, or tenant database is currently provisioned.
Configure `.env` only for an explicitly available and approved local database.
Do not create MySQL users or grants as part of this setup. Do not run
`php artisan migrate` or tenant provisioning: a database setup and migration
plan requires future approval. The existing foundation can serve its default
routes without an OrgSphere database.

## Git Workflow

Git is the official and mandatory version-control system for every authorized
project change:

1. Check Git status before starting a task.
2. Protect existing user changes and unrelated work.
3. Run relevant verification and review the complete diff.
4. Stage only files authorized for the current task.
5. Create a meaningful commit.
6. Push to the configured remote and current branch when safe.
7. Verify that the push succeeded.
8. Never force-push or commit `.env` files, credentials, or other secrets.

Follow the complete [Git workflow](docs/development/GIT_WORKFLOW.md). Git
version control is separate from database backups and operational disaster
recovery; those requirements remain in effect.

## Security and Reporting

Direct internal security concerns to the project owner through the approved
project communication process. This repository does not designate a public
security contact email or vulnerability-reporting URL.

## License

No `LICENSE` file is present, so this README does not claim an OrgSphere
open-source license. Although `composer.json` currently contains an `MIT`
package metadata value, the project license is not yet confirmed by a
repository license text or owner decision. Confirm licensing before
redistribution.
