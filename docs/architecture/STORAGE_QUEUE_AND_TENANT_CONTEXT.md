# Storage, Queues and Tenant Context

The tenant-context, storage and queue-isolation architecture is owner-approved
as of 2026-12-03. No implementation or infrastructure configuration is
authorized by this documentation.

## Storage Namespaces

Tenant files use an opaque tenant identifier or tenant-scoped prefix. Public URLs are never treated as authorization. Private media is served through an authorized controller or signed URL.

## File Access

Private file access validates:

- Tenant status
- Tenant identity
- Resource ownership
- Tenant custom role/permission
- Branch and organization scope

## Queue Context

The queue payload carries no database credentials. It may carry opaque tenant identity and a job-specific organization verification token or ID only if the worker revalidates it centrally.

Before execution:

1. Deserialize job data.
2. Validate tenant ID format.
3. Resolve and validate tenant status centrally.
4. Configure the tenant connection.
5. Execute through tenant guards/services.
6. Clear or isolate tenant context.
7. Record failures and sanitized errors.

## Notifications and Exports

Notifications and exports must validate the tenant and recipient before generation. Tenant exports run inside the tenant context and use tenant storage namespaces. Cross-tenant distribution is forbidden unless an explicitly audited platform operator initiates it.

## Failure Handling

Failed jobs record tenant ID, job class, correlation ID and sanitized failure reason. Automatic retries must revalidate tenant status and must stop for suspended or archived tenants. Credentials and payload secrets are never written to queue logs.
