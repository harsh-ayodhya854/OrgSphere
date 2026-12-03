# Security and Threat Model

The architecture baseline in this threat model was owner-approved on
2026-12-03. That approval does not implement mitigations or authorize
application, database, credential or infrastructure changes. Security
validation and deployment gates remain in force.

## Guarded Assets

- Central identities and MFA factors
- Platform organization registry
- Tenant database credentials
- Employee and attendance records
- Authorization decisions
- API tokens and sessions
- Files and exports
- Audit logs
- Provisioning operations

## Threat Register

| Threat | Mitigation |
|---|---|
| Cross-tenant leakage | Server-resolved tenant context, validated connection, tenant guards, scoped policies and tenant-aware tests |
| Tenant ID spoofing | Ignore client-supplied tenant identity; validate domain/invitation/selection centrally |
| Unauthorized connection switching | Central tenant allowlist, status checks, connection lifecycle reset and audit |
| SQL injection | Parameterized queries and validation; no raw database-name interpolation |
| Broken access control | Middleware plus policies/services, deny-wins rules, resource ownership and branch scope |
| Session fixation | Regenerate sessions on login and privilege changes; clear tenant context on logout |
| Token leakage | Short-lived credentials where appropriate, HTTPS, secure storage, scoped tenant tokens and revocation |
| Credential exposure | Encrypted metadata, separate key, no credentials in logs, responses or exceptions |
| Mass assignment | Explicit Form Requests and fillable/guarded fields |
| File upload attacks | Size/type allowlists, malware policy, private storage and server authorization |
| Queue tenant leakage | Tenant ID/tenant key carried in a validated job payload; revalidate status and connection; clear context |
| Permission cache leakage | Separate central/tenant cache namespaces and cache invalidation design |
| Unauthorized Super Admin action | Central MFA/authentication, capability checks, reason and step-up where sensitive |
| Bootstrap takeover | One controlled Developer account, mandatory WebAuthn passkeys with user verification, controlled recovery and bootstrap audit |
| Provisioning abuse | Authorization, concurrency limits, idempotency keys, state claims and audit |
| Deletion/recovery abuse | Soft lifecycle states, backup restore, reasoned destructive operations and audit |
| Accidental duplicate Developer account | One-row database designation or dedicated singleton constraint, concurrency-safe bootstrap and duplicate-creation denial |
| Malicious Developer privilege escalation | Separate `super_admin` and Developer Console capability checks, MFA and emergency revocation |
| Unauthorized Developer Console access | Central passkey/session validation, mandatory user verification, capability gate and tenant-context audit |
| Developer passkey recovery abuse | One-time hashed recovery codes, rate limits, audited recovery and controlled re-enrollment |
| Bootstrap race condition | Database singleton constraint and transaction or lock-based bootstrap state |
| Lost Developer credentials | Independent approved recovery procedure without creating a second account |
| Restore creates duplicate or inconsistent account state | Restore validation for exactly one Developer identity and reconciliation audit |

## Secure Logging

Logs must include correlation ID, actor, tenant, action, status and timestamp. Logs must never contain passwords, plaintext credentials, MFA secrets, encryption keys or raw database credentials.

Audit metadata must support central and tenant investigations without exposing secrets.

## Provisioning Threats

| Threat | Scenario and impact | Likelihood | Controls | Detection | Recovery | Tests |
|---|---|---|---|---|---|---|
| Provisioning credential compromise | Attacker creates databases or bypasses registration | Medium/High impact | Separate database and Central Registry credentials; short-lived provisioning secret; opaque IDs | Central provisioning audit, database inventory anomaly | Revoke credential, reconcile databases, block Active | Credential isolation, denied Central DML/DDL split |
| Duplicate provisioning | Concurrent requests create duplicate tenants | Medium/Medium | State claims, lock/idempotency key, unique opaque-name claim | Duplicate-request and state metrics | Resume existing state; preserve partial DB | Concurrent retries |
| Partial provisioning abuse | Attacker leaves/resumes failed databases | Medium/Medium | No auto-drop, resumable state, migration status and owner authorization | Provisioning age/status alerts | Manual reconcile and retry or isolated removal | Crash and credential-expiry retries |
| Central/Database privilege escalation | One provisioning credential receives both privilege sets | Medium/High impact | Component-separated credentials and account review | Grant/config audit and denied cross-scope operations | Revoke/rotate, audit and rebuild scope | Negative cross-privilege tests |

## Tenant Runtime Threats

| Threat | Scenario and impact | Likelihood | Controls | Detection | Recovery | Tests |
|---|---|---|---|---|---|---|
| Tenant credential leakage | Credential queries another tenant or provisioning scope | Low/High impact | Per-tenant database scope, no DDL/grants, encrypted retrieval | Database identity and denied-query alerts | Revoke tenant credential and rotate | Cross-tenant query denial |
| Wrong tenant connection | Stale Laravel connection points to another database | Medium/High impact | Server validate, purge stale connection, verify opaque DB identity | Tenant ID/database mismatch audit | Clear context and reconnect/rotate if needed | Tenant switch and worker reuse |
| Queue context contamination | Job B inherits Job A tenant | Low/High impact | Per-job context resolution/cleanup and status validation | Cross-tenant job audit | Fail and quarantine job, revoke stale connection | Worker reuse and suspended tenant |
| Unauthorized physical deletion | Runtime deletes audit/history instead of lifecycle transition | Medium/High impact | No blanket DELETE, sensitive tables restricted, restricted delete service | DELETE auditing and table privilege review | Restore/reconcile and revoke delete access | Attempted audit/session/punch deletion |

## Developer Identity Threats

| Threat | Scenario and impact | Likelihood | Controls | Detection | Recovery | Tests |
|---|---|---|---|---|---|---|
| Duplicate designation | Two Developer identities become designated | Low/High impact | Singleton constraint and fixed identity record | Bootstrap/identity count reconciliation | Disable Console, revoke tokens, controlled recovery | Concurrent bootstrap/duplicate insert |
| Passkey recovery abuse | Attacker recovers or replaces Developer identity | Medium/High impact | Mandatory user verification, one-time hashed recovery codes, rate limits, strong replacement approval and audit | Recovery alerts and impossible geo/device patterns | Revoke account/session, rotate credentials | Recovery replay and replacement test |
| Unauthorized passkey replacement | Routine or compromised process replaces Developer credentials | Low/High impact | Owner-approved controlled workflow, re-verification and lifecycle audit | Passkey registration/removal/replacement audit | Restore prior authorized credential state only through recovery | Unauthorized replacement and takeover test |
| Stale restored identity | Restore resurrects deactivated Developer | Medium/High impact | Restore reconciliation and capability verification | Identity count/state reconciliation | Deactivate stale account and revalidate single identity | Database restore and deactivation |

## Data Deletion Threats

| Threat | Scenario and impact | Likelihood | Controls | Detection | Recovery | Tests |
|---|---|---|---|---|---|---|
| Accidental deletion | Normal runtime removes audit/history | Medium/High | No DELETE privileges for immutable tables | Privilege and delete-operation audit | Restore backup and reconcile | Attempt DELETE on protected table |
| Malicious deletion | Privileged actor deletes records | Low/High | Restricted service, step-up authorization and audit | Sensitive action/privilege alerts | Backup restore and incident review | Unauthorized and concurrent delete |
| Audit tampering | Audit rows changed or removed | Low/High | Append-only/maintenance-only design | Audit integrity/sequence monitoring | Restore authoritative audit from backup | Audit update/delete denial |
| Attendance history manipulation | Closed session record physically deleted or silently changed | Medium/High | Closed-session read-only, reasoned correction, audit | History/hash/revision monitoring | Revert with original preserved | Closed-session correction tests |
| Cascading deletion | A delete propagates across employee/session/audit records | Medium/High | Restrict foreign-key cascades and lifecycle services | Referential anomaly/row-count monitoring | Restore and repair references | Cascade-protection tests |
