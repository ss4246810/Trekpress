# Work in a separate WordPress project folder

New client sites use an independent WordPress root and Git repository inside the
TrekPress workspace. The client repository receives this site's files, not the
outer starter, agent skills, references or development history.

```text
TrekPress/                            Framework workspace; keep its own remote
├── AGENTS.md, .agents/, docs/        Agent instructions and development tools
├── PROJECT-BRIEF.md
├── PROJECT-PROGRESS.md
├── SESSION-HANDOFF.md
├── scripts/, package.json
├── .cache/projects/hikingtrek/       Private local state, database/tools/backups
└── projects/                        Ignored by the outer framework Git repo
    └── hikingtrek/                   Real local site AND independent client repo
        ├── .git/                    Own history and client destination
        ├── .gitignore
        ├── README.md                Project-specific manual hosting instructions
        ├── index.php, other WP files
        ├── wp-admin/
        ├── wp-includes/
        ├── wp-content/
        │   ├── plugins/
        │   └── themes/hikingtrek/    Create/integrate the actual client theme here
        └── wp-config.php            Local credentials; ignored, never pushed
```

Core and the starter theme/plugin are copied into the project. Local WordPress
runs these real project files. Edit the actual theme/plugin under projects/<slug>/;
do not implement a client site in the outer framework packages or a hidden cache.
Do not link project source back to the framework: independent files let the client
clone run on another machine/host without your development workspace.

## 1. Record the project and repository

Follow GIT-WORKFLOW.md's startup checkpoint. Choose a lowercase project slug such
as hikingtrek and record the client URL/branch or explicit local-only choice.
The outer TrekPress repo remains framework provenance. Never point its origin at
the client output or push its history as the website. All client Git operations
use `git -C projects/<slug> ...` or project:publish below. Keep AI/progress records
outside the site and back them up privately for cross-machine/agent continuity.

## 2. Connect an actual local database

Inspect available MySQL/MariaDB and authorized access. Ask for only missing local
access, or ask the user to create a dedicated empty database/account. If an
available authorized account can create the database, the agent can do it with
--create-database. This creates the named missing database, not a server/account;
it never guesses passwords or takes over another project's populated database.

Supply through the private process environment, not chat/committed files:
TREKPRESS_DB_NAME, TREKPRESS_DB_USER, TREKPRESS_DB_PASSWORD and optional
TREKPRESS_DB_HOST (localhost, hostname:port or localhost:/socket/path).

```sh
# With authorized database credentials already in the environment:
npm run setup -- --project hikingtrek --name "My Trekking Company" --repo https://github.com/OWNER/PROJECT.git --database mysql --create-database
```

Omit --create-database when the dedicated database already exists or the account
cannot create databases. Connection/ownership failures stop setup and must be
reported; ask for the specific missing access. If SQLite is deliberately chosen
for local development, use `--database sqlite` explicitly. New project mode does
not silently choose it when no MySQL access was supplied. These are real persistent
WordPress databases; credentials/state stay in .cache/projects/<slug>/site.json.

The script downloads full WordPress core, copies the framework packages, installs
and configures the local site, creates its own Git repo and records its destination.
It does not copy the outer framework into that repo. It can resume failed setup;
reruns preserve project source edits, content, credentials and the active theme.
A preexisting unowned project directory or a changed destination is refused.
Client delivery uses main; --branch accepts only main. Use --port for another preview.

## 3. Build and preview this site

```sh
npm run start -- --project hikingtrek
npm run project:build -- --project hikingtrek
npm run project:check -- --project hikingtrek --lint
```

The builder compiles each project's Tailwind assets/src/app.css to its own
assets/css/app.css using the outer workspace's installed CLI. For a supplied theme
with another build system, inspect/run that actual build too. Keep developer tools
in the outer workspace; required runtime assets stay in the project. Never use an
outer default-theme build as proof the active client theme was rebuilt.

Use the project's WP-CLI for page creation, template assignment, content and tests:

```sh
php .cache/projects/hikingtrek/tools/wp-cli.phar --path=projects/hikingtrek post list --post_type=trek
TREKPRESS_TESTS=1 php .cache/projects/hikingtrek/tools/wp-cli.phar --path=projects/hikingtrek eval-file tests/wordpress.php
python3 tests/local_preview.py --project hikingtrek --editing
```

The default integration assertions target the starter theme; adapt them for an
actual custom theme. Build the real sections and missing backend, verify saved
admin edits and client reviews as before. Setup alone is not a finished design.

## 4. Publish only the project after each section/fix

Review `git -C projects/hikingtrek status` and its diff. Run relevant feature tests,
project build and project:check. Then:

```sh
npm run project:publish -- --project hikingtrek --message "Complete header and verify editable navigation"
```

This command validates the independent repo, recorded destination/current branch,
required runtime and publishable paths, lints project PHP, stages the site's
reviewed files, commits changes and pushes only that Git root. It verifies the
checkpoint exists on the remote branch. Failed pushes return an error and leave
the commit local; the agent must report it and request missing access immediately.
No force push or parent/framework repository fallback is used.

The path validator rejects framework instructions, references, root development
files, private config/state, local-only SQLite/mail components and source symlinks.
It is a structural check, not a guarantee that arbitrary file contents contain no
secrets or private client data. Review actual source/assets and run feature tests
before publication. Untested/unfinished work is not a production-ready release.

Core, active theme/plugins, compiled assets and project README go to Git. Database,
config and uploads remain private/local, with separate consistent backups and
migration instructions. Complete the project's README with actual theme/plugin
slugs, tested runtime/version, table prefix, release and manual installation steps.
For initial migrated data the managed table prefix is tp_; do not accidentally use
the sample config's default wp_ prefix against that database.

## Existing projects and repositories

The old .cache/local/wordpress mode remains supported for existing projects and
framework regression tests; `npm run setup` without --project still uses it.
Do not replace a working old project with a fresh installation just to adopt this
layout. Back up source/database/media and migrate deliberately, preserving records,
approvals, custom builds and project-specific tests. Copy the intended source as
real files, reconnect the existing database/config carefully, verify the site and
only then change its development path. No automatic legacy migration is provided.

Deliver the real website on main, including migrated projects. Fetch and inspect
remote main before changing branches. If main is absent, publish the verified
runtime checkpoint as main. If main already exists, preserve it and integrate the
runtime changes on top of its history, removing framework files from the delivery
tree only after preserving their source separately. Resolve conflicts deliberately;
never replace unrelated work or force-push. Retain old branches for recovery.
Update the project's private site.json branch field to main only after the local
branch is reconciled, then verify the published commit on remote main. If branch
protection requires a PR, report delivery as pending until merged into main.
Use main for hosting; align the remote default branch when authorized and supported.
Complete migration/test evidence before calling it done.

## Manual hosting

The user connects this client repo to cPanel/Plesk/another WordPress host using
LAUNCH.md. The repo now contains full WordPress runtime files at its root. Keep .git
outside public serving, configure production credentials privately, and migrate
initial database/media separately. Do not deploy local configuration/mail/SQLite
components or overwrite live bookings/uploads on future code pulls. The AI does
not need hosting credentials during development. A local production build and
successful Git push do not prove production hosting/email is already configured.
