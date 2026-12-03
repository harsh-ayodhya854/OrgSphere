# OrgSphere Phase 2 Testing and Quality Plan

## Purpose and current evidence

This is a forward-looking test plan, not evidence that OrgSphere behavior has
been implemented. The current Laravel project has only two stock tests. The
verified `php artisan test` run passed both (2 assertions) using the
SQLite-in-memory configuration in `phpunit.xml`. No OrgSphere functionality,
MySQL integration, or tenant isolation is currently covered.

The frontend build was attempted with temporary output and could not load the
installed Rollup native module because Windows Application Control blocked it.
Do not install or replace dependencies without separate authorization.

## Test environments and data safety

- Keep fast unit/feature tests on isolated disposable databases; the current
  SQLite-memory setup is suitable only for framework-level tests unless
  MySQL-specific behavior is explicitly covered elsewhere.
- Add an isolated MySQL integration environment only after explicit approval,
  safe target verification, account/grant approval, and data-loss protections.
- Never point tests or migrations at production, valuable local data, or an
  ambiguous database. Do not rely on `.env`; keep secrets out of test fixtures.
- Use deterministic synthetic identities and tenants. No production employee
  records, real credentials, or copied private files.
- Run focused tests first, then the authorized regression suite. Record
  commands, versions, outcomes, and known limitations.

## Testing layers

| Layer | Responsibility | Acceptance |
|---|---|---|
| Unit | Domain rules, validation, state transitions, authorization decisions, sanitization | Deterministic, isolated, boundary/edge cases |
| Feature | HTTP flows, guards, policies, errors, lifecycle and audit behavior | Deny-by-default; correct status and no data leak |
| Integration | Database constraints, migrations, transaction behavior, credential scope, queue/cache/storage adapters | Runs only against approved isolated services |
| Security | Threat scenarios, auth/RBAC, tenant boundaries, secrets, passkeys, abuse cases | All critical controls and negative cases pass |
| Concurrency | Provisioning claims, singleton bootstrap, session activation, retries | No duplicate state or cross-tenant context under races |
| Operational/recovery | Backup verification, restore, migration failure, key and credential recovery | Runbook evidence and owner-approved targets |
| Performance | Measured query plans, connection/cache/queue behavior, capacity | Explicit measured thresholds; no unverified assumptions |

## Phase-aligned test gates

### Canonical Phase 2 - Central DB foundation

- Fresh Central schema install and ordered migrations.
- Unique constraints, foreign keys, lifecycle states, and Developer singleton
  at-most-one enforcement.
- Zero pre-bootstrap and exactly-one post-bootstrap verification.
- Central Migration can perform only approved migration scope; Central Runtime
  is denied DDL and all tenant access.
- Transaction rollback/forward-recovery, sanitized migration failures, and
  audit/log secret redaction.

### Phase 3 - Central authentication and passkeys

- Central identity cannot authenticate as a tenant and vice versa.
- Secure, concurrency-safe Developer bootstrap and duplicate denial.
- Correct WebAuthn origin/Relying Party ID, nonce, signature, expiry, replay,
  and mandatory user verification.
- Primary and backup passkey lifecycle, hashed single-use recovery, recovery
  replay denial, replacement/removal audit, session revocation, and sensitive
  action re-verification.
- `super_admin` and Developer Console capability are checked independently.

### Phase 4 - Provisioning and tenant database lifecycle

- Duplicate and concurrent requests are idempotent.
- Failures injected after each step remain resumable and never mark Active
  early.
- Database Provisioning and Central Registry are denied each other's
  privileges; migration and runtime credentials stay scoped.
- Wrong tenant/database identity, duplicate opaque names, migration failure,
  credential expiry, suspension, retry, and partial state are tested.
- Provisioning never silently drops a database containing business data.

### Phase 5 - Tenant authentication and RBAC

- Tenant resolution precedes tenant guard/provider queries.
- Central/Tenant sessions, cookies, providers, logout and reset do not cross.
- Permanent roles, custom roles/permissions, deny-wins restrictions,
  branch/resource scope, and revocation behave as designed.
- Test permission registrar/cache contamination, worker reuse, suspended
  tenant, role mutation and stale cache.

### Phase 6 - Developer Console

- Test each role/capability combination and selected tenant state.
- Console capability alone never grants `super_admin`.
- Super Admin tenant business-data access requires validated tenant context.
- Aggregate monitoring is default; sensitive detail requires authorization
  and audit. No credentials/secrets appear in output.

### Phase 7 - Organization and employees

- Branch, department, designation and employee uniqueness/lifecycle.
- Cross-branch resource denial, direct endpoint authorization, ownership and
  audit history.
- Employee records remain separate from session assignments.

### Phase 8 - Session management

- Inclusive overlap boundaries for draft, scheduled, active and closed states.
- No hardcoded calendar-year cycle; timezone-consistent server validation.
- Zero active sessions before first activation and one expected afterwards.
- Concurrent activation locking, atomic tenant marker, rollback and marker
  persistence after closure.
- Draft attendance denial; closed sessions read-only except reasoned audited
  correction; assignment copy requires explicit Admin confirmation.

### Phase 9 - Attendance

- Employee/session assignment and branch/resource scope.
- Punch idempotency, duplicate/out-of-order requests, date/timezone edges,
  attendance status, correction reason/history, and audit integrity.
- Draft/closed session restrictions; leave and holiday rules at approved
  integration boundaries.
- Reports do not expose another tenant; exports remain private and authorized.
- APIs, if separately approved, enforce token expiry/revocation, tenant binding,
  throttling and audit. GPS/geofence/selfie controls are future scope, not
  MVP acceptance.

### Phases 10-11 - Reporting and operations

- Report pagination, aggregate correctness, filters, tenant fan-out isolation,
  export expiry and access revocation.
- Queue retry revalidates tenant status; payload/logs contain no credentials.
- Storage ACLs, namespace mapping, restore checksum/reference consistency.
- Central and single-tenant restore drills, key recovery, migration recovery,
  audit continuity and provisional RPO/RTO measurement.
- Load, saturation, alerting, failure injection, security review, deployment
  rollback/forward recovery and release evidence.

## Quality and acceptance criteria

A phase passes only when:

1. Acceptance criteria in the authorized phase plan are met by direct tests,
   not inferred from compilation.
2. Required positive and negative authorization/isolation tests pass.
3. Migration, concurrency and recovery paths are exercised for the scope.
4. Lint/static checks and the relevant regression suite pass.
5. Logs, exceptions, queue payloads, and API responses are checked for secret
   leakage.
6. The complete diff, changed-file scope, migrations and test evidence are
   reviewed.
7. Remaining limitations are written down and accepted by the owner where
   applicable.

No known failing critical security test may be treated as a release waiver by
default. Stop on a failing cross-tenant, privilege, recovery, or data-integrity
test.

## Commands and reporting

Use repository-provided test/lint commands after the scope is authorized.
Current safe evidence:

```text
php artisan test
```

The command currently runs two stock tests only. Do not claim it validates
OrgSphere architecture. Record exact commands and results in phase/release
evidence; do not suppress failures or add broad success-shaped fallbacks.

## Approval gates

Database integration, MySQL grants, WebAuthn libraries, production-like
services, backup/restore execution, load generation, and security testing
against live systems each require explicit scope and target approval. See the
[Readiness Assessment](./PHASE_2_READINESS_ASSESSMENT.md) and
[Owner Approval Checklist](./PHASE_2_OWNER_APPROVAL_CHECKLIST.md).
