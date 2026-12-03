# Performance and Observability

This performance and observability architecture is owner-approved as a
planning baseline. Tuning, infrastructure configuration and implementation
require separate authorization and measured validation.

## Database Connections

Tenants are not configured at application startup. Each server process validates and configures tenant context only when an authorized operation requires it. Connection cleanup and context reset must be explicit.

Long-running queue workers must not retain tenant connections or caches across jobs. A connection pool or persistent connection strategy requires approval after concurrency and credential-isolation testing.

## Query and Index Guidance

Primary indexes must include:

- Unique organization, domain and opaque tenant identifiers
- Organization lifecycle/status fields
- Session status and inclusive date ranges
- Employee and branch foreign keys
- Session assignments
- Attendance employee/date/session keys
- Leave employee/status/date keys
- Audit actor/action/timestamp fields

Indexes are finalized from measured query plans, not by adding every possible index.

## Cache Strategy

Central and tenant cache namespaces are separate. Tenant keys include opaque tenant identity and schema or authorization-cache version. Cache invalidation is explicit for role, permission, tenant status and organization lifecycle changes.

## Queue Scalability

Queue workers scale independently from HTTP. Tenant context is reconstructed and revalidated by each job. Queue retries use tenant status and not stale in-memory context.

## Reporting

Large organizations use tenant-local indexed queries and pagination. Platform-wide reporting uses aggregate snapshots or a reporting/fan-out layer. It does not join unrelated tenant databases.

## Observability

Logs and metrics include:

- Correlation IDs
- Central or tenant boundary
- Opaque tenant identifier
- Provisioning/migration state
- Queue success/failure
- Database latency
- Authentication failures
- Authorization failures
- Cross-tenant access attempts
- Restore and backup status

Sensitive values and raw database credentials are excluded.
