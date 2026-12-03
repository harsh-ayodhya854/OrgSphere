# OrgSphere Project Overview

## Product identity

- Official name: OrgSphere
- Project slug: `orgsphere`
- Category: Organization Management Platform
- Application path: `C:\laravel\orgsphere`

OrgSphere is intended to become a modular, multi-tenant organization management
platform. Attendance Management is the first planned business module, with the
architecture intended to support additional modules over time.

## Phase 0 scope

This phase establishes a clean Laravel 13 foundation and documents the verified
development environment. No business modules, tenant provisioning, central
authentication, authorization system, or organization data model have been
implemented.

The application currently uses the standard Laravel skeleton, including its
default routes, views, tests, and frontend toolchain. The local environment
is configured for MySQL with the `orgsphere` database name; no database,
database user, or migrations have been created.

## Current architecture status

Phase 1 architecture planning and Phases 1.1, 1.2, 1.3, and 1.3.1
documentation execution are complete. The owner-approved architecture baseline
was recorded on 2026-12-03 in the
[`TECHNICAL_DECISION_REGISTER.md`](../architecture/TECHNICAL_DECISION_REGISTER.md).
The completion reports retain their historical status.

The Central Platform DB plus one Tenant DB per organization baseline, including
database topology, authorization, authentication, provisioning and session
marker ownership, is owner-approved architecture. These remain documentation
decisions, not implemented features.

Git is the official and mandatory version-control mechanism for authorized
project changes; follow
[`../development/GIT_WORKFLOW.md`](../development/GIT_WORKFLOW.md). The former
separate local OrgSphere source-code backup workflow has been discontinued;
its historical record is in
[`ORGSPHERE_LOCAL_BACKUP_REPORT.md`](./ORGSPHERE_LOCAL_BACKUP_REPORT.md).
Database and production recovery requirements remain in effect. The Developer
WebAuthn Passkey policy and Central/Tenant authentication, guard and session
separation are owner-approved architecture. Phase 2 implementation is not
authorized.
