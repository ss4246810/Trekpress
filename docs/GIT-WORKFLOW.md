# Git onboarding and file exclusions

Apply this when building a client website from TrekPress. The agent handles the
Git commands and ignore patterns; the client supplies project-specific choices.
For framework maintenance, retain the existing remote and established authorization.

## Publish from the independent WordPress folder

For new projects follow PROJECT-WORKSPACE.md. The outer framework clone keeps its
own history/tools/instructions and ignores projects/. The actual WordPress site
and client Git repository are projects/<slug>/; use git -C projects/<slug> or
project:publish for every client commit/push. Never reconfigure/publish the outer
framework root as the client's site. Source edits, full WordPress core and compiled
assets live in the inner repo; AI/brief/progress/handoff records stay outside it.
Legacy framework-filled client repositories need a backed-up migration and a new
runtime branch rather than force-overwriting old history.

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

When the user supplies a repository URL as this project's output destination,
that authorizes normal project-source commits and pushes there, including a private
repository. Do not leave publication permission pending or ask for redundant push
approval. A request to create the project's repository likewise includes normal
source delivery once created. An explicit local-only/no-commit/no-push restriction
overrides this default. A URL supplied only as a source/design reference is not
an output destination; clarify its role only if genuinely ambiguous.
On resume, correct stale agent-written "push permission pending" notes when a
client destination was already supplied and no explicit user restriction exists.
Do not preserve an earlier agent's assumed local-only mode as if the user chose it.
Bundle extra exclusions when practical, but do not make the client repeat known
answers. Record project identity, destination choice,
branch (when known), when/how it was established and publication preference in
PROJECT-BRIEF.md. If creating/connecting the requested remote lacks authentication,
record the intended destination and report the actual access error immediately.
Ask for the specific missing access through a private login mechanism; do not
silently proceed as if delivery were local-only. Local implementation may continue
while access is resolved, with all unpushed commits clearly recorded.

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

> I will commit and push each completed section or verified fix to the project
> repository you supplied. Generated files and credentials stay out of Git. Are there any
> extra folders—such as original design exports or private client documents—that
> you want kept out of Git?

Show actual candidate paths discovered in the project where possible. Do not ask
the client to judge every dependency file or type .gitignore patterns themselves.
Record the destination, branch, publication scope and extra exclusions in
PROJECT-BRIEF.md. Ask for private/public visibility only if creating a repository;
do not change an existing repository's visibility as an incidental setup step.

Only after the required identity/destination choice above is recorded may local
setup/design work continue while optional exclusion answers are pending.
The supplied project destination establishes normal source push authorization;
do not wait for another publication preference answer. Keep unreviewed private inputs
unstaged. If the client chooses local-only work, finish the website without
repeatedly suggesting pushes. If pushing to a specified repo was already authorized,
proceed with routine pushes within that scope without another confirmation loop.

## Commit and push each completed section and verified fix

Publish the real client website on main. Do not choose an agent-named or temporary
branch as the delivery destination. For existing non-main projects, inspect remote
main, preserve all work, reconcile its history without force-pushing, and update
the independent repository and private branch record to main. See
PROJECT-WORKSPACE.md for migration. Follow branch protections/PR requirements;
a temporary branch push is not final delivery until its changes reach main.

Check repository access early using existing credentials and read-only remote
inspection. Do not wait until the end of the project to discover an inaccessible
private repository. URL possession is authorization for this workflow, not proof
that authentication/write access works. Try the intended push when a checkpoint
is ready and verify its actual outcome.

After every completed/self-checked section, verified bug/error fix, and meaningful
finished backend feature: run the relevant build/checks/tests, review source and
new/untracked files, stage the intended files, commit with a descriptive message,
and push to the established client remote/branch. Include the actual custom theme,
new plugin/template files, required compiled assets and project hosting README. Keep development test harnesses outside the runtime folder. Update progress/handoff separately in the outer
workspace/private backup, never include those agent records in the runtime repo; do not stage only already-tracked files and leave the new theme behind.
Do not make an empty commit when nothing changed. Interrupted/unfinished work can
use a clearly identified checkpoint commit; never label its feature complete.

Push a completed section before presenting its client-review checkpoint; approval
of its appearance remains separate. Do not wait for a final whole-site delivery
or a repeated "please push" prompt. Source checkpoints do not trigger hosting:
the default hosting workflow is user-controlled manual pull/deployment.

Verify the push tool succeeded and the remote branch contains the checkpoint commit
(compare refs or fetch/check ancestry if the remote advanced). Report section/fix,
actual checks, commit hash, branch and pushed/blocked status in each checkpoint
update. Record the result in the task/handoff history without inventing a future
commit's own hash. A local commit or an attempted push is not successful delivery.

For example: "Hero complete; saved edits and responsive checks passed. Commit
[actual hash], branch [actual branch], push verified to [client repo]. Review at
[preview]; edit it in [actual admin path]." For failure, replace the push claim
with the real blocked status and the specific access/correction request.

If authentication, URL, permissions, network, branch protection or remote history
blocks publication, report the specific redacted error and ask for the exact missing
login/access/correction immediately. Use supported branch/PR workflows rather than
bypassing protections; state the actual delivered branch and any pending merge.
Never force-push, change visibility, publish private data or substitute framework
upstream to get around a failure. Keep local work safe, track the unpushed queue
and retry after the blocker changes; do not keep asking the same unanswered question.
At final handover verify all intended checkpoints are pushed or prominently report
what remains unpushed and why. Do not silently finish an unpushed client project.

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

The outer clone inherits TrekPress as origin and keeps it for provenance. Create
the separate client origin only in projects/<slug>/. Never push a client website
or its local planning records back to framework upstream. After the client supplies a destination,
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
commit reviewed runtime source in the inner repo and save agent records separately; push only within the
established authorization. Otherwise retain local files and clearly report
uncommitted/unpushed state. Do not auto-stash/reset/clean to hide unfinished edits.
Verify active custom theme/plugin source is real project-owned files under
projects/<slug>, tracked by its own Git repo rather than ignored by that repo. Git does not include ignored WordPress databases/uploads; preserve and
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
Default delivery ends with the tested project pushed to GitHub and manual hosting
instructions from LAUNCH.md. The user connects cPanel/Plesk/another host. Do not
request hosting access or configure deployment during ordinary development.
