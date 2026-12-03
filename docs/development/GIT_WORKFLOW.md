# OrgSphere Git Workflow

Git is the official and mandatory version-control and source-code
change-management mechanism for OrgSphere. Every authorized project
modification must be tracked through Git. The discontinued separate local
project-copy workflow is not a prerequisite or phase gate. Git does not replace
database, production disaster recovery, data-retention, or restore requirements.

## Required Change Workflow

For each approved task:

1. Before editing, inspect status, branch, current commit, remotes, upstream,
   recent history, and ahead/behind state. Example:

   ```sh
   git status --short --branch
   git branch --show-current
   git rev-parse HEAD
   git remote -v
   git rev-parse --abbrev-ref --symbolic-full-name '@{u}'
   git --no-pager log -5 --oneline --decorate
   git status -sb
   ```

2. Identify and protect existing staged, modified, and untracked work. Never
   overwrite, stage, commit, or silently discard unrelated user changes.
3. Make only changes authorized for the task.
4. Run relevant tests, validation, and build checks. Report checks that cannot
   be run.
5. Review the complete diff, including intended new files, before committing:

   ```sh
   git diff
   ```

   For new files, review their complete contents directly; Git does not include
   untracked files in `git diff`.
6. Stage only the task-related paths by name; never use broad staging such as
   `git add .` or `git add -A`. Then inspect the staged paths and content:

   ```sh
   git add path/to/task-file
   git diff --cached --check
   git diff --cached --name-only
   git diff --cached
   ```

7. Confirm no `.env` file, password, private key, credential, other secret,
   generated dependency, or unrelated file is staged.
8. Create a meaningful commit after validation and staged-diff review:

   ```sh
   git commit -m "docs: describe the authorized change"
   ```

9. Refresh remote tracking information and confirm the audited current branch
   tracks the intended remote branch with no divergence. If the branch is
   behind, diverged, has no upstream, or remote/authentication status is
   uncertain, stop and report the exact issue; do not rewrite history or change
   remotes/branches. When safe, push only the current branch to its configured
   upstream:

   ```sh
   git fetch
   git status -sb
   git push
   ```

10. Verify the push succeeded by confirming the remote branch contains the
    committed `HEAD` (for example, compare `git rev-parse HEAD` with
    `git ls-remote <remote> refs/heads/<branch>`), then run `git status -sb`
    and report the commit ID and result.

If a push fails, preserve the local commit and report the exact failure. Do not
claim a push succeeded without verifying the remote result.

## Safety Rules

- Never force-push.
- Never reset, discard or overwrite unrelated work; do not amend commits or
  rebase or otherwise rewrite existing history as part of routine task work.
- Do not delete existing branches or tags.
- Never commit `.env` files, passwords, API tokens, private keys, recovery
  codes, passkey credentials or other secrets.
- Keep appropriate `.gitignore` rules. Do not commit generated dependencies
  such as `vendor/` or `node_modules/` without a specifically approved reason.
- Review every staged file and its contents before committing.
- Do not push unrelated changes or push to an unexpected branch.
- Do not change the current branch, upstream or remote configuration without
  explicit authorization.
- If a secret is discovered in tracked Git history, report it and request owner
  instructions. Do not rewrite history automatically.
- If remote synchronization is blocked, report the exact blocker and wait for
  owner instructions. Never attempt destructive Git operations to get around
  it.

## Branching

The current branch is `main`. No separate branching strategy is recorded as
owner-approved. For owner review, a simple option is to use short-lived
task-specific branches and merge reviewed work into `main`; this is a
recommendation, not an adopted requirement. Do not create or rename branches
without authorization.

## Source Control and Recovery

Git tracks source-code history and every authorized project change. Database
backups, tenant and private-storage recovery, production disaster recovery,
restore rehearsals and data-retention policy remain governed by the separate
backup-and-recovery documentation.
