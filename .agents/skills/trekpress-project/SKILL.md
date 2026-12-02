---
name: trekpress-project
description: Build a complete trekking website from a company description or integrate supplied HTML, screenshots, design references, or a custom WordPress theme with TrekPress. Use for end-to-end project setup and implementation in this repository, not isolated plugin fixes.
---

# Build a TrekPress project

## Choose the requested outcome

Read `AGENTS.md`, the user request, `PROJECT-BRIEF.md` and `docs/AI-WORKFLOW.md`.
Record supplied requirements in the brief yourself; a blank brief is not a reason
to stop. Inspect the source before choosing new-build or design-integration work.
Ask only for missing information that actually blocks the requested outcome.
Use clearly identified placeholders for absent company content; do not invent
operator facts, testimonials, credentials, prices or availability.

## Establish a working preview

Run `npm run setup -- --name "<supplied site name>"`. It provisions the isolated
local site in `.cache/local/`, installs/builds dependencies and connects the theme
and plugin. Add `--demo` only for a requested sample-data preview. Setup needs
PHP 8+ with SQLite extensions, Node 20+, npm, Python 3.9+ and network access.
Report exact missing prerequisites; do not silently switch to an unrelated stack.
Repeat setup to resume failures; preserve existing local content and custom themes.
Use the existing-site route in `docs/AI-WORKFLOW.md` if that is the user's target.
Fetch relevant optional source references yourself with
`npm run references -- <reference-name>` when they help; do not require the user
to fetch or read every reference before implementation.

## Implement the project

For a new design, read the theme, Tailwind and travel UI skills as needed. Implement
the brief in the theme using the actual plugin data contract. Create and populate
pages/menus through WordPress APIs or the local WP-CLI; do not give the user admin
chores that the agent can complete with the available tools.

For supplied design/theme work, read `docs/DESIGN-INTEGRATION.md` before modifying
files. Inventory source format, assets, template ownership, build system and any
existing content model. Reuse the supplied design and preserve its working behavior.
Connect visible trip cards/details/departures/forms to actual TrekPress records.
A supplied theme may remain the active theme; preserve its name and text domain.
Do not rename TrekPress storage keys or register a competing trip model.

Keep layout and brand in the theme and portable behavior in the plugin. Use
`docs/CONTENT-MODEL.md` and `docs/ARCHITECTURE.md` for interfaces, template lookup
and JS form selectors. Booking is a pending request, not a payment/inventory system.

## Finish with a working result

Run the production build, `npm run check`, `npm test`, and relevant WordPress/browser
checks. For a custom active theme, adapt the WordPress assertions to that theme
rather than switching away from the supplied design just to pass a default-theme test.
Start the preview with `npm run start` in a persistent terminal; run `npm run dev`
when continued styling work needs a watcher. Verify the URL actually responds.

Return the preview/admin URLs, local login location (`.cache/local/site.json`),
implemented pages, verification and any material gaps. Keep credentials out of Git.
Continue through implementation; a plan or static mockup alone is not completion.
Public deployment requires a supplied target, credentials and authorization; local
bootstrap does not grant those. Never deploy the ignored local database/mail blocker.
