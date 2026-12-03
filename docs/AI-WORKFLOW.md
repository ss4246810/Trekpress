# AI project workflow

The README is the user entrypoint. This document is the executable working
contract for an agent implementing a project from a description or supplied design.
Start with `.agents/skills/trekpress-project/SKILL.md`.
Use AGENT-COMPATIBILITY.md for supported entrypoints and capability checks. Native
skill discovery is optional; read the relevant files directly with the current
agent's tools. No specific model SDK or MCP server is required.
The agent also maintains PROJECT-PROGRESS.md, applies PERFORMANCE.md automatically,
and follows CLIENT-EDITING.md for editable sections and reviews in both build paths.
Supplied designs also use DESIGN-INTEGRATION.md for visual matching.
Read SESSION-HANDOFF.md and SESSION-CONTINUITY.md on entry. If work already exists,
verify it and resume the recorded next action instead of starting a fresh build.
Keep checkpoints during work so a new chat/agent does not depend on conversation memory.

## 0. Confirm the project and history destination

Before implementation, inspect the existing brief/progress records and Git state.
For resumed work compare the latest handoff with actual code, dirty files,
database/media and runtime; preserve existing decisions and pending section reviews.
Reuse the established project and repository for subsequent work in the same
project. If unidentified, ask for the project name and existing repository URL,
requested new owner/name/visibility, or explicit local-only choice; wait for the
answer before setup, installs, site changes or coding. Read-only discovery can
continue. Record the answer/source in PROJECT-BRIEF.md and start/update the task
record in PROJECT-PROGRESS.md. See GIT-WORKFLOW.md for the exact checkpoint.
Do not ask again for known details or infer a client destination from the clone.

## 1. Turn the request into the project brief

Populate PROJECT-BRIEF.md from the conversation. Distinguish supplied facts,
visual preferences, required pages, integrations and unknowns. Proceed with useful
work when a missing optional asset does not block implementation. Keep placeholders
visibly identified; user review is still needed for factual content.
Record the reference source/viewports, actual section inventory and review mode.
Both new builds and supplied designs default to section review: complete the
section and its editable admin controls, verify saved edits, compare and fix it before
presenting it to the client and waiting for approval of the next dependent section.
An explicit autonomous-delivery request overrides that wait while retaining
self-checks and progress updates. Users do not need to repeat either preference.

Inspect Git status/remotes and apply GIT-WORKFLOW.md. Ask once about additional
local-only files and the client's repository/commit/push preference if not supplied.
Explain the proposed exclusions; the user does not have to edit .gitignore or
write Git commands. Record answers in the brief; after the required startup
checkpoint, continue local work while optional exclusion/publication choices are
pending. Never infer a client push destination from the
framework clone's origin, and never ask again for authorization already established.

## 2. Provision local WordPress

For an existing checkpoint, verify the recorded environment first. A new session
does not require a new installation. Run setup only when actually provisioning or
resuming setup, preserving existing data and custom themes. Restore missing
required data/assets through SESSION-CONTINUITY.md rather than seeding a replacement.

```sh
npm run setup -- --name "The supplied company name"
# For a requested demonstration with one synthetic trek:
npm run setup -- --demo
npm run start
```

Inspect the target environment first. An existing WordPress installation keeps
its configured MySQL/MariaDB database; use the existing-site route below. For a
new local project, prefer a usable authorized MySQL/MariaDB service. A client binary
or installed server alone is not proof of access: verify connection and permissions.
Provision a dedicated empty database and project user using available authorized
tools, or request only the missing access. Do not choose another project's database.
When no usable MySQL is available, use SQLite and record that choice in the brief.

The bootstrap accepts `--database auto|mysql|sqlite`. On first setup, `auto` uses
MySQL when TREKPRESS_DB_* settings are supplied; otherwise it uses SQLite. Service
discovery and provisioning are agent responsibilities, not guessed by the script.
Provide these environment variables through the environment's secure mechanism:

| Variable | Value |
| --- | --- |
| `TREKPRESS_DB_NAME` | Dedicated existing empty project database |
| `TREKPRESS_DB_USER` | User with access to that database |
| `TREKPRESS_DB_PASSWORD` | Required; empty only for an intentionally passwordless account |
| `TREKPRESS_DB_HOST` | Optional; defaults to `localhost`; supports `hostname:port` or `localhost:/socket/path` |

With credentials already supplied in the process environment:

```sh
npm run setup -- --database mysql --name "The supplied company name"
```

Never put actual passwords in prompts, tracked files, command arguments or shell
history. The setup does not create the MySQL database/user. It verifies access and
claims an empty database with a `trekpress_local_owner` token table; later runs
accept only the same project's token. Unrelated nonempty databases are refused. Failed supplied MySQL
settings stop setup rather than silently falling back to SQLite. Correct them and
rerun. Passwords are kept only in ignored restricted local state/config files.
Do not change services or credentials of unrelated projects.

Setup downloads a checksum-verified WP-CLI build and WordPress, generates local
configuration, installs WordPress tables and an administrator, links the custom
packages, activates the framework, configures blank core pages/menus and builds
npm dependencies. The pinned SQLite integration is installed only for SQLite;
MySQL uses WordPress's normal database driver. For a preview without a MySQL service:

```sh
npm run setup -- --database sqlite
```

Prerequisites: PHP 8+ with mbstring, openssl and Phar, plus mysqli for MySQL or
pdo_sqlite and sqlite3 for SQLite; Node 20+, npm, Python 3.9+, directory symlink
support and network access for first setup. Git is needed for version control.
On Windows, symlinks may require Developer Mode. Report actual missing components.

The site lives at `.cache/local/wordpress/`. SQLite data lives outside its web root
in `.cache/local/database/`; MySQL data lives in the selected database service.
Random admin credentials and the retained database choice/settings live in
`.cache/local/site.json`, with restricted permissions where supported.
Everything under `.cache/` is ignored. Record only nonsecret database context in
the project brief. Never commit credentials or database dumps.
A local mu-plugin intercepts email, so preview booking tests send no real email.

Setup reruns preserve the database, credentials and existing page content. A managed
site marker prevents treating an unrelated preexisting WordPress folder as a new
project. Downloads use temporary files and checksums. A failed setup can be rerun.
A rerun resumes setup; it is not a factory reset. Reruns preserve the chosen
database even when no environment variables are supplied again. Changing the
engine or connection destination requires a separate backed-up migration; setup
refuses to switch an existing preview. Older SQLite previews remain SQLite.
To choose another port:

```sh
npm run setup -- --port 8091
npm run start
```

Stop a running preview before changing its port. The server binds only to 127.0.0.1.
It stays attached to its terminal and stops with Ctrl+C. Use the agent's persistent
process facility, or tell the user the exact start command if one is unavailable.

## 3. Implement and populate

Read docs/PAGE-TEMPLATES.md. Give each designed editorial page a dedicated entry
file, create/reuse its WordPress Page, assign the actual template and configure
navigation. Record the page/URL/file/template-name map in PROJECT-PROGRESS.md.
Verify editor discovery, saved assignment and the public route, including special
homepage/posts/CPT rules. Explain exact page creation/template-selection/save
steps in ADMIN-GUIDE.md and page review updates; automate setup unless manual
setup was requested or access is unavailable. Do not create duplicate pages.

Read docs/CLIENT-EDITING.md, docs/CUSTOMIZATION.md and docs/CONTENT-MODEL.md.
Read docs/BACKEND-DECISIONS.md for every missing backend feature. Choose the model
and code owner from the actual requirement; extend the starter or add a genuinely
needed CPT/plugin/integration instead of leaving the backend incomplete. Record
the choice, reason and per-feature acceptance tests in PROJECT-PROGRESS.md.
Inventory existing editors/plugins and map each section to real editable fields.
Extend the existing system for missing controls; install a plugin only for a concrete
gap after checking its current official documentation and compatibility. Maintain
ADMIN-GUIDE.md with actual paths, field labels, save actions and staff access.
Use the theme for presentation and the plugin for persistent content and business logic. Populate the actual
WordPress site with user-supplied content using WordPress APIs. The bootstrap
alone provides a default shell; the AI agent must implement the requested design.
Resolve required licensed local fonts and source-driven CSS builds before fine
layout matching. For either build path, complete and review the header, hero,
each actual planned section and footer in order. Verify admin saves and public
output for each before review. Explain its editing path and save action alongside
every section preview. For supplied designs, compare with the actual reference.
Use real screenshots and track mismatches/decisions;
do not replace the reference with a generic travel layout. For a concept without
a supplied reference, build from the brief and describe the result as a new design.

Local WordPress administration is available without a global WP-CLI installation:

```sh
php .cache/local/tools/wp-cli.phar --path=.cache/local/wordpress post list --post_type=trek
php .cache/local/tools/wp-cli.phar --path=.cache/local/wordpress eval-file /path/to/a/project-import.php
```

Write substantial import/update logic as a PHP file using WordPress APIs. Use
repeatable identifiers, check WP_Error and update only intended records. Keep
private imports and any personal records under .cache/, never in committed fixtures.
Installing a custom theme should preserve its identity and source; see the design guide.

## 4. Validate and deliver the preview

```sh
npm run build
npm run check
npm test
TREKPRESS_TESTS=1 php .cache/local/tools/wp-cli.phar --path=.cache/local/wordpress eval-file tests/wordpress.php
TREKPRESS_TESTS=1 php .cache/local/tools/wp-cli.phar --path=.cache/local/wordpress eval-file tests/admin-editing.php
```

The integration commands target the default TrekPress theme. Adapt theme-specific
assertions for a supplied custom theme. Test changed templates and workflows in
WordPress, then check mobile/desktop, navigation, missing content, booking errors
and successful pending requests with synthetic travelers. Follow QA-CHECKLIST.md.
Do not claim checks that the environment could not run.
Test every implemented dynamic feature against its acceptance cases using
BACKEND-DECISIONS.md, including relevant persistence, validation, relationships,
staff/anonymous access, rendered states, queries and lifecycle behavior. Add focused
automated tests for new logic/endpoints/migrations and wire them into the project's
test commands or CI. Existing baseline tests do not cover features added later.
Record expected/observed results and evidence; unresolved or untested features
remain incomplete and must be reported before a section is called finished.
Recheck the assembled page and approved sections affected by shared style changes.
Record actual font/CSS/image loading and comparable performance evidence; a local
lab score is not a production performance guarantee.

Return working URLs, local login location, implemented features, ADMIN-GUIDE.md
and actual checks including saved-edit verification. Complete a role-appropriate
editing walkthrough; list any content still needing developer changes as unfinished.
Before stopping or switching agents, update SESSION-HANDOFF.md and progress/task
records, save source and relevant private database/media state, and report actual
local/commit/push/backup status with the next action. Checkpoint unfinished work
honestly; a session boundary does not turn an incomplete feature into a delivery.
Default delivery: commit and push each completed section and verified fix to the
supplied client repo as specified in GIT-WORKFLOW.md. Supplying the project-output
URL authorizes normal source pushes unless explicitly restricted. Report actual
commit/branch/push outcomes and immediately request missing private-repo access
when blocked; never silently finish with unpushed work.

Finish with tested source, compiled runtime assets, admin/editing guides and manual
hosting instructions from LAUNCH.md in the README/handover. The user connects Git
to cPanel/Plesk/another host and deploys. Do not request hosting access, wait for
staging, configure DNS or add deployment automation during ordinary development.
Document database/media migration separately and report any unverified production
requirements. Git publication is delivery of code, not a claim the website is live.
Keep SESSION-HANDOFF.md/progress records current and report all remaining gaps.

## An existing WordPress installation
If the user already has a site, inspect it first. Do not run the local bootstrap
against it; the bootstrap has no arbitrary target-path option. Use the existing
reversible installer when the two package destinations are absent:

```sh
python3 scripts/install.py --path /absolute/path/to/wordpress --link
```

Then use that site's WP-CLI to activate TrekPress Core and the intended theme,
configure only requested pages/menus, and implement the design. Existing package
directories are deliberately not overwritten. Existing content models need an
explicit migration plan. Back up and use staging for authorized live-site changes.

## Tool provenance

WP-CLI is downloaded from a pinned commit of its official build repository and
verified with SHA-512. SQLite Database Integration 3.1.3 is downloaded from
WordPress.org and verified with SHA-256. Their URLs/checksums are in scripts/setup.py.
A newly created site downloads the then-current WordPress release; reruns do not
upgrade an installed core. Maintain those pins deliberately when updating tools.

Official references: [WP-CLI installation](https://make.wordpress.org/cli/handbook/guides/installing/),
[WordPress database configuration](https://developer.wordpress.org/advanced-administration/wordpress/wp-config/),
[WordPress SQLite Database Integration](https://wordpress.org/plugins/sqlite-database-integration/).
The SQLite integration is a feature plugin used here for local testing.
