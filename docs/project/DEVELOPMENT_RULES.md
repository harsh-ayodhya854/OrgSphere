# Development Rules

- Git is the official version-control and source-code change-management
  mechanism for OrgSphere, and every authorized project modification must be
  tracked through Git. Inspect status before each task and follow
  [`../development/GIT_WORKFLOW.md`](../development/GIT_WORKFLOW.md) for every
  approved change.
- Keep OrgSphere independent from the existing Attendance Management
  application. Do not copy its source or modify its files, database,
  configuration, dependencies, or Git metadata.
- Keep changes within the explicitly approved phase. Phase 0 is a completed
  foundation phase. Phase 1 planning and Phase 1.1 reconciliation are
  documentation phases; neither authorizes implementation.
- The architecture baseline is owner-approved as recorded in the
  [`Technical Decision Register`](../architecture/TECHNICAL_DECISION_REGISTER.md).
  Approval of architecture is not implementation authorization.
- Phase 2 is not approved or started. Do not implement application functionality,
  migrations, provisioning, authentication or tenant authorization.
- Do not connect this project to `attendance_app`, create databases or MySQL
  users, change MySQL privileges, or run production database migrations.
- Do not implement tenant provisioning, business modules, central
  authentication, RBAC, or permission systems without phase approval.
- Do not add authentication starter kits, tenancy packages, or other
  unapproved third-party packages.
- A separate local-device copy of the OrgSphere project is not a mandatory
  development phase gate. Git does not replace database, production disaster
  recovery, retention, or restore requirements.
- Record environment and verification evidence in the project documentation.
- Distinguish approved architecture from implementation, deployment and
  operational authorization. Do not claim that a documented capability is
  implemented or operational.
