# Save work and resume across sessions or agents

Apply this to every implementation task, including multi-day projects, a new chat,
agent/model switches and approaching session/context/tool limits. Durable project
files and actual saved state are the handoff; conversation memory is not sufficient.

## Keep a checkpoint as work progresses

Update PROJECT-PROGRESS.md and SESSION-HANDOFF.md after each completed section or
meaningful backend/data/testing milestone, before a review pause, agent switch or
planned stop, and before an anticipated session limit. For long unfinished tasks,
checkpoint intermediate state instead of waiting until the entire task is done.
Save edited source files to disk. A final chat message is not a saved checkpoint.
Frequent checkpoints reduce lost context if termination arrives without warning;
do not assume a shutdown hook or background agent will run afterwards.

Keep SESSION-HANDOFF.md short and current: project identity/repo/branch/base HEAD,
completed work, actual current section, unfinished changes, exact next action,
tests/results, blockers, client decisions, data/artifact references and runtime
commands. Put full history/evidence in PROJECT-PROGRESS.md and editing paths in
ADMIN-GUIDE.md. Preserve actual approvals, requested corrections, autonomous/review
mode, repository choices and publication authorization. Do not turn a pending
review into approval when a different agent resumes.

For new clients read PROJECT-WORKSPACE.md: record both the outer workspace and
projects/<slug> runtime/independent Git root. AI records stay in the outer workspace
and need a separate private backup for machine transfers; do not ship them in the
client runtime repo. Private state is .cache/projects/<slug>/.

At a checkpoint inspect the inner Git status/diffs, including new files, and verify source
really belongs to the project. Resolve the active theme/plugin paths and symlinks.
Do not leave the only copy of custom source in ignored .cache/local WordPress,
temporary folders or an unrecorded external directory. Keep deliverable source
as real files in projects/<slug> and track them in its own Git repository;
preserve existing behavior and review any move before changing references.
Keep required final assets/lockfiles/build output with their source as appropriate.

Honor GIT-WORKFLOW.md: a supplied project destination authorizes normal commits/
pushes unless explicitly restricted. Push every completed section and verified fix,
not only end-of-session work; report access failures and ask for missing access.
For authorized commits, make coherent reviewed checkpoint
commits in the runtime repo, saving handoff/progress separately in the outer workspace/private backup. Clearly label work-in-progress when
unfinished; commit does not mean feature approval or tests passed. Push only to
the established destination/branch when already authorized, verify the result,
and report the actual save level. If commits/pushes are not authorized, preserve
files and records locally and state they are uncommitted or unpushed. Do not
discard user edits, reset/clean/stash the tree automatically or force-push to
manufacture a clean checkpoint. Never commit credentials or private backup files.

## Preserve WordPress state as well as code

Git does not preserve the site's database, uploads, local config or ignored design
inputs. Track which changes were code and which were WordPress pages, template
assignments, menus, fields, settings or media. After meaningful data changes and
before a planned machine/environment move, make or update a private local/staging
backup using the available environment's supported tooling. Do not back up a live
client system without its applicable authorization.

- SQLite: determine the actual configured database path. Use a consistent SQLite
  backup operation, such as Python sqlite3's connection backup API; do not copy
  only a live database file and lose WAL data. Verify the resulting backup's
  integrity and expected records without overwriting the working database.
- MySQL/MariaDB: use the site's configured export tool (for example a compatible
  WP-CLI `db export` or hosting backup). Keep passwords out of command arguments
  and output. Record the engine/version, dump path, included scope, timestamp and
  actual verification; do not assume SQLite-only tooling works for MySQL.
- Preserve required uploaded media and necessary local environment/config state
  separately. Use private ignored storage, for example .cache/checkpoints/ with
  restricted directory/file permissions. Backups may contain personal data and
  secrets; never put them into Git or print their contents in the handoff.

Record the backup's location and verification in SESSION-HANDOFF.md. If tooling,
access or disk space blocks it, mark the data checkpoint incomplete and state
exactly what is still only in the original environment. A file existing is not
proof that restoration works; validate a restore in an isolated target when moving
environments or delivering a recovery procedure. Do not import over existing data
or change database engines merely because a new session starts.

## Resume before doing new implementation

1. Read AGENTS.md, SESSION-HANDOFF.md, PROJECT-BRIEF.md and PROJECT-PROGRESS.md.
   Follow referenced page/backend/editing records as needed. Reuse established
   project identity and Git choices; missing or conflicting identity still uses
   the startup checkpoint in GIT-WORKFLOW.md.
2. Inspect the actual workspace, branch, HEAD, remote destination, dirty/new files
   and relevant code. Compare with the handoff; newer user commits or local edits
   take precedence over stale notes. Reconstruct missing context from actual diffs,
   records and the site; ask only about genuine unresolved conflicts/decisions.
   Do not redo completed/approved sections or reinitialize a working site.
3. Verify active theme/plugin sources, database/service, uploads and needed design
   artifacts exist. If absent, locate the recorded private backup and restore only
   into the intended authorized target. Do not silently seed a fresh demo and call
   it the previous project. On another machine, a clone alone may lack site data.
4. Verify the preview before reporting it running. Inspect occupied ports and
   existing processes; do not kill unfamiliar ones. Start/resume the recorded
   server/build watcher when needed. Rerun relevant checks if saved evidence no
   longer matches the code/data/environment; do not repeat expensive unchanged
   checks without a reason. Old test results remain historical, not fresh results.
5. Briefly tell the client where work resumes, any actual recovery gap and the
   immediate next step. Continue the recorded next action while preserving pending
   section reviews, unless the client supplies new priorities. Update the task log
   and handoff as work advances. A new agent must not require the client to retype
   the complete brief or completed work history.

The same folder supports a new agent/chat with its saved files and local site.
For a different machine, transfer the authorized source branch plus required
private backups/assets using an approved private mechanism; Git-only publication
is not a complete site migration. If required artifacts are unavailable, report
that limit and continue independent work rather than inventing a restored site.

## User-facing pause and resume

Before stopping, state what is saved, whether it is local/committed/pushed, current
test/review status, any database/media backup gap and the next action. Provide a
short resume prompt, for example:

> Continue this project. Read AGENTS.md, SESSION-HANDOFF.md, PROJECT-BRIEF.md and
> PROJECT-PROGRESS.md. Verify the saved state and continue the recorded next step.

An explicit user pause means checkpoint the existing state and stop; do not start
another feature. A normal session end does not authorize publishing private data,
installing an external backup service or promising unattended future execution.

References: [SQLite consistent backups](https://docs.python.org/3/library/sqlite3.html#sqlite3.Connection.backup),
[WP-CLI database export](https://developer.wordpress.org/cli/commands/db/export/).
