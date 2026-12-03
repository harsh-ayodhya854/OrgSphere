# OrgSphere Project Roadmap

## Phase 0 - Fresh Laravel foundation

**Status: COMPLETED WITH WARNINGS**

The Phase 0 report records the verified Laravel 13 foundation, dependency setup,
build, tests and known warnings. It is a historical record. No OrgSphere database
was created and no implementation modules were added.

See [`PHASE_0_COMPLETION_REPORT.md`](./PHASE_0_COMPLETION_REPORT.md).

## Phase 1 - Initial architecture planning

**Status: PLANNING COMPLETED WITH OPEN DECISIONS**

The initial architecture and technical foundation documents were created.
Implementation remains unauthorized, and mandatory technical decisions require
owner review.

See [`../architecture/PHASE_1_ARCHITECTURE_COMPLETION_REPORT.md`](../architecture/PHASE_1_ARCHITECTURE_COMPLETION_REPORT.md).

## Phase 1.1 - Architecture reconciliation and technical decision planning

**Status: DOCUMENTATION EXECUTION COMPLETED - OWNER REVIEW PENDING**

Phase 1.1 reconciles Phase 0 and Phase 1 documentation, evaluates unresolved
technical decisions and produces an owner-review baseline. It is documentation
only.

## Phase 1.2 - Final architecture clarification and documentation alignment

**Status: DOCUMENTATION EXECUTION COMPLETED - OWNER REVIEW PENDING**

Phase 1.2 reconciles database privilege responsibilities, the first-session
marker, backup/recovery and Developer account uniqueness.

This status means documentation execution is complete. It does not mean the
architecture is approved or implementation is authorized.

## Mandatory implementation gate

- Git-based version control: **OFFICIAL AND MANDATORY WORKFLOW**; see
  [`../development/GIT_WORKFLOW.md`](../development/GIT_WORKFLOW.md)
- Separate local OrgSphere source-code backup workflow: **DISCONTINUED**
- Owner architecture review: **PENDING**
- Mandatory technical decisions: **OPEN OR AWAITING OWNER APPROVAL**
- Central vs Tenant authentication guard/session separation: **PENDING OWNER
  DECISION**
- MySQL users and privileges: **DEFERRED pending a separately approved
  least-privilege plan**
- Developer WebAuthn Passkey policy: **OWNER APPROVED**
- Phase 2 implementation: **NOT AUTHORIZED**

## Phase 1.3 - Final security and schema clarification

**Status: DOCUMENTATION EXECUTION COMPLETED - OWNER REVIEW PENDING**

This phase clarified provisioning/registry credential separation, per-Tenant
runtime credentials, Developer singleton enforcement and runtime DELETE
privilege minimization. It did not authorize implementation.

## Phase 1.3.1 - Final architecture documentation correction

**Status: DOCUMENTATION CORRECTION COMPLETED - OWNER REVIEW PENDING**

This targeted pass corrected runtime DELETE wording, provisioning credential
separation, per-Tenant runtime credential priority, the Developer ER relationship,
and Phase 1.1 roadmap wording.

## Phase 2 and later implementation

Phase 2 and all later implementation phases are future work. They begin only
after architecture acceptance, resolution or explicit acceptance of open
decisions, and explicit owner authorization. Database and production disaster
recovery requirements remain separate from this source-code workflow.
