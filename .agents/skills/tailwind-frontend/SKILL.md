---
name: tailwind-frontend
description: Build or fix Tailwind CSS components and responsive layouts in WordPress templates, including trek cards, filters, navigation, and booking forms. Use for frontend implementation rather than brand strategy or backend booking logic.
---

# Tailwind frontend

## Client runtime location

For new client builds read docs/PROJECT-WORKSPACE.md. Work on real source inside
projects/<slug>/wp-content, using that site's copied theme/plugin and independent
Git repo. Keep framework tools/AI notes outside it; do not edit/publish the outer
starter as the client website. Use project:build/project:check and real runtime
checks, then project:publish for completed sections/fixes. Preserve legacy sites
through a deliberate backed-up migration rather than reinstallation.

## Activation and project fit

Activate for requests such as “make the trek archive responsive” or “implement this booking form design.” Locate the actual theme, template partials, asset enqueue hooks, package manifest, lockfile, and CSS entrypoint before changing code. This workspace includes classic themes and a Trek Blank Shell using browser Tailwind; these are context, not required dependencies or a reason to migrate another theme.

## Implementation standards

- Use Tailwind for new frontend work. Determine the installed major version first: v3 content configuration and v4 source detection are different. Preserve the existing version unless an upgrade is requested or necessary for the task.
- Prefer a locally compiled production stylesheet using the existing build tool. Do not ship the browser compiler or add a CDN runtime as a production solution. If a project has no build pipeline, introduce only the smallest necessary Tailwind tooling within the authorized implementation scope and document the build command.
- Include PHP templates, template parts, and relevant JavaScript in class detection. Map variants to complete literal class strings; do not construct `bg-{$color}-600`. Exclude generated output and vendor trees. See [Tailwind source detection](https://tailwindcss.com/docs/detecting-classes-in-source-files) when configuring a build.
- In TrekPress builds, follow `docs/PERFORMANCE.md` automatically. Include active custom/child-theme sources and plugin PHP that actually produces utility classes. Rebuild after each visual section and verify its conditional states. Generate CSS at build time; do not generate a new stylesheet per visitor or use an unbounded safelist to handle dynamic values.
- Start with the narrow layout, then add breakpoints where content needs them. Prefer fluid containers, wrapping controls, and grid changes over fixed widths or hiding overflow to conceal defects.
- Reuse project spacing, typography, colors, and component states. Extract a PHP partial when repeated markup has a stable data contract; avoid adding a component framework for a handful of cards.
- Keep semantic links and buttons, visible focus, accessible labels, and meaningful image alternatives. Menus and dialogs need keyboard operation, correct expanded state, and focus restoration. Honor reduced motion.
- Enqueue generated assets with WordPress APIs and a stable cache version. Account for Tailwind Preflight affecting existing forms or plugin markup; isolate the new surface when necessary rather than restyling the whole site accidentally.
- Keep PHP values escaped at their output context and translatable labels in the theme text domain. Use small native JavaScript enhancements instead of a new dependency for toggles or tabs.

## Trekking example

For an Everest Base Camp listing, use a grid such as `grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3`. Each article contains a linked title, responsive WordPress attachment image, duration, maximum altitude with units, and a clearly qualified starting price. Use a finite class map for departure badges, for example `available => 'bg-emerald-100 text-emerald-900'`; escape the selected string with `esc_attr()`.

Keep a mobile booking button clear of browser safe areas and form errors. A sticky control must not obscure the footer or the currently focused field.

## Verification

Run the production build and inspect its output for classes used by conditional PHP states. Check approximately 320–390 px, tablet, and desktop widths; keyboard navigation; long translated labels; empty listings; missing images; and validation errors. Report actual checks and any browser or build tooling that was unavailable.
