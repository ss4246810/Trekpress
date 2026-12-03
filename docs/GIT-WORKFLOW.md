# Git onboarding and file exclusions

Apply this when building a client website from TrekPress. The agent handles the
Git commands and ignore patterns; the client supplies project-specific choices.
For framework maintenance, retain the existing remote and established authorization.

## Confirm the project record before implementation

At the start of every implementation task, read the conversation, SESSION-HANDOFF.md,
PROJECT-BRIEF.md and PROJECT-PROGRESS.md and inspect Git status/branch/remotes. Match the task to
the recorded project and history destination before changing code. Reuse known
answers for the same project; do not ask again for each section, fix or resumed
session. Framework maintenance uses its already established repo/authorization.

For a new or unidentified client project, obtain these minimum details before
running setup, installing dependencies/plugins, changing site data or implementing:

- Project/site name or a clearly supplied project identifier.
- History destination: an existing repository URL; a requested new repository's
  owner/name and visibility; or an explicit **local-only for now** choice.

Inspect files/Git read-only while waiting. You may organize supplied requirements
and record the answer, but do not begin implementation until those two details
are established. Silence is not a local-only choice. An inherited TrekPress origin
does not identify the client's destination. If a destination conflicts with the
current record, clarify that specific discrepancy before dependent changes; never
silently switch projects/remotes. Do not force a GitHub account for local-only work.

Ask one concise startup question when needed:

> What should I call this project, and where should its change history live?
> Send an existing Git repository URL, give the owner/name and private/public
> choice for a new repository, or say “local-only for now.”

Bundle commit/push preference and extra exclusions when practical, but do not make
the client repeat known answers. Record project identity, destination choice,
branch (when known), when/how it was established and publication preference in
PROJECT-BRIEF.md. If creating/connecting the requested remote lacks authentication,
record the intended destination and remaining connection step; once identity and
destination choice are clear, local implementation may continue. No push is implied.

Add/update a task row in PROJECT-PROGRESS.md for each implementation request,
including requested work, status, changed areas, actual checks and delivered
commit/branch/push result where applicable. Update it as work completes; do not
invent commits or mark unfinished work delivered. Keep credentials and personal
client data out of these records. This is project tracking, not a public activity feed.

## Inspect exclusions and publication preferences

Inspect the working tree, branch, remotes, tracking branch, existing ignore rules
and supplied project context. Preserve existing work. Redact any credentials in
remote URLs before showing them. If repository/exclusion/publishing choices were
already supplied, reuse them instead of asking again.

When choices are missing, bundle a concise onboarding question such as:

> Which repository should hold this client project, and should I keep changes
> local, commit them, or also push them? You can give an existing repository URL,
> or request a new one with its owner, name and private/public visibility.
> I will exclude generated files and credentials automatically. Are there any
> extra folders—such as original design exports or private client documents—that
> you want kept out of Git?

Show actual candidate paths discovered in the project where possible. Do not ask
the client to judge every dependency file or type .gitignore patterns themselves.
Record the destination, branch, publication scope and extra exclusions in
PROJECT-BRIEF.md. Ask for private/public visibility only if creating a repository;
do not change an existing repository's visibility as an incidental setup step.

Only after the required identity/destination choice above is recorded may local
setup/design work continue while optional exclusion or publication answers are pending.
Unanswered questions do not authorize publication. Keep unreviewed private inputs
unstaged. If the client chooses local-only work, finish the website without
repeatedly suggesting pushes. If pushing to a specified repo was already authorized,
proceed with routine pushes within that scope without another confirmation loop.

## Apply sensible exclusions automatically

The supplied .gitignore excludes dependency installs, caches/local WordPress,
local credentials/configuration, uploads, logs, release ZIP output, downloaded
reference trees, Python caches and original design-reference inputs. Dependency
and cache patterns also cover nested custom-theme builds.

Add the client's extra exclusions yourself, using narrow path rules. Ignore
exports/backups and private inputs at their actual locations; do not blanket-ignore
all images, fonts, CSS, SQL or JSON because those extensions can contain required
source or assets. Do not delete excluded files. A local-only preference can use
.git/info/exclude when it should not become a shared project rule.

Keep templates, plugin code, package manifests/lockfiles, required production CSS,
licensed final fonts/images and their notices in the deliverable. A theme's dist/
may contain required runtime assets even though the repository-root dist/ contains
optional release archives. Inspect the active build before adding broad rules.
The ignored design-reference/ folder is input material: approved final assets must
be integrated into the tracked theme or an explicitly documented media workflow.

.gitignore does not remove an already tracked file. Identify those cases and explain
the specific change before removing a tracked path from the index. Preserve the
working copy and unrelated work. If credentials were committed, adding an ignore
rule does not remove them from history; report that actual exposure without
printing the secret and address credential rotation/history work within authorization.

## Connect the correct repository

An ordinary clone inherits TrekPress as origin. Do not assume a new client's
website should be pushed back there. After the client supplies a destination,
inspect it for existing history and connect it deliberately; retain an upstream
reference if useful. Do not delete .git, reset history, force-push or overwrite
remote commits as a shortcut to project setup.

Creating a new remote repository requires that request, the intended owner/name,
visibility and an available authenticated tool. Use the client's existing access;
do not request tokens in committed files. If remote creation/authentication is
unavailable, finish the local project and state the exact remaining connection step.
Repository creation alone is not permission to publish every local file.

## Save checkpoints without changing publication scope

Follow SESSION-CONTINUITY.md during multi-session work. Keep progress and handoff
files saved with source at meaningful milestones. If commits are authorized,
include reviewed checkpoint records in coherent commits; push only within the
established authorization. Otherwise retain local files and clearly report
uncommitted/unpushed state. Do not auto-stash/reset/clean to hide unfinished edits.
Verify the active custom theme/plugin source is preserved outside ignored runtime
folders. Git does not include ignored WordPress databases/uploads; preserve and
verify private data/media checkpoints separately when relevant. Record only their
locations/status in shared notes, never their contents or credentials.

## Before committing or pushing

Inspect git status, the staged file list and the staged diff. Stage intended files;
do not blindly add the whole working directory before reviewing new client inputs.
Check that secrets, database dumps, private references, dependencies and caches are
absent, and that required assets/build output are present. Use git check-ignore
with representative paths to verify exclusions and necessary inclusion exceptions.
Avoid printing suspected secret values during inspection.

For an authorized push, verify fetch/push URLs, destination owner/repository and
branch against the agreed project. Fetch and account for existing remote changes;
resolve routine conflicts without discarding unrelated work. Do not request another
approval merely because a normal push is the next step of an already authorized task.

Return the actual commit hash, branch and push status. A local commit is not a
successful push, and pushing source is not deploying the website. Record the
final repository and any remaining Git setup in the client handover.
For requested staging/live Git deployment, follow LAUNCH.md. Confirm the host's
release mapping and authorization, test staging, preserve persistent data/config
and verify the actual deployed site separately from Git/CI results. Do not assume
the existing checks workflow deploys code or that later pushes should import a database.
