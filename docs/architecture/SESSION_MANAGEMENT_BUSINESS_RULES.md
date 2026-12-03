# Session Management Business Rules

The session lifecycle and first-activation marker ownership are part of the
owner-approved architecture baseline recorded on 2026-12-03. Application
implementation remains unauthorized.

## Lifecycle

Valid session states:

- `draft`
- `scheduled`
- `active`
- `closed`

## Date Rules

`Admin` defines start and end dates. Adjacent ranges are valid.

Overlap is detected inclusively:

```text
proposed.start_date <= existing.end_date
AND existing.start_date <= proposed.end_date
```

The rule applies to draft, scheduled, active and closed sessions in the organization.

## Initial Activation

- Before the first activation, zero active sessions are allowed.
- `organizations.first_session_activated_at` remains NULL until the first successful activation.
- It remains non-NULL after later closure or activation.
- `attendance_sessions.activated_at` is an individual session history timestamp only.
- Exactly one active session is expected during normal operation after the first activation.

## Authoritative Marker Ownership

The owner-approved design stores `organizations.first_session_activated_at`
in the Tenant DB. The tenant
`organizations` table owns the value because first-session activation is an
organization-session transaction wholly within the Tenant DB.

The Central Platform DB stores organization lifecycle and tenant registry
status, but does not own or infer the first-session marker. No cross-database
mirror is recommended initially. A central copy would require cross-database
synchronization for no stated operational need and could diverge during restore.

## Activation Transaction

Activation must:

- Acquire an organization-level lock.
- Recheck overlapping and active-session conditions.
- Recheck the first-session marker.
- Persist the active state and first activation marker atomically.
- Be safe under concurrency.

## Draft and Closed Behavior

- Draft sessions cannot receive attendance transactions.
- A scheduled or active session uses server-validated dates and tenant timezone.
- Closed sessions are read-only except authorized historical corrections.
- Corrections require a reason and audit record preserving original information.

## Employee Assignments

Previous session employees may be suggested for a new session. Admin must confirm each assignment explicitly. Employee master records remain separate from session assignments. Session history is never copied into a new session.

## Attendance References

Server-side date and timezone validation is mandatory. Attendance, punches and leave requests should reference `session_id` where the final schema justifies it. Future date changes must not rewrite historical records.
