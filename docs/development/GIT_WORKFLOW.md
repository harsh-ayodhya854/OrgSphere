# OrgSphere Git Workflow

Git is the official version-control and source-code change-management mechanism
for OrgSphere. A separate local-device copy of the project is not a mandatory
development phase gate. Git does not replace database, production disaster
recovery, data-retention, or restore requirements.

## Required Change Workflow

For each approved task:

1. Inspect `git status`, the active branch, current commit, upstream and recent
   history before changing files.
2. Identify and preserve existing staged, modified and untracked work. Do not
   overwrite, stage or commit unrelated changes.
3. Make only changes authorized for the task.
4. Run relevant tests, validation and build checks; report checks that cannot
   be run.
5. Review the complete diff, including untracked files intended for the task.
6. Stage only task-related files and review the staged diff and file list.
7. Confirm no `.env`, credentials, generated dependencies or unrelated changes
   are staged.
8. Create a meaningful commit after validation.
9. Push to the configured remote and intended current branch only when upstream
   tracking is valid and there is no unexpected divergence.
10. Verify the remote branch contains the resulting commit and report its ID.

If a push fails, preserve the local commit and report the exact failure. Do not
claim a push succeeded without verifying the remote result.

## Safety Rules

- Never force-push unless the owner explicitly authorizes it for a specific
  situation.
- Never reset, discard or overwrite unrelated work; do not amend commits or
  rebase or otherwise rewrite existing history as part of routine task work.
- Do not delete existing branches or tags.
- Never commit `.env`, passwords, API tokens, private keys, recovery codes,
  passkey credentials or other real secrets.
- Keep appropriate `.gitignore` rules. Do not commit generated dependencies
  such as `vendor/` or `node_modules/` without a specifically approved reason.
- Review every staged file and its contents before committing.
- Do not push unrelated changes or push to an unexpected branch.
- Do not change the current branch, upstream or remote configuration without
  explicit authorization.
- If a secret is discovered in tracked Git history, report it and request owner
  instructions. Do not rewrite history automatically.

## Branching

The current branch is `main`. No separate branching strategy is recorded as
owner-approved. For owner review, a simple option is to use short-lived
task-specific branches and merge reviewed work into `main`; this is a
recommendation, not an adopted requirement. Do not create or rename branches
without authorization.

## Source Control and Recovery

Git tracks source-code history and approved project changes. Database backups,
tenant and private-storage recovery, production disaster recovery, restore
rehearsals and data-retention policy remain governed by the separate
backup-and-recovery documentation.
