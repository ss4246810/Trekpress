# Manual and existing-site setup

For the recommended AI-driven new-project workflow, start with README.md and
[docs/AI-WORKFLOW.md](AI-WORKFLOW.md). This guide covers manual installation and
connecting an existing WordPress installation.

## Prerequisites

Use PHP 8+, WordPress 6.0+, Node 20+ and Python 3.9+. Production uses the
WordPress installation’s MySQL/MariaDB database. The repo is custom source,
not a WordPress document root. Run commands from the repository root.

For a new automated local site, the agent prefers an available authorized
MySQL/MariaDB database and uses SQLite when none is usable. See the
[database selection and environment settings](AI-WORKFLOW.md#2-provision-local-wordpress).
The existing-site steps below retain that site's configured database.

## Existing local WordPress (recommended)

```sh
npm ci
npm run build
python3 scripts/install.py --path /absolute/path/to/wordpress --link
```

The script checks for `wp-load.php`, installs only the two custom packages,
and refuses existing destinations. It does not modify configuration, install core,
activate anything or copy a database. For Windows hosts without symlink support,
omit `--link` and copy updated packages again deliberately after changes.

In WordPress admin:

1. Activate **TrekPress Core** under Plugins.
2. Activate **TrekPress** under Appearance → Themes.
3. Save Settings → Permalinks once.
4. Set the site title/tagline and logo. Assign primary and footer menus.
5. Check Reading settings. Existing Home/Blog assignments are preserved.
6. Add destinations, treks, future departures, FAQ sets and supplied testimonials.
7. Add `[trek_booking_form]` to the Booking System page.
8. Edit the Homepage page’s title and content for the opening section. The default
   theme adds up to six published treks below it.

The inherited **Trek Framework** administration includes a demo importer. Use it
only in a disposable local site, review the synthetic content, and remove it before
handover. Its example trips/reviews are not operator-approved claims.

## With WP-CLI

After installing the packages:

```sh
wp --path=/absolute/path/to/wordpress plugin activate trekking-platform-core
wp --path=/absolute/path/to/wordpress theme activate trekking-platform-theme
wp --path=/absolute/path/to/wordpress rewrite structure '/%postname%/'
wp --path=/absolute/path/to/wordpress rewrite flush
```

Use the slug identifiers above even though the displayed names are TrekPress.
Do not run setup/activation for the first time on a live client without a backup
and a staging check: core activation creates seven starter pages.

## Design and build

```sh
npm run dev
```

Edit `wp-content/themes/trekking-platform-theme/`. Before committing or packaging:

```sh
npm run build
npm run check
npm test
npm run package
```

Stop the watcher before rebuilding a release. Commit generated `assets/css/app.css`
with its source changes. Upload `dist/trekking-platform-core.zip`, activate it,
then upload `dist/trekking-platform-theme.zip` and activate the theme.
Install into a fresh target or manage updates through your normal deployment workflow;
the local installer never overwrites an existing package.

## Start a new Git history or remote

The starter is a normal Git repository. For a client clone, point its `origin` at
that client’s new empty repository before pushing. Do not push client work to
the framework’s upstream. Creating a GitHub repository and enabling its Template
repository setting are separate hosting steps. No client deployment occurs here.
