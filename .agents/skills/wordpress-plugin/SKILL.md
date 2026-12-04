---
name: wordpress-plugin
description: Build or extend WordPress plugins for portable trek content, administration, integrations, REST endpoints, or shortcodes. Activate when functionality should survive a theme change; use booking-specific guidance for reservation and payment invariants.
---

# WordPress plugin development

For curated record sections read docs/CONTENT-COLLECTIONS.md. Provide reusable
search/select/add/remove and drag/keyboard ordering backed by validated references
to existing CPTs/posts/terms. Reuse central fields and permalinks. Preserve ordered
selections, short-circuit empty queries, enforce access/publication rules, and
verify source updates and invalidation in every consuming section.

For client content follow docs/CONTENT-WORKFLOW.md. Provide the editor/save path
before importing supplied/approved values through WordPress APIs. Preserve explicit
blanks and removed rows. Imports must be scoped and repeatable without duplicating
records, overwriting admin edits or recreating deletions; do not reseed on views,
saves or reactivation. Test persistence, removal and rerun behavior for custom code.

## Client runtime location

For new client builds read docs/PROJECT-WORKSPACE.md. Work on real source inside
projects/<slug>/wp-content, using that site's copied theme/plugin and independent
Git repo. Keep framework tools/AI notes outside it; do not edit/publish the outer
starter as the client website. Use project:build/project:check and real runtime
checks, then project:publish for completed sections/fixes. Preserve legacy sites
through a deliberate backed-up migration rather than reinstallation.

## Establish ownership

Inspect existing plugin headers, namespaces or prefixes, autoloading, hooks, data ownership, and integration points. Prefer extending the current plugin through its supported APIs over building a parallel feature. Workspace travel projects include custom payment and authentication plugins; their presence alone does not authorize editing or replacing them.

## Architecture and lifecycle

For website builds or missing backend features, read docs/BACKEND-DECISIONS.md.
The starter is extensible, not a closed feature list. Select the right model before
choosing an implementation: a plugin may own CPTs, metadata, taxonomies, settings
and services together. Add a genuine missing entity or focused project plugin
when warranted; preserve existing contracts instead of duplicating trek records.
Record the requirement/gap, choice, rationale and acceptance tests in the project
progress record. Make ordinary technical choices without burdening the client.

- Keep the main plugin file a small bootstrap with valid plugin metadata and an `ABSPATH` guard. Declare compatible PHP and WordPress requirements based on the actual supported environment, not an assumed latest runtime.
- Namespace classes or consistently prefix global functions, options, hooks, capabilities, REST namespaces, and database tables. Use small cohesive modules; avoid a dependency injection framework or Composer package unless its benefit warrants the operational cost.
- Register persistent trip post types, taxonomies, and typed metadata on the correct hooks. Set visibility, REST exposure, sanitization, and authorization intentionally. Do not expose traveler records as public posts or public REST fields.
- Activation may install versioned schema and register rewrite structures before flushing rules. Never flush rewrite rules on every request. Updates need an explicit idempotent migration path because activation hooks do not run for every upgrade.
- Deactivation should unschedule owned jobs and release temporary resources without deleting bookings. Uninstall is a separate, explicitly defined data-retention choice; guard `uninstall.php` and do not silently delete business records.
- Reuse WordPress options, metadata, HTTP, scheduling, and database APIs. Choose custom tables only for demonstrated query, integrity, or scale needs, and add keys and migrations that support those needs. Check API failures with `WP_Error` handling.

## Interfaces and coding rules

- Define REST argument schemas and a `permission_callback` for every route. A public route may explicitly allow anonymous access only when its entire response and action are intended to be public. Private operations need capabilities and object-level authorization.
- Administrative writes require capability checks and CSRF protection. Public forms need validation and appropriate abuse controls; a nonce alone is not authorization or reliable anonymous rate limiting.
- Keep shortcode and dynamic render callbacks composable: return their markup, escape values at output, and avoid modifying global query state. Enqueue frontend assets only when relevant and use Tailwind with mobile-first markup for public-facing components.
- Store provider secrets outside committed source, bound remote-call timeouts, and avoid logging credentials or personal records. Do not couple a provider's availability to every frontend request.

## Trekking example

A “Trek Departures” plugin can own departure records and expose a public read endpoint containing date, published price, currency, and availability label. Administrative seat adjustments use a separate protected route. Its theme-facing render callback returns a responsive departure list; reservation creation must revalidate availability server-side rather than trusting that public response.

## Client editing

For website builds read docs/CLIENT-EDITING.md. Reuse existing TrekPress fields
and company details before adding another plugin or duplicate data model. Extend
portable content with clear grouped editor fields, native Media Library/record
pickers, repeatable rows where needed and concise help text. Use the Settings API
or protected metadata saves; preserve existing values and verify staff access.
Save/reload/verify rendered changes and document exact admin paths in ADMIN-GUIDE.md.

## Verification

Every new/changed dynamic feature needs relevant save/reload/public-output,
input/relationship, access and lifecycle checks from BACKEND-DECISIONS.md. Add
focused automated coverage for new domain logic, permissions, endpoints and
migrations. Record expected/observed results and actual evidence per feature;
baseline syntax/tests do not establish that a new feature works. Untested or
failed features remain incomplete and must be reported as such.

Exercise first activation, an upgrade from the previous schema, repeated migration execution, deactivation/reactivation, and relevant failure paths in a disposable environment. Check endpoint access as anonymous, low-privilege, and authorized users. Use existing integration tests and lint tools; do not perform destructive lifecycle tests on live records.
