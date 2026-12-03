# Technical Decisions and Open Issues

## Finalized Decisions

- Central Platform Database plus one tenant database per organization
- Opaque tenant database names
- Three permanent roles
- Single central Developer identity with mandatory WebAuthn passkeys and Developer capability
- Separate central and tenant authentication
- Organization provisioning with resumable states
- Deny-wins authorization
- Non-overlapping sessions using inclusive overlap
- First activation marker and activation locking
- Draft sessions cannot receive attendance
- Modular monolith
- No implementation or database changes in Phase 1

## Open Decisions

| # | Decision | Options | Recommendation | Approval |
|---|---|---|---|---|
| 1 | Spatie isolation | Package across DBs, custom central/tenant authorization, separate package registries | Custom central/tenant services or a first-party policy service unless isolated package behavior is proven | Required |
| 2 | Session storage | Central session, tenant session, domain split | Separate central and tenant sessions; retain tenant session context | Required |
| 3 | Sanctum tokens | One central guard, tenant-bound tenant guard, opaque token context | Separate central and tenant guards with tenant-bound tenant tokens | Required |
| 4 | Cache separation | Shared cache with tenant prefixes, separate stores | Separate central/tenant namespaces and cache stores where risk warrants | Required |
| 5 | Tenant connection lifecycle | Long-running manager, per-request pooled config, dedicated workers | Revalidate and configure per operation/request/job; explicit cleanup | Required |
| 6 | Tenant credential encryption | Application envelope encryption, external secret manager | Envelope encryption in initial release; external secret manager for production if approved | Required |
| 7 | Provisioning privileges | Shared migration account, separate accounts | Central migration, tenant runtime and provisioning/migration accounts separated | Required |
| 8 | Backup tooling | Native mysqldump, Percona XtraBackup, managed tooling | Choose after RPO/RTO and storage design approval | Required |
| 10 | Password reset | Central and tenant mail flows, reset links, external IdP | Separate central and tenant workflows; no email-only tenant resolution | Required |
| 11 | Domain verification | DNS TXT, challenge file, managed verification | DNS TXT first; custom-domain approval workflow | Required |
| 12 | Cross-tenant monitoring | Central fan-out, replicated reporting data | Central reporting/fan-out with aggregate default and audited detail | Required |
| 13 | Module boundaries | App folders, package modules, domains | App-level modules with explicit contracts | Review |
| 14 | Central migration orchestration | Artisan migration jobs, external runner | Resumable centralized runner with state logs | Required |
| 15 | Tenant rollback/retry | Forward-only, snapshots, transaction rollback | Forward-only migrations, snapshots and resumable retries | Required |
| 16 | First-session marker ownership | Central authority, tenant authority, central and tenant mirror | Tenant DB authority; no mirror initially | Owner decision due to restore/recovery policy |

## Security Implications

Security-sensitive unresolved decisions must not be implemented without owner approval. Performance and operational recommendations are proposals, not approved implementation choices.
