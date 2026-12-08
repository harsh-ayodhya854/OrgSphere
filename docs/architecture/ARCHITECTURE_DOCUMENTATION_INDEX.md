# Architecture Documentation Index

## Current Documentation

| Document | Purpose | Status |
|---|---|---|
| `ORGSPHERE_PRODUCT_VISION.md` | Product scope and current platform vision | Current |
| `ORGSPHERE_ARCHITECTURE_OVERVIEW.md` | Application and database boundaries | Owner-approved architecture baseline; implementation not authorized |
| `MULTI_TENANT_DATABASE_ARCHITECTURE.md` | Central/Tenant DB ownership and context lifecycle | Owner-approved architecture; implementation not authorized |
| `PLATFORM_IDENTITY_AND_AUTHENTICATION.md` | Central and tenant authentication boundaries | Owner-approved architecture; implementation not authorized |
| `AUTHORIZATION_AND_RBAC_ARCHITECTURE.md` | Permanent roles and tenant authorization | Owner-approved architecture; package installation and implementation gated |
| `DEVELOPER_CONSOLE_ARCHITECTURE.md` | Developer Console and Super Admin access | Owner-approved architecture; implementation not authorized |
| `ORGANIZATION_PROVISIONING_ARCHITECTURE.md` | Organization lifecycle and provisioning flow | Owner-approved architecture; provisioning not authorized |
| `MODULAR_APPLICATION_ARCHITECTURE.md` | Modular monolith design | Owner-approved architecture; implementation not authorized |
| `CENTRAL_DATABASE_SCHEMA_DESIGN.md` | Conceptual central schema | Owner-approved architecture; schema names remain conceptual |
| `TENANT_DATABASE_SCHEMA_DESIGN.md` | Conceptual tenant schema | Owner-approved marker ownership; no implementation |
| `SESSION_MANAGEMENT_BUSINESS_RULES.md` | Session lifecycle and first activation marker | Owner-approved architecture; implementation not authorized |
| `SECURITY_AND_THREAT_MODEL.md` | Threats and mitigations | Owner-approved architecture; implementation and security validation remain gated |
| `STORAGE_QUEUE_AND_TENANT_CONTEXT.md` | Storage and queue isolation | Owner-approved architecture; implementation not authorized |
| `BACKUP_RESTORE_AND_RECOVERY_PLAN.md` | Earlier backup baseline | Historical planning; see detailed recovery architecture |
| `BACKUP_AND_DISASTER_RECOVERY_ARCHITECTURE.md` | Central, tenant, storage and disaster recovery architecture | Owner-approved architecture; RPO/RTO provisional pending infrastructure validation |
| `DATABASE_LEAST_PRIVILEGE_PROPOSAL.md` | Separate account responsibility and privilege proposal | Owner-approved architecture; SQL plan and operations separately gated |
| `TECHNICAL_DECISIONS_AND_OPEN_ISSUES.md` | Finalized decisions and remaining implementation/operational gates | Reconciled to owner-approved baseline |
| `TECHNICAL_DECISION_REGISTER.md` | Formal decision register | Owner-approved architecture baseline recorded 2026-12-03 |
| `../../project/ARCHITECTURE_DECISIONS_FINALIZATION_REPORT.md` | Approval reconciliation and validation report | Current finalization record |
| `IMPLEMENTATION_PHASE_ROADMAP.md` | Future implementation phases | Not implementation authorization |
| `../development/GIT_WORKFLOW.md` | Mandatory source-code version control and change-management workflow | Official project workflow |
| `PERFORMANCE_AND_OBSERVABILITY.md` | Scaling and observability baseline | Owner-approved architecture; implementation and tuning gated |
| `PHASE_1_ARCHITECTURE_COMPLETION_REPORT.md` | Phase 1 historical completion report | Historical record |
| `../../project/PHASE_1_1_COMPLETION_REPORT.md` | Phase 1.1 reconciliation report | Historical report; owner review was pending when written |
| `../../project/PHASE_1_2_COMPLETION_REPORT.md` | Phase 1.2 clarification report | Historical report; owner review was pending when written |
| `../../project/PHASE_1_3_COMPLETION_REPORT.md` | Phase 1.3 security/schema clarification report | Historical report; owner review was pending when written |
| `../../project/PHASE_1_3_1_COMPLETION_REPORT.md` | Phase 1.3.1 focused consistency correction report | Historical report; owner review was pending when written |

## Phase Status

- Phase 0: completed with warnings
- Phase 1: planning completed; owner-approved architecture baseline recorded
- Phase 1.1: documentation execution completed; baseline subsequently approved
- Phase 1.2: documentation execution completed; baseline subsequently approved
- Phase 1.3: documentation execution completed; baseline subsequently approved
- Phase 1.3.1: documentation correction completed; baseline subsequently approved
- Git-based source-code workflow: official and mandatory; local project-copy workflow discontinued
- Owner-approved architecture baseline: recorded 2026-12-03
- Architecture decisions: approved at architecture level; implementation/operations remain gated
- Central vs Tenant authentication, guard, provider, route, middleware, session and token boundaries: owner-approved architecture
- MySQL users and privileges: bounded, local, D1-specific grant operations for
  `orgsphere_d1_migration@localhost` and `orgsphere_d1_runtime@localhost` were
  explicitly authorized for D1 only (historical grant verification remains
  **Previously reported** where raw output is unavailable); tenant provisioning
  credentials, additional MySQL accounts, production accounts/grants, global
  privileges, and other database-server operations remain separately gated (D1
  authorization is not blanket MySQL administration authorization)
- Developer WebAuthn Passkey policy: owner approved
- Phase 2 D1 Central Platform Database Foundation: completed and formally
  owner-accepted on 2026-12-06 for the approved D1 development scope only, with
  documented evidence limitations retained; any genuinely remaining independent
  Phase 2 deliverables are separately gated and whether any remain outside D1
  requires owner clarification
- Production readiness: not approved
- Phase 3 and later work: not started and not authorized (separately gated)

Historical phase reports retain the status recorded when written; consult the
Technical Decision Register and
[`../project/ARCHITECTURE_DECISIONS_FINALIZATION_REPORT.md`](../project/ARCHITECTURE_DECISIONS_FINALIZATION_REPORT.md)
for the current approval baseline and authorization boundaries.
