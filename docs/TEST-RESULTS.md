# Initial scaffold verification — 2026-12-02

## Passed locally

- Clean `npm ci`, production Tailwind build and ZIP packaging.
- PHP, JavaScript and Python syntax; JSON and skill metadata; distribution boundary checks.
- Parent/child/template precedence, booking partial override and path allowlist regression.
- Existing Reading assignments, fresh defaults and repeated page creation regression.
- 24 booking/pricing cases: single/group pending requests, malformed values,
  nonce rejection, private treks, invalid counts/dates/departures and insert failure.
- Real WordPress 7.0.1 installation and plugin/theme activation on PHP 8.5.10,
  using a disposable SQLite Database Integration database.
- WordPress integration: post types, nonpublic booking flags, metadata, template
  helpers, list/card/form shortcodes and repeated page setup.
- HTTP requests: homepage, trek/destination archives and details, booking page and
  search return 200; unknown page and booking REST route return 404.
- Chromium/Brave layout checks on those eight routes at widths 360, 768 and
  1440 pixels: one main landmark, no page-wide horizontal overflow or JS exceptions.
- Visually inspected mobile homepage and desktop trek detail screenshots.
- Real browser form submission for one traveler and two travelers. Group estimate
  matched the selected departure (USD 1,150 × 2 = USD 2,300). Requests persisted
  as pending. Outbound email was intercepted by a disposable test-only mu-plugin.
- Installer symlink/copy modes and overwrite refusal; ZIP integrity and excluded
  site files; reference fetches (`wp-cli` and `_tw`) at their manifest revisions.

## Limits

The local integration used SQLite, not production MySQL/MariaDB. The PHP 8.0/8.3
matrix is configured in GitHub Actions and has not run on GitHub yet. No production
site, real customer, email delivery, payment, concurrency, complete accessibility
audit or load test was used. Browser data was synthetic, with missing-image
fallbacks. WP-CLI’s existing executable emitted PHP 8.5 deprecation notices in its
own color library; custom-code syntax checks and integration assertions passed.

Local test files/databases/screenshots are ignored under .cache/. They are not
included in Git or the two uploadable WordPress archives. Use QA-CHECKLIST.md for
each client’s real content, integrations, staff roles, staging and handover.
