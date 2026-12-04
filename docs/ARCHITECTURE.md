# Architecture and extension contracts

## Workspace and runtime roots

New client projects use projects/<slug>/ as a complete WordPress runtime, active
source tree and independent client Git repo. The outer clone contains starter
packages, AI instructions and development tools; its Git ignores projects/. Starter
packages are copied once, not symlinked back. All client template/plugin edits and
build output belong to the inner runtime. Private state/tools/backups are outside
it under .cache/projects/<slug>/. Read PROJECT-WORKSPACE.md for commands and legacy
migration. Client publication rejects framework source, config/state and symlinks.

## Two layers

`trekking-platform-core.php` loads `Trekking_Framework`. It loads its classes,
registers hooks and activation/deactivation callbacks. The plugin owns persistent
data; a theme switch must retain treks and booking requests.

| File/module | Responsibility |
| --- | --- |
| `includes/class-trek-post-types.php` | Post types, taxonomies, admin columns and destination relationships |
| `includes/class-trek-meta.php` | Native edit forms, scalar and structured metadata, display-order backfill |
| `includes/admin/class-trek-relationships.php` | Departure and FAQ relationships |
| `includes/admin/class-trek-company-details.php` | Plugin-owned public company settings and `trekking_get_company_details()` |
| `includes/admin/class-trek-capabilities.php` | Administrator and Trek Manager content permissions |
| `includes/class-trek-booking.php` | Pricing estimates, pending requests and notification attempts |
| `includes/class-trek-pages.php` | Activation-time starter pages and empty Reading assignments |
| `includes/class-trekking-template-tags.php` | Public `trekking_*` rendering/data helpers and caches |
| `includes/class-trekking-shortcodes.php` | List, card, departure, testimonial and booking output |
| `includes/class-trekking-template-loader.php` | Theme override selection with plugin fallback |
| `assets/` | Shared framework component CSS and JS, admin editing assets, demo imagery |

The classic theme owns layout and identity. `header.php` opens the main landmark;
`footer.php` closes it. Keep `wp_head()`, `wp_footer()`, `wp_body_open()`, the skip
link and WordPress template hooks intact when redesigning.

## Template resolution

For designed editorial Pages, follow PAGE-TEMPLATES.md: a dedicated page layout
entry, a real WordPress page record and verified assignment/routing. Keep reusable
sections shared. Explain native template selection and maintain the page/template
map. The homepage/posts-index hierarchy can override a selected page template.
The trek/destination loader below remains a separate content-type contract.

For trek/destination singular and archive requests, and the booking shortcode:

1. Active child theme `trek-templates/<file>.php`.
2. Active child theme `<file>.php`.
3. Parent theme `trek-templates/<file>.php`.
4. Parent theme `<file>.php`.
5. Plugin `templates/<file>.php`.

For a theme without a child, duplicate directories are searched once. Only the
five known framework filenames are accepted. Root theme templates initially
delegate to plugin templates; replace the wrapper with the desired layout.
The booking form override is a partial: it must not call header/footer.

WordPress template parts and client CSS belong in the theme. Keep form field names,
IDs, AJAX action names and the selectors consumed by `assets/js/frontend.js` when
restyling booking controls. Changing those is an interface change, requiring tests.

## CSS and JavaScript

Theme `style.css` holds metadata and existing base styles. Tailwind 4.2.2 is pinned
in package-lock.json. Edit `assets/src/app.css` and PHP templates, then build
`assets/css/app.css`. Theme CSS loads after plugin CSS. Preflight is omitted to
preserve existing plugin form styles. The source scan includes theme PHP/JS and
plugin template PHP; use complete literal utility names.

The core JS still uses WordPress’s jQuery. New isolated interactions can use native
JavaScript; don’t add another UI framework without a concrete requirement.
Theme fonts use the local system stack. Parent and child styles load in order,
and the theme also renders without the core plugin active.

## Compatibility and lifecycle

This starter is not the entire backend for every project. Use BACKEND-DECISIONS.md
to choose appropriate native data/editor facilities, extend Core, add a focused
project plugin/new entity or integrate a justified dependency. CPT is a data model;
a plugin may own that CPT and its metadata/services. Preserve existing contracts
while implementing missing requirements. Document new models and migrations in
the client project's CONTENT-MODEL.md and verify every dynamic feature separately.

Stable identifiers are documented in CONTENT-MODEL.md. Do not perform a global
`trekking` → `trekpress` replacement. Extend client-only business behavior through
an optional plugin. Record field migrations and invalidate dependent caches.
Activation creates default pages, registers types/capabilities and flushes rewrite
rules. Deactivation flushes rewrites and retains records. There is no automatic
uninstall deletion policy. The source disables the block editor for its travel
content types and normal posts; preserve or change that deliberately.

## Structured data

The inherited detail template emits Product schema. Offers are omitted when no
price exists, and no inventory status is inferred. Output is encoded for an HTML
script context. Integrations can use `trekking_trek_schema` to replace its array
or return `false` to disable it when an SEO plugin owns that output.

## Client editing contracts

The starter theme registers native Customizer controls in `inc/customizer.php`
under TrekPress Sections. Navigation and identity reuse native WordPress controls.
Appearance choices are theme mods; shared public company details use the plugin
option `trekking_company_details` and the Settings API under Settings → TrekPress
Company Details. These public details do not replace booking notification settings.
The default footer consumes them; supplied themes must explicitly connect the helper.
Only validated color variables are emitted for admin branding changes; utility CSS
remains compiled at build time. Routine content edits do not trigger a CSS build.
Read CLIENT-EDITING.md and maintain ADMIN-GUIDE.md when adding custom sections.
