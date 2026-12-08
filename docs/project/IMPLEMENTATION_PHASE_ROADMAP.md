# OrgSphere Implementation Phase Roadmap

The canonical detailed roadmap is
[`../architecture/IMPLEMENTATION_PHASE_ROADMAP.md`](../architecture/IMPLEMENTATION_PHASE_ROADMAP.md).

## Status

- Phase 0: completed with previously documented warnings
- Phase 1: planning completed; owner-approved architecture baseline recorded
- Phase 1.1: documentation execution completed; baseline subsequently approved
- Phase 1.2: documentation execution completed; baseline subsequently approved
- Phase 1.3: documentation execution completed; baseline subsequently approved
- Phase 1.3.1: documentation correction completed; baseline subsequently approved
- Git-based version control: official and mandatory project workflow; see
  [`../development/GIT_WORKFLOW.md`](../development/GIT_WORKFLOW.md)
- Separate local OrgSphere source-code backup workflow: discontinued
- Architecture baseline: owner-approved 2026-12-03; implementation and
  operational actions remain separately gated
- Central vs Tenant authentication, guard, provider, route, middleware, session
  and token boundaries: owner-approved architecture
- MySQL users and privileges: bounded, local, D1-specific grant operations for
  `orgsphere_d1_migration@localhost` and `orgsphere_d1_runtime@localhost` were
  explicitly authorized for D1 only (historical grant verification remains
  **Previously reported** where raw output is unavailable); tenant provisioning
  credentials, additional MySQL accounts, production accounts/grants, global
  privileges, and other database-server operations remain separately gated (D1
  authorization is not blanket MySQL administration authorization)
- Developer WebAuthn Passkey policy: owner approved
- Phase 2 D1 Central Platform Database Foundation: completed and formally
  owner-accepted on 2026-12-06 for the approved D1 development scope only
  (**D1 ACCEPTED — PHASE 2 D1 CLOSED WITH DOCUMENTED EVIDENCE LIMITATIONS**).
  Any genuinely remaining independent Phase 2 deliverable retains its own
  approval gate; whether any independent Phase 2 deliverable remains outside D1
  requires owner clarification
- D1 acceptance boundaries: D1 acceptance does not authorize Phase 3, tenant
  provisioning, authentication, RBAC, Developer Console, WebAuthn implementation,
  Attendance, or future modules
- Production readiness: not approved
- Phase 3: Platform Identity, Authentication, MFA and Authorization —
  all four implementation increments completed, security-reviewed, Pint-clean,
  and tested (`29 tests, 229 assertions` in SQLite test suite); the two
  `database/migrations/central_phase3/` migrations have not yet been executed
  against live local Central MySQL, and production readiness and live MySQL
  execution/runtime grants remain separately gated (awaiting owner acceptance)
- Phase 4 and later work: not started and not authorized (separately gated)

Architecture acceptance and explicit implementation authorization remain
separate milestones. No roadmap status authorizes implementation.
