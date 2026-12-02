# AI project workflow

The README is the user entrypoint. This document is the executable working
contract for an agent implementing a project from a description or supplied design.
Start with `.agents/skills/trekpress-project/SKILL.md`.
Use AGENT-COMPATIBILITY.md for supported entrypoints and capability checks. Native
skill discovery is optional; read the relevant files directly with the current
agent's tools. No specific model SDK or MCP server is required.
The agent also maintains PROJECT-PROGRESS.md, applies PERFORMANCE.md automatically,
and follows DESIGN-INTEGRATION.md's section review workflow for supplied designs.

## 1. Turn the request into the project brief

Populate PROJECT-BRIEF.md from the conversation. Distinguish supplied facts,
visual preferences, required pages, integrations and unknowns. Proceed with useful
work when a missing optional asset does not block implementation. Keep placeholders
visibly identified; user review is still needed for factual content.
Record the reference source/viewports, actual section inventory and review mode.
Supplied designs default to section review: compare and fix each section before
presenting it to the client and waiting for approval of the next dependent section.
An explicit autonomous-delivery request overrides that wait while retaining
self-checks and progress updates. Users do not need to repeat either preference.

Inspect Git status/remotes and apply GIT-WORKFLOW.md. Ask once about additional
local-only files and the client's repository/commit/push preference if not supplied.
Explain the proposed exclusions; the user does not have to edit .gitignore or
write Git commands. Record answers in the brief and continue local website work
while Git choices are pending. Never infer a client push destination from the
framework clone's origin, and never ask again for authorization already established.

## 2. Provision local WordPress

```sh
npm run setup -- --name "The supplied company name"
# For a requested demonstration with one synthetic trek:
npm run setup -- --demo
npm run start
```

Setup downloads a checksum-verified WP-CLI build, downloads WordPress, adds the
pinned WordPress SQLite Database Integration plugin, generates local configuration,
installs the database and administrator, links the two custom packages, activates
the framework, wires blank core pages/menus and installs/builds npm dependencies.
No manual database server, plugin activation or booking shortcode placement is needed.
SQLite is for this isolated preview. Production still uses the host's supported
WordPress database and deployment process.

Prerequisites: PHP 8+ (pdo_sqlite, sqlite3, mbstring, openssl, Phar), Node 20+, npm,
Python 3.9+, directory symlink support, and network access for first setup. Git is
needed for cloning/version control. On Windows, directory symlinks may require
Developer Mode. Check prerequisites and return the actual missing component if blocked.
Do not promise that every operating system already has these installed.

The site lives at `.cache/local/wordpress/`; its database is outside the web root
at `.cache/local/database/`. Random admin credentials are in `.cache/local/site.json`
with restricted permissions where supported. Everything under `.cache/` is ignored.
A local mu-plugin intercepts email, so preview booking tests send no real email.

Setup reruns preserve the database, credentials and existing page content. A managed
site marker prevents treating an unrelated preexisting WordPress folder as a new
project. Downloads use temporary files and checksums. A failed setup can be rerun.
A rerun resumes setup; it is not a factory reset. To choose another port:

```sh
npm run setup -- --port 8091
npm run start
```

Stop a running preview before changing its port. The server binds only to 127.0.0.1.
It stays attached to its terminal and stops with Ctrl+C. Use the agent's persistent
process facility, or tell the user the exact start command if one is unavailable.

## 3. Implement and populate

Read docs/CUSTOMIZATION.md and docs/CONTENT-MODEL.md. Use the theme for presentation
and the plugin for persistent content and business logic. Populate the actual
WordPress site with user-supplied content using WordPress APIs. The bootstrap
alone provides a default shell; the AI agent must implement the requested design.
Resolve required licensed local fonts and source-driven CSS builds before fine
layout matching. For a supplied design, build and review header, hero and each
reference section in order. Use real screenshots and track mismatches/decisions;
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
```

The last command targets the default TrekPress theme. Adapt theme-specific
assertions for a supplied custom theme. Test changed templates and workflows in
WordPress, then check mobile/desktop, navigation, missing content, booking errors
and successful pending requests with synthetic travelers. Follow QA-CHECKLIST.md.
Do not claim checks that the environment could not run.
Recheck the assembled page and approved sections affected by shared style changes.
Record actual font/CSS/image loading and comparable performance evidence; a local
lab score is not a production performance guarantee.

Return working URLs, local login location, implemented features and actual checks.
For publishing, obtain the user's target and appropriate credentials, use staging,
remove sample content, use a real production database and verify real email delivery.
The local preview does not automatically deploy or configure domains/payments.
For authorized source publication, review the staged diff and file list, verify
the destination and branch, then report the actual commit/push result. Git
publication and website hosting deployment are separate actions.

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
[WordPress SQLite Database Integration](https://wordpress.org/plugins/sqlite-database-integration/).
The SQLite integration is a feature plugin used here for local testing.
