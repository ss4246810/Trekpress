# Project and release verification

Record the version, PHP/WordPress/database/browser versions, commands and results.
Do not mark checks complete from code inspection alone.

## Automated

- `npm ci && npm run build`; compiled CSS is committed and contains new utility classes.
- `npm run check`: PHP/JS syntax, JSON, skill metadata and distribution exclusions.
- `npm test`: parent/child/template fallback, activation page assignments and
  24 booking/pricing cases including invalid selection, group requests and storage failure.
- `npm run package`: plugin/theme ZIPs and SHA-256 manifest.
- GitHub Actions: PHP 8.0/8.3/8.5 after publishing; local results cover the local runtime only.

## Automated local bootstrap

- From a fresh clone run `npm run setup -- --demo`, then `npm run start`.
- Verify the returned website URL and log into `/wp-admin/` using the generated
  credentials in `.cache/local/site.json`.
- Stop the server and run `python3 tests/local_preview.py` for HTTP/login smoke checks.
- Rerun setup: credentials, existing page content and a custom active theme survive.
- The optional demo seed is not duplicated; local email remains intercepted.

## Disposable WordPress

- Fresh plugin activation, theme activation, core pages and permalink resolution.
- Deactivate/reactivate; records and existing Reading assignments survive.
- Create/edit/reload one of every content type; check native repeaters and relationships.
- Populated and empty homepage, archive, detail, search, page, blog and 404 output.
- Long/missing titles and imagery, long itinerary, zero results and archive pagination.
- Child template wins over parent; booking partial override renders with working fields.
- Theme with plugin deactivated renders without missing-dependency failures.
- Anonymous visitor cannot read booking REST data; staff roles access only intended records.
- Submit a synthetic booking request, invalid fields and wrong/closed departures;
  verify storage, error behavior and sandboxed email delivery.
- Demo import/removal only locally; no synthetic reviews or unverified claims at handover.

## Browser and delivery

- 320–390 px, tablet and desktop; no page-wide overflow; long labels remain readable.
- Keyboard navigation, skip link, visible focus, labels, heading order and reduced motion.
- Logged-in admin bar, menus, booking feedback, error correction and selected departures.
- No browser Tailwind compiler, duplicate asset loads or public debug logs.
- Check SEO plugin/schema ownership, currency labels and actual availability wording.
- Confirm image/content rights, license choice, company contacts, backup and rollback plan.
- Log unperformed checks and material inherited limitations in the handover.

## Optional integration command

With a disposable local WordPress installation and both packages active:

```sh
TREKPRESS_TESTS=1 wp --path=/absolute/path/to/wordpress eval-file /absolute/path/to/trekpress/tests/wordpress.php
```

Set `WP_ENVIRONMENT_TYPE` to `local` in that disposable installation. The test
creates and deletes a synthetic trek and exercises content helpers, shortcodes,
privacy flags and repeated setup. It does not submit email or test paid reservations.
It leaves the normal activation-created starter pages in place.
