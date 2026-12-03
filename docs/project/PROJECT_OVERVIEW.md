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

Phase 1 architecture planning is complete with open decisions. Phase 1.1 is
the current reconciliation and technical decision planning phase.

The proposed Central Platform DB plus one Tenant DB per organization baseline
requires owner review. Database topology, authorization, authentication,
provisioning and session marker ownership are documentation topics, not
implemented features.

The local OrgSphere project copy and its verification are recorded in
[`ORGSPHERE_LOCAL_BACKUP_REPORT.md`](./ORGSPHERE_LOCAL_BACKUP_REPORT.md). A
separate local-device project copy is not a mandatory development phase gate.
Phase 2 is not authorized.
