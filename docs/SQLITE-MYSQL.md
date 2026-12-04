# Convert a WordPress SQLite database for MySQL hosting

This tool exports databases created by **SQLite Database Integration 3.x** when
their physical schema matches the retained MySQL schema metadata. It is not a
general converter for arbitrary SQLite files. No source site/config is changed,
no destination database is created or overwritten, and nothing is deployed.

## 1. Create the private export

From the outer TrekPress workspace, for an existing managed SQLite project:

```sh
npm run db:convert -- --project hikingtrek --output .cache/migrations/hikingtrek-export
```

The command reads the managed site's DB_PATH and table prefix from wp-config.php
without executing WordPress/plugins. It uses the site's installed SQLite driver
only against an isolated snapshot. Stop other changes for a release checkpoint
so code, media and database represent the same intended version. The snapshot
uses SQLite's backup API and includes committed WAL data; it does not copy only
the main file while writes are pending.

For a standalone supported `.sqlite` file, provide its real prefix and a trusted
SQLite Integration 3.x plugin directory explicitly:

```sh
npm run db:convert -- --sqlite /private/path/site.sqlite --driver projects/hikingtrek/wp-content/plugins/sqlite-database-integration --prefix tp_ --output .cache/migrations/file-export
```

The output must be a NEW directory under .cache/migrations/. Existing bundles are
never overwritten; choose a new name for each checkpoint. PHP CLI with PDO SQLite
and Python 3.9+ are required. No extra package installation is needed for a
normally configured SQLite project.

| Private file | Purpose |
| --- | --- |
| `site.mysql.sql` | MySQL/MariaDB CREATE/INSERT statements for the application tables |
| `source.sqlite` | Consistent private snapshot used to generate the export |
| `manifest.json` | Prefix, schema/index definitions, table row counts/digests, SQL/snapshot checksums and unverified status |
| `verification.json` | Created by the comparison step; latest attempt/result and tested server |

Bundles use directory permissions 0700 and data files 0600 on supporting systems.
They contain private data, including account password hashes and possibly bookings.
Do not put them in Git, public hosting directories, chat or shared screenshots.
Treat them as private backups and transfer only through your chosen secure method.

## 2. Import into a separate empty test database

Create a dedicated **empty** MySQL/MariaDB database and authorized user in your
local database tool. Import site.mysql.sql using that tool's SQL import screen.
For a local command-line client, the equivalent is:

```sh
mysql --host=127.0.0.1 --user=YOUR_USER --password YOUR_EMPTY_TEST_DATABASE < .cache/migrations/hikingtrek-export/site.mysql.sql
```

Replace the example connection details; `--password` prompts instead of placing
the password in shell history. For MariaDB use `mariadb` if that is your client.
Do not use `--force`, ignore errors, or import into an existing WordPress database.
No fresh WordPress installation should populate the target before SQL import.

The SQL intentionally contains no DROP TABLE, REPLACE or INSERT IGNORE. It uses
strict session checks, permits WordPress's existing zero dates/zero IDs and restores
the original session SQL mode afterward. Original MySQL types, supported defaults,
indexes and collations are recovered through the integration's SHOW CREATE TABLE.
IDs and serialized data are transferred without remapping or URL rewriting; text
and binary values use hexadecimal literals. Deleted-ID auto-increment high-water
marks are retained. Import must finish without errors. DDL is not fully
transactional: a failed import can leave a partial target. Discard/recreate only
that dedicated test database before retrying; keep the source and bundle intact.

Ensure the destination supports the exported collations/schema and has sufficient
SQL upload/packet limits. The tool does not silently rewrite incompatible types,
collations or constraints. Unsupported objects include views, triggers, virtual
tables, generated columns, foreign/check constraints and partial/expression indexes.
Missing/stale table, column, primary-key or index metadata stops export. Resolve
these cases with an explicit tested migration; do not delete objects to bypass it.

## 3. Compare the imported database

Set private credentials for the imported test database in your terminal (Bash):

```bash
export TREKPRESS_MIGRATION_DB_NAME='your_empty_test_database'
export TREKPRESS_MIGRATION_DB_USER='your_user'
export TREKPRESS_MIGRATION_DB_HOST='127.0.0.1:3306'
read -r -s -p 'Test database password: ' TREKPRESS_MIGRATION_DB_PASSWORD
echo
export TREKPRESS_MIGRATION_DB_PASSWORD
npm run db:verify -- --bundle .cache/migrations/hikingtrek-export
unset TREKPRESS_MIGRATION_DB_PASSWORD
```

PHP `mysqli` is required for this step. `localhost:/absolute/socket/path` is also
supported. The verifier runs only read queries in a consistent read-only target
transaction; keep the test target free of concurrent schema/nontransactional writes.
It requires the exact exported table set and compares column types/nullability/
defaults, exported text collations, index definitions, auto-increment sequence,
row counts and order-independent row-multiset digests. Text/blob contents compare
byte-for-byte; numeric fields compare numeric values, with floating-point values
compared at their declared storage precision. It buffers row hashes per table,
so large databases may need more memory or a separately reviewed procedure.

A mismatch returns a nonzero exit status without printing private row values.
An earlier success record is cleared before every new attempt so it cannot mask
a failed comparison. Check the latest verification.json, including its database,
server and SQL checksum. Neither a generated SQL file nor this data comparison
proves the WordPress website is functioning or production-ready.

## 4. Verify WordPress before live import

Use a separate runtime copy with the actual theme/plugins and uploads. Configure
its MySQL credentials privately and use the **manifest's prefix** (normally tp_).
Remove only that copy's SQLite db.php drop-in, SQLite integration and local-only
SQLite constants; never change the working source just to test the export.
Test pages, admin login/edits/removals, selected cards/order, record relationships,
images, menus, templates and booking storage/errors. Test email with controlled
inboxes/interception. If you change data during tests, an earlier comparison is
evidence for the initial import, not proof that the now-edited target still matches.

## 5. Perform the initial live import manually

Use [LAUNCH.md](LAUNCH.md) to connect the client runtime main branch in cPanel,
Plesk or your host. Create an empty live MySQL database, import the tested SQL
privately using phpMyAdmin or your host's supported importer, and copy uploads
separately. Set production config/salts and the manifest's prefix privately.
Do not deploy the SQLite drop-in/plugin, local credentials or mail interceptor.
Use serialization-aware URL replacement with a dry run as shown in the README.

This exporter intentionally preserves all application data, including sample/test
records, active-plugin options and local URLs. Audit the migration copy before
launch: remove/exclude demos and test users, review mail/search visibility and
other local-only settings, then record and retest any intentional data changes.
Do not edit serialized SQL with a text editor. Keep the untouched initial bundle
for comparison and rollback; do not claim its checksum covers a modified artifact.

Complete page/function/admin/media/mail verification on the actual host before
public launch. For an already live site with new bookings or edits, do not replace
its database with this local snapshot; design a separate controlled data migration.
Later Git pulls normally update code while preserving live data and uploads.

References: [SQLite backup API](https://www.sqlite.org/backup.html),
[SQLite schema inspection](https://www.sqlite.org/pragma.html),
[WordPress SQLite integration](https://wordpress.org/plugins/sqlite-database-integration/),
[MySQL strict mode](https://dev.mysql.com/doc/refman/8.0/en/sql-mode.html).
