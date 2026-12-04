# Manual hosting setup after GitHub delivery

Default responsibility: the AI builds/tests the WordPress project, pushes source
checkpoints and the final tested release to the client's Git repository, and
writes the hosting handover. The user connects cPanel, Plesk or another host and
performs deployment. Development must not wait for hosting credentials or staging.
Do not ask for hosting login, change DNS, provision servers or configure deployment
as part of ordinary development. Separate explicit hosting assistance can expand
that scope later; do not assume it from a source repository URL.

## What the AI delivers

- Full WordPress core plus the actual active theme, Core/required project plugins and compiled production
  CSS/JS and approved assets/runtime dependencies in the independent projects/<slug> Git repo. Keep project source/lockfiles.
  Never deliver the outer framework/agent tree. See PROJECT-WORKSPACE.md.
- A verified final commit/branch (and release reference if used), build/test results,
  any remaining limitations and the admin/content guide. Do not call unfinished or
  untested features production-ready merely because source was pushed.
- Project-specific handover in HANDOVER.md: repo/branch/release, actual theme/plugin
  slugs, source-to-WordPress paths, runtime requirements and manual install steps.
  Give cPanel/Plesk steps below, filling known values. If hosting paths are unknown,
  show explicit placeholders and explain how the user finds them; do not block coding.
- Private database/media backup or migration instructions/status for the user.
  Git does not contain the site's pages, menus, settings or uploads. No credentials,
  database dumps, local config, .cache or private references belong in Git.

GitHub is the source delivery point, not WordPress hosting. The client repository root is now a complete WordPress runtime; the outer
TrekPress workspace is not. Deploy that runtime to hosting with compatible PHP
and MySQL/MariaDB, configuring credentials and initial data privately.
Existing .github/workflows/checks.yml runs checks, not hosting deployment.

## Before connecting any hosting panel

1. Choose the final tested commit/branch from the handover. During development the
   agent pushes sections/fixes, including work still awaiting client review; these
   checkpoints are not automatically a complete release. Keep hosting deployment
   manual so development pushes do not unexpectedly publish unfinished sections.
2. Choose the intended WordPress site root for the delivered full runtime. If the
   host already installed WordPress, back it up and reconcile the tested core
   version before replacing files. Never import over an unrelated existing site.
3. For a private GitHub repo, authorize the hosting account's SSH public key as a
   read-only repository deploy key. Keep the private key on the hosting account.
   Development-agent write access and hosting read access are separate credentials.
4. Keep the Git checkout outside the public WordPress directory. Map packages:

| Client runtime repo source (no projects/ prefix) | Destination inside the intended WordPress root |
| --- | --- |
| index.php and the other WordPress root runtime PHP files | Same root filenames (no private wp-config.php) |
| wp-admin/ and wp-includes/ | Same core directories |
| wp-content/plugins/trekking-platform-core/ | wp-content/plugins/trekking-platform-core/ |
| wp-content/themes/YOUR-ACTIVE-THEME/ | wp-content/themes/YOUR-ACTIVE-THEME/ |
| Required project plugins or child theme | Their matching inspected wp-content paths |

Replace YOUR-ACTIVE-THEME with the actual slug in your handover. Do not deploy the
optional default theme instead of your custom theme. Preserve wp-config.php,
uploads, unrelated plugins/themes and host-owned files. Do not copy local symlinks,
.git, node_modules, local email interception or SQLite database drop-ins to hosting.

## cPanel: connect and pull manually

Menu availability depends on the hosting plan; ask the provider if Git/SSH is absent.

1. Open cPanel → Files → Git Version Control → Create. Enable cloning, enter your
   private repository's SSH clone URL, choose a non-public repository path such as
   /home/CPANEL_USER/repositories/PROJECT, and complete creation.
2. Configure the hosting SSH key/private-repository access first if cloning fails.
   Follow the provider's SSH configuration and verify the repository can be read.
3. In the repository's Manage screen select the intended branch and use Pull or
   Deploy → Update from Remote to fetch the delivered release.
4. cPanel's Deploy HEAD Commit requires a committed .cpanel.yml at the repository
   root. Its tasks must map the WordPress runtime into the intended site root, preserving
   existing private configuration/uploads and unrelated packages.
   Adapt this initial-copy example to the real account/site/theme paths before use.
   Commit/push the adapted file in the source repo, then Update from Remote again;
   an uncommitted file edited only in the hosting checkout is not enough:

```yaml
---
deployment:
  tasks:
    - /bin/mkdir -p /home/CPANEL_USER/public_html
    - /bin/cp -R wp-admin wp-includes /home/CPANEL_USER/public_html/
    - /bin/cp index.php wp-activate.php wp-blog-header.php wp-comments-post.php wp-config-sample.php wp-cron.php wp-links-opml.php wp-load.php wp-login.php wp-mail.php wp-settings.php wp-signup.php wp-trackback.php xmlrpc.php license.txt readme.html /home/CPANEL_USER/public_html/
    - /bin/mkdir -p /home/CPANEL_USER/public_html/wp-content/plugins/trekking-platform-core
    - /bin/mkdir -p /home/CPANEL_USER/public_html/wp-content/themes/YOUR_THEME
    - /bin/cp -R wp-content/plugins/trekking-platform-core/. /home/CPANEL_USER/public_html/wp-content/plugins/trekking-platform-core/
    - /bin/cp -R wp-content/themes/YOUR_THEME/. /home/CPANEL_USER/public_html/wp-content/themes/YOUR_THEME/
```

5. After reviewing the paths and backup, choose Deploy HEAD Commit and inspect the
   deployment result. If you do not use deployment tasks, copy only these runtime files/packages
   from the private checkout with File Manager or the host's supported file tools.
   The YAML copies WordPress files; it does not configure credentials or migrate data/media.
6. In WordPress admin activate the required plugins and your actual theme. Complete
   the initial content/media steps below and verify the site.

The example is an initial copy, not an atomic update/rollback system. For later
releases account for removed files: back up and replace only the intended core/code packages
using your host's release mechanism, rather than leaving obsolete files behind.
Never delete or replace the entire WordPress tree to update a theme/plugin.

Official steps: [cPanel Git management](https://docs.cpanel.net/cpanel/files/git-version-control/),
[deployment tasks](https://docs.cpanel.net/knowledge-base/web-services/guide-to-git-deployment/),
[private repository access](https://docs.cpanel.net/knowledge-base/web-services/guide-to-git-set-up-access-to-private-repositories/).

## Plesk: connect and pull manually

1. Open Websites & Domains → Git → Add Repository and enter the client repo URL.
   For private SSH access, register Plesk's public key as a GitHub deploy key.
2. Choose No deployment initially, or Manual deployment to a provider-approved
   non-public target. Do not deploy .git or local/private files into httpdocs.
3. Pull Updates for the delivered branch. Copy only the mapped runtime files into
   the site root using File Manager or reviewed deployment actions with verified paths.
4. For configured manual actions, choose Deploy and inspect results. Activate the
   theme/plugins, then complete the content steps below.

Keep webhooks/automatic deployment off for this workflow. Confirm provider paths/settings.
[Official Plesk instructions](https://docs.plesk.com/en-US/obsidian/customer-guide/websites-and-domains/git-support/using-remote-git-hosting.75848/).

## Another hosting panel

Use its Git/repository connection and private SSH-key instructions. Clone into a
private location, select the delivered release and map its WordPress runtime into the site root,
excluding Git metadata and private local files. If Git is unavailable, use the host's file tools to copy
the same runtime files from the delivered source. No ZIP-based workflow is required.
The AI supplies project-specific paths/instructions; the user performs connection
and deployment. Check the provider's official docs for its exact controls.

## Initial content and live verification: user steps

For SQLite development, start with the README's
[SQLite-to-MySQL instructions](../README.md#move-a-local-sqlite-website-to-live-mysqlmariadb).
It distinguishes a manual content transfer with explicit settings/relationship
reconstruction from the built-in supported-schema converter. Follow
[SQLITE-MYSQL.md](SQLITE-MYSQL.md) to generate a private SQL bundle, verify an
isolated MySQL import and test WordPress before live import. Unsupported schemas
need a separately reviewed procedure; XML export is not a complete site restore.

- Restore/migrate the private database and uploaded media using the provided tested
  procedure; preserve IDs, relationships, options, menus and template assignments.
  If development used SQLite and hosting uses MySQL/MariaDB, use a compatible,
  separately tested migration. A raw SQLite dump is not a MySQL import, and a
  content-only WordPress export may omit settings/plugin data. Ask for migration
  help if no verified procedure/artifact was delivered; Git alone cannot restore it.
- Use WordPress-aware URL replacement with a reviewed dry run where needed.
  Configure production database access/salts privately. For the initial managed
  data, preserve table prefix tp_ in wp-config.php rather than the sample wp_. Do not deploy local
  credentials, test users, sample claims, debug output or trekpress-local-mail.php.
- Configure domain/HTTPS using your hosting provider. Verify public pages, links,
  responsive layout, Media Library images, admin editing, booking storage/errors
  and real delivery to controlled inboxes. Local preview mail tests did not prove
  production email. Pending booking requests remain requests unless additional
  transactional functionality was implemented and tested.
- Confirm intended search visibility, remove test/demo content, retain a backup
  and record the deployed release. Keep an existing live site's new bookings/edits
  safe during migration; do not replace them with an older development database.

For future updates: the AI pushes a verified fix/section to GitHub; the user chooses
which release to pull/deploy in the panel. Update code only, preserving live
uploads/database/config. Apply explicit migrations separately when needed. Keep
prior code and a compatible rollback plan; do not restore an old database over new
customer records as a routine code rollback.

References: [WordPress migration](https://developer.wordpress.org/advanced-administration/upgrade/migrating/),
[serialization-aware URL updates](https://developer.wordpress.org/cli/commands/search-replace/).
