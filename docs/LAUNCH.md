# Go live with AI and Git

Use this when the user requests staging, production launch or Git-based deployment.
The repo supplies WordPress packages and project workflows, not a provisioned host
or universal deployment integration. The agent completes preparation and testing
with available tools, reuses supplied decisions/access, and reports concrete gaps.

## 1. Establish the target and scope

Read AGENTS.md, PROJECT-BRIEF.md, SESSION-HANDOFF.md and the actual project code.
Confirm the client repository/branch, active theme and required project plugins,
hosting account/server, staging and production URLs, intended domain and available
access. Inspect the host's current official documentation and runtime/database/
deployment capabilities. Reuse known values; ask only for missing choices/access.
Never publish client code to framework upstream because the clone inherited it.

Use hosting that actually runs WordPress with supported PHP, a production
MySQL/MariaDB database and HTTPS. GitHub stores source; GitHub Pages serves static
sites and does not run this PHP/WordPress backend. A PHP development server and
the ignored local preview are not production hosting. Do not purchase a domain,
plan or paid integration without that decision/authorization. Obtain secrets
through the environment's private mechanism, not committed files or public chat.

Record the target, branch, deployment method, access locations without values,
backup owner and launch/update authorization in the brief. Git push permission
does not itself authorize changing a production site or DNS. If production launch
is not yet authorized, prepare a concrete staging release and verification first,
then ask for the specific cutover. Do not repeat approval already given for the
same target and action. Existing live sites require inspection and a preserved
backup before changes; do not overwrite them with the local preview.

## 2. Prepare a reproducible source release

Review source/diffs, .gitignore and required assets. Run the active theme's actual
production build, repository checks, regression tests and relevant real WordPress/
browser tests. Include compiled CSS, required fonts/images/notices, lockfiles and
runtime dependencies in the deployable packages. Include the actual custom theme,
not just the optional default TrekPress theme. Record the source commit and results.

Keep credentials, .git, node_modules/dev tools, .cache, private references, database
dumps and local wp-config.php out of the public release. Production configuration,
WordPress core, media and database are managed by the host/deployment plan. Do not
point the web root at this entire starter repository; its root is not WordPress.

This repo's .github/workflows/checks.yml validates builds/tests; it is **not** a
configured production deployment workflow. Do not claim automatic deployment just
because CI passes or a commit was pushed.

## 3. Connect Git to the host

Prefer the host's supported native Git/release integration when it meets the
project's needs. Otherwise configure an appropriate CI-to-host SSH/SFTP or existing
deployment system. Inspect current provider/tool documentation before configuring
it; do not invent provider settings or install an unrelated hosting stack.

Map only the required packages into the host's installed WordPress, for example:

| Source | Host destination |
| --- | --- |
| wp-content/plugins/trekking-platform-core/ | WordPress wp-content/plugins/trekking-platform-core/ |
| wp-content/themes/ACTUAL-ACTIVE-THEME/ | WordPress wp-content/themes/ACTUAL-ACTIVE-THEME/ |
| Required project plugins/child theme/runtime assets | Their inspected WordPress destinations |

Use restricted deployment access and verified server identity; keep keys/tokens
in private host/CI secrets. Configure the agreed branch/environment trigger and
test the mapping on staging. Build before delivery or use the host's supported
build stage; never ship a browser Tailwind compiler. Preserve host config, uploads,
unrelated plugins/themes and persistent directories. Do not use whole-site delete
syncs or deploy local symlinks pointing to a developer machine.

For automatic updates, run checks before deployment, serialize deployments to the
same environment and use the agreed production approval/authorization policy.
Protect deployment secrets from untrusted pull-request code. Record a manual
recovery path if the host lacks native Git automation. A config file alone is not
a verified deployment: test one actual staging release and observe its result.

## 4. Migrate initial content and media separately

Source deployment does not transfer pages, treks, menus, template assignments,
settings, users or media. Follow SESSION-CONTINUITY.md for a consistent private
backup and test restoration into staging. Preserve record/attachment relationships
and serialized settings. Use WordPress-aware URL migration, such as a scoped,
dry-run-first WP-CLI search-replace, instead of blind SQL/text replacements.
Inspect site-specific plugin tables/options and verify the migration's scope.

If local data uses SQLite and the host uses MySQL/MariaDB, choose and test a
compatible migration/conversion process on staging. Do not import a raw SQLite
dump as MySQL, copy the SQLite database drop-in into production, or claim the
local bootstrap performs cross-engine migration. A WordPress content export alone
may omit settings, plugin tables and other required state; verify the full result.

Provision the correct production config/salts and credentials privately. Do not
copy the local email-intercept mu-plugin, local admin credentials/debug settings,
test accounts, demo data or localhost URLs. Configure real mail and verify delivery
to controlled inboxes with synthetic booking requests. Keep public contact email
and notification routing distinct. Actual payments/inventory require their own
implemented and verified integrations; pending requests remain pending requests.

For an existing live site, agree how to preserve edits/bookings arriving during
migration and cutover. After launch, production is the authority for customer data.
Subsequent code pushes must not reimport the development database or overwrite
new bookings/uploads. Apply only deliberate, versioned, verified schema/content
migrations where required, with a compatible backup/rollback plan.

## 5. Verify staging, then the authorized live release

On staging test the real URLs, header/footer/menu links, every page/template,
media/local fonts, responsive layouts and admin editing. Verify intended staff
access and denied/public access, private booking visibility, validation/errors,
stored requests and actual mail delivery. Record per-feature results under the
normal QA workflow. Check host runtime/build logs without exposing secrets.

Prepare the exact release commit/artifact, staging evidence, backup/restore
references and rollback steps before any missing production confirmation. Once
authorized, deploy the release, apply only planned data changes, configure the
domain/DNS and HTTPS through available authorized access, and clear relevant
caches. DNS cutover can affect an existing site; preserve current records and
avoid incidental email/MX changes. Do not repeatedly ask permission for actions
already included in the established launch scope.

Verify the actual live domain after cutover: HTTPS/redirects, key public routes,
admin login/editing, media, booking storage/errors and controlled email delivery.
Confirm intended search visibility and production error/log handling; staging
should remain appropriately restricted. Run representative performance checks
on the deployed host; local scores are not production evidence. Report DNS/TLS
propagation or failed checks as pending rather than declaring the launch complete.

Record the live URL, delivered commit, pipeline/release result, performed checks,
unresolved issues, backup owner and recovery steps in PROJECT-PROGRESS.md,
SESSION-HANDOFF.md and HANDOVER.md. A successful push, CI run and live-site health
check are distinct outcomes; report each accurately.

## Roll back and maintain

Keep the previous deployable source artifact and identify database compatibility
before rollout. On a failed release, restore compatible prior code using the
host's release mechanism, preserve new customer data and verify the site again.
Do not blindly restore an old database over new bookings; data recovery needs its
own explicit plan. Configure/update backups and deployment monitoring only within
the requested scope. Document how future authorized Git updates deploy and how
the client edits content through WordPress without a code deployment.

References: [WordPress hosting requirements](https://wordpress.org/about/requirements/),
[GitHub Pages limitations](https://docs.github.com/en/pages/getting-started-with-github-pages/creating-a-github-pages-site),
[WordPress migration](https://developer.wordpress.org/advanced-administration/upgrade/migrating/),
[serialization-aware search-replace](https://developer.wordpress.org/cli/commands/search-replace/).
