---
name: wordpress-theme
description: Create or modify WordPress theme templates, template parts, menus, theme support, and asset integration for trekking sites. Activate for theme rendering and editor integration, not persistent booking business logic.
---

# WordPress theme development

Read docs/CONTENT-COLLECTIONS.md for trek/post/destination/taxonomy cards. Render
selected real records through reusable components and actual permalinks, never
duplicate photo/custom-link data. Honor saved order, optional fields and empty
selections. Verify central record edits reach every card without rebuilding CSS.

For client websites follow docs/CONTENT-WORKFLOW.md: build usable admin controls,
import supplied/approved copy and media into WordPress, then render saved sources.
Do not hardcode editorial fallbacks. Cleared fields, removed cards and empty
sections disappear. Audit helper defaults, menus, images and CSS/JS for replacement
content; verify saved edits, removals and restored fixtures in the real preview.

## Client runtime location

For new client builds read docs/PROJECT-WORKSPACE.md. Work on real source inside
projects/<slug>/wp-content, using that site's copied theme/plugin and independent
Git repo. Keep framework tools/AI notes outside it; do not edit/publish the outer
starter as the client website. Use project:build/project:check and real runtime
checks, then project:publish for completed sections/fixes. Preserve legacy sites
through a deliberate backed-up migration rather than reinstallation.

## Determine the theme architecture

Inspect the active theme and parent/child relationship, `style.css`, `functions.php`, templates, and any `theme.json`. Distinguish a classic PHP theme from a block theme before choosing files. Nearby projects use classic custom themes, including Trek Blank Shell and travel-specific templates; do not assume their names, text domains, or disabled-editor configuration apply to a new project.

## Development rules

- Follow the template hierarchy. Use focused template parts and explicit arguments rather than a growing `functions.php` or templates that depend on undocumented globals. Preserve hooks required by WordPress and plugins, including `wp_head()`, `wp_footer()`, `wp_body_open()`, and body classes.
- Register menus, image sizes, and theme support on `after_setup_theme`; enqueue assets on the appropriate frontend hook. Resolve parent versus child asset paths deliberately. Avoid direct script/style tags and duplicate framework loads.
- Keep trip persistence, booking handlers, payment integrations, and portable content registration in an appropriate plugin when implementing new functionality. Do not relocate existing theme-owned data registration as an incidental refactor: assess compatibility and migration separately.
- Preserve permalink structures, custom fields, post type slugs, widgets, and existing content unless the requested change requires a migration. Do not auto-create published pages on normal frontend requests.
- Use the main query for archives where possible. Change it with narrowly scoped `pre_get_posts` conditions, accounting for admin requests and query context. For secondary loops, restore post data and provide pagination or a bounded result count.
- Escape dynamic output by context; allow rich editorial HTML through the intended WordPress content pipeline or a deliberate allowlist. Translate UI strings using the actual theme text domain and translator comments for ambiguous placeholders.
- Use WordPress attachment APIs for responsive images. Keep heading order, skip navigation, landmarks, and accessible menu behavior intact.
- Implement frontend styles through mobile-first Tailwind components and the project's build pipeline. Avoid replacing established global styles or importing a second UI framework for one template. Load page-specific assets only where needed.
- Match supported PHP/WordPress versions and project coding conventions; do not edit core, vendor packages, or a third-party parent theme when a child theme or documented extension point is appropriate.

## Trekking example

To add a trip detail page, first discover the registered trip post type. If it is `trek`, `single-trek.php` can assemble `template-parts/trek/hero.php`, itinerary, inclusions, and a booking summary. If the project uses `information`, keep that contract rather than creating a competing `trek` type. Pass a normalized display model to partials and handle missing altitude or itinerary data without showing invented values.

For a block theme, use its HTML templates, patterns, and supported editor styling rather than adding a classic PHP template that WordPress will not select.

## Client editing

For website builds read docs/PAGE-TEMPLATES.md. Give each designed editorial page
a dedicated template entry and shared reusable parts. Create/reuse its WordPress
Page and assign the named template; verify discovery, saved assignment, actual URL,
content updates and navigation. Preserve existing records/URLs and handle homepage,
posts-index, CPT and block-theme routing explicitly. Maintain the page/template
map in PROJECT-PROGRESS.md. Explain the actual Pages → Template selection/save
steps in ADMIN-GUIDE.md and the page's review update, even when setup was automated.

For website builds read docs/CLIENT-EDITING.md. Native menus and Site Identity own
shared navigation/branding. Use the active theme's supported page/block fields
and constrained appearance controls for editable sections and layout choices;
preserve a supplied theme's editors. Connect every routine client text/image/link
to its real data source. Do not move portable company/trip data into theme mods.
Save a synthetic change and verify the editor and public page; test blank/long
content and the offered layout states. Document actual admin paths/save actions in
ADMIN-GUIDE.md and explain them in each completed-section update. A visual mockup
without working editors is incomplete.

## Completion checks

Verify the affected template with populated, empty, and unavailable content; pagination and 404 behavior where applicable; logged-in admin bar; mobile navigation; and plugin output within the page. Run available PHP lint and frontend build checks. Summarize changed templates and any data assumptions without claiming an unperformed theme activation or deployment.
