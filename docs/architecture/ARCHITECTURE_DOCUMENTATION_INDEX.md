# Architecture Documentation Index

## Current Documentation

| Document | Purpose | Status |
|---|---|---|
| `ORGSPHERE_PRODUCT_VISION.md` | Product scope and current platform vision | Current |
| `ORGSPHERE_ARCHITECTURE_OVERVIEW.md` | Application and database boundaries | Requires owner decision on open items |
| `MULTI_TENANT_DATABASE_ARCHITECTURE.md` | Central/Tenant DB ownership and context lifecycle | Reconciled; marker ownership recommended |
| `PLATFORM_IDENTITY_AND_AUTHENTICATION.md` | Central and tenant authentication boundaries | Developer passkey policy owner approved; implementation not authorized |
| `AUTHORIZATION_AND_RBAC_ARCHITECTURE.md` | Permanent roles and tenant authorization | Open Spatie/first-party decision |
| `DEVELOPER_CONSOLE_ARCHITECTURE.md` | Developer Console and Super Admin access | Current planning |
| `ORGANIZATION_PROVISIONING_ARCHITECTURE.md` | Organization lifecycle and provisioning flow | Planning only |
| `MODULAR_APPLICATION_ARCHITECTURE.md` | Modular monolith design | Planning only |
| `CENTRAL_DATABASE_SCHEMA_DESIGN.md` | Conceptual central schema | Central authority clarified |
| `TENANT_DATABASE_SCHEMA_DESIGN.md` | Conceptual tenant schema | Marker added; no implementation |
| `SESSION_MANAGEMENT_BUSINESS_RULES.md` | Session lifecycle and first activation marker | Reconciled |
| `SECURITY_AND_THREAT_MODEL.md` | Threats and mitigations | Developer passkey policy owner approved; open implementation decisions remain |
| `STORAGE_QUEUE_AND_TENANT_CONTEXT.md` | Storage and queue isolation | Open implementation decisions |
| `BACKUP_RESTORE_AND_RECOVERY_PLAN.md` | Earlier backup baseline | Historical planning; see detailed recovery architecture |
| `BACKUP_AND_DISASTER_RECOVERY_ARCHITECTURE.md` | Central, tenant, storage and disaster recovery architecture | Detailed proposal; tooling/RPO/RTO awaiting owner |
| `DATABASE_LEAST_PRIVILEGE_PROPOSAL.md` | Separate account responsibility and privilege proposal | Reconciled in Phase 1.2; awaiting owner approval |
| `TECHNICAL_DECISIONS_AND_OPEN_ISSUES.md` | Open architecture decisions | Consolidated planning register |
| `TECHNICAL_DECISION_REGISTER.md` | Formal decision register | Created in Phase 1.1 |
| `IMPLEMENTATION_PHASE_ROADMAP.md` | Future implementation phases | Not implementation authorization |
| `../development/GIT_WORKFLOW.md` | Mandatory source-code version control and change-management workflow | Official project workflow |
| `PERFORMANCE_AND_OBSERVABILITY.md` | Scaling and observability baseline | Planning |
| `PHASE_1_ARCHITECTURE_COMPLETION_REPORT.md` | Phase 1 historical completion report | Historical record |
| `../../project/PHASE_1_1_COMPLETION_REPORT.md` | Phase 1.1 reconciliation report | Documentation execution completed |
| `../../project/PHASE_1_2_COMPLETION_REPORT.md` | Phase 1.2 clarification report | Owner review pending |
| `../../project/PHASE_1_3_COMPLETION_REPORT.md` | Phase 1.3 security/schema clarification report | Owner review pending |
| `../../project/PHASE_1_3_1_COMPLETION_REPORT.md` | Phase 1.3.1 focused consistency correction report | Owner review pending |

## Phase Status

- Phase 0: completed with warnings
- Phase 1: planning completed with open decisions
- Phase 1.1: documentation execution completed; owner review pending
- Phase 1.2: documentation execution completed; owner review pending
- Phase 1.3: documentation execution completed; owner review pending
- Phase 1.3.1: documentation correction completed; owner review pending
- Git-based source-code workflow: official and mandatory; local project-copy workflow discontinued
- Owner architecture review: pending
- Central vs Tenant authentication guard/session separation: pending owner decision
- MySQL users and privileges: deferred pending separate least-privilege approval
- Developer WebAuthn Passkey policy: owner approved
- Phase 2: not authorized
