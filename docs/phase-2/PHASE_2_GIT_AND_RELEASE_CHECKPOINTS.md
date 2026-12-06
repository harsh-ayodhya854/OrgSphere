# OrgSphere Phase 2 Git and Release Checkpoints

## Status and governing workflow

Git is the official and mandatory version-control system. Every authorized
change must be tracked and reviewed through Git. This is a future implementation
checkpoint plan; it does not authorize code, database, or release work.

Follow [GIT_WORKFLOW.md](../development/GIT_WORKFLOW.md) and the
[Development Rules](../project/DEVELOPMENT_RULES.md). Preserve unrelated
changes. Never use reset, clean, restore, force push, unapproved rebase, or
unapproved amend. Never commit `.env`, passwords, keys, credentials, private
data, generated dependencies, or unrelated files.

## Before each authorized task

From the repository root, record:

```powershell
git status --short --branch
git branch --show-current
git remote -v
git rev-parse --abbrev-ref --symbolic-full-name '@{u}'
git rev-list --left-right --count 'HEAD...@{upstream}'
git --no-pager log -5 --oneline --decorate
git diff --stat
git diff --cached --stat
git ls-files --others --exclude-standard
```

Confirm the intended branch/upstream and current remote head before pushing.
Identify staged, unstaged, untracked, ignored-secret and generated files. If
there is unrelated work, leave it untouched and limit the task to authorized
files; if safe isolation is not possible, stop and ask.

## Commit boundaries

Keep commits small, coherent, and reviewable. Suggested boundaries are:

| Checkpoint | Expected scope | Required evidence |
|---|---|---|
| C0 - Authorization | Approved scope, baseline, preflight | Owner approval and clean scope inventory |
| C1 - Central schema | Central configuration/migrations/tests only | Migration and constraint tests; no tenant DB impact |
| C2 - Central identity/auth | Central guard, passkey, recovery and tests | Security review and Central/Tenant denial tests |
| C3 - Provisioning | State machine, credential adapters, tenant migrations | Idempotency, failure, privilege and isolation tests |
| C4 - Tenant auth/RBAC | Tenant guards, permissions and policies | Cache, branch/resource and cross-tenant tests |
| C5 - Organization/sessions | Tenant data and lifecycle | Concurrency, history and scope tests |
| C6 - Attendance | First business module | Punch, correction, audit, session and isolation evidence |
| C7 - Release/operations | Authorized deployment/runbooks only | Security, backup/restore, performance and owner acceptance |

These are planning boundaries, not a required commit count. A change crossing a
security or database boundary should remain separately reviewable where
practical. Do not commit failing or unreviewed migration artifacts.

## Per-change review and stage

Run the smallest relevant tests, then inspect the complete change:

```powershell
git diff --check
git diff
git diff --cached
git status --short
```

Stage explicit authorized paths only, for example:

```powershell
git add app/Platform/AuthorizedPath.php tests/Feature/AuthorizedTest.php
git diff --cached --name-only
git diff --cached --check
git diff --cached
git status --short
```

Before commit, confirm the staged list contains only the approved task scope
and no `.env`, credentials, keys, dependencies, generated builds, or unrelated
files. Use a meaningful message such as
`feat(tenant): validate tenant context before database access`.

## Push and verify

Push only to the configured remote and the current approved branch when the
branch has the expected upstream, no divergence, and the remote contains the
expected base:

```powershell
git push origin <current-branch>
git ls-remote origin refs/heads/<current-branch>
git rev-parse HEAD
git status --short --branch
git rev-list --left-right --count 'HEAD...@{upstream}'
```

Verify the remote branch hash equals the intended commit, the working tree is
understood, and the branch is synchronized. If push is rejected, authentication
fails, upstream is missing, or remote/local histories diverge: do not force
push, rebase, reset, amend, or change remote/branch configuration. Preserve
local work and report the exact blocker for owner direction.

## Database and release safeguards

- A Git commit does not approve database operations, MySQL grants, credentials,
  deployment, or production rollout.
- Schema changes require approved migrations, test evidence, a verified
  target-specific backup/recovery path, and their own explicit operational
  authorization.
- Prefer forward migrations and corrective commits. Do not assume a Git revert
  reverses a database migration or restores data.
- Release acceptance requires tests, security review, owner approval, backup/
  restore evidence, versioned artifacts, runbooks, and a tested recovery plan.
- Keep source-code version control separate from database backup, retention,
  and disaster recovery.

## Phase 2 planning-task checkpoint

At the start of the original Phase 2 planning task, `main` was clean and
synchronized with `origin/main` at `0e74adf625bbeb2752a35d62e5de3e4db14c0712`.
The seven planning documents were committed as
`593ff08ed1ea021e4302188162022d6fecfb7fa1`
(`docs: add Phase 2 implementation planning and readiness package`). A live
`git ls-remote origin refs/heads/main` check verified that exact hash on
`origin/main`; the branch was clean and synchronized after the push.

For the documentation-correction task, only relevant project documents and
the [finalization report](./PHASE_2_DOCUMENTATION_FINALIZATION_REPORT.md) were
in scope. No application, configuration, or database change was authorized.
The nine correction documents were committed as
`b994ed42f2c08529cd48bf66b8153939531447e3`
(`docs: finalize Phase 2 planning documentation`). A live pre-push check
confirmed the expected base, the normal push succeeded, and a live
`git ls-remote origin refs/heads/main` check verified that exact commit on the
remote. The branch was synchronized after the push.

## D1 implementation checkpoint

**Historical checkpoint text (preserved):**

The D1 implementation work is in progress as the owner-authorized continuation
of the existing Phase 2 scope. Initial repository state was `main` at
`91271f4fb4eba2a2de004075730609bdc4310b99`, with the branch synchronized to
`origin/main` and unrelated local D1 working changes already present.
Migrations 1-5, the baseline bootstrap state, exact D1 grants and the D1 test
suite are recorded only after actual execution. Final commit, push and remote
verification are pending the staged-diff review and owner-facing evidence.

The local D1 migration status, 15-table inventory, runtime/migration account
identity, TLS session, least-privilege denials and PHPUnit results have now
been verified. Configuration now selects the `central` connection and
explicitly preserves the local certificate-CN limitation. Documentation correction review and finalization are complete.

### D1 final evidence and Git closure entry - 2026-12-05

This entry preserves the earlier checkpoint while replacing pending status with
the Git/evidence-closure result known on 2026-12-05. Its statement that owner
acceptance remained pending was accurate at that date and is superseded by the
2026-12-06 formal acceptance entry below.

- Current branch and upstream: `main` tracking `origin/main`.
- Implementation commit:
  `36381565fc49b5fee04d426573b47ab48d2c525a`
  (`fix: verify and document D1 central database foundation`) exists locally
  and is an ancestor of `origin/main`.
- Final verification documentation commit:
  `64761fd4f07285cddb53153fa0c2fad886dfb0c3`
  (`docs: finalize Phase 2 D1 verification evidence`) exists locally and is an
  ancestor of `origin/main`. The commit included the D1 final report,
  implementation report, database plan, master plan, owner checklist, and Git
  checkpoint.
- Final Git correction commit at that checkpoint:
  `39c4eb410b6c114937aaa46dd1ae8ee634ca4c1d`
  (`docs: record verified D1 Git finalization`) corrected the final report's
  remote-verification wording. At the 2026-12-05 checkpoint, it was `HEAD` and
  `origin/main`.
- Live `git ls-remote origin refs/heads/main` verification returned
  `39c4eb410b6c114937aaa46dd1ae8ee634ca4c1d`.
- At that checkpoint, `main` matched `origin/main`; ahead/behind was `0/0`.
- The working tree was clean at that checkpoint.
- Database operations and source implementation are not repeated or authorized
  by this Git checkpoint entry.
- D1 implementation is complete; owner acceptance remains pending.
- Owner acceptance was pending as of this 2026-12-05 checkpoint; the status is
  superseded by the 2026-12-06 owner decision below.
- Future phases remain unauthorized or deferred.

### D1 formal owner acceptance entry — 2026-12-06

The owner formally accepted Phase 2 D1 Central Platform Database Foundation
for the approved development scope only. The evidence limitations are retained
in the D1 Evidence Closure Report and are not represented as independently
verified. This entry does not approve production readiness, Phase 3, or future
modules.

- Decision: Accepted.
- Scope: Phase 2 D1 Central Platform Database Foundation only.
- Production readiness: Not approved.
- Phase 3: Not started; separate owner authorization required.
- Future modules: Deferred and not authorized by this decision.
- Git workflow at acceptance-task start: `main` tracked `origin/main`, both at
  `d71cc4615dd87e37a6ac2a6f2c690e3f86c43843`, with `0` ahead/`0` behind and
  clean worktree. The acceptance documentation changes are finalized and
  verified through the commit and remote checks recorded in the task report.

**D1 ACCEPTED — PHASE 2 D1 CLOSED WITH DOCUMENTED EVIDENCE LIMITATIONS**
