
# TrekPress - AI Website Framework

## Shared instructions across agents

This file and `.agents/skills/` are the maintained project rules. Thin entry files
for other coding agents route here; see `docs/AGENT-COMPATIBILITY.md`. Read the
relevant SKILL.md directly if your agent does not discover that directory natively.
Use the current environment's file/terminal/browser tools rather than assuming
Codex-specific tool names or an installed MCP server. Report a missing capability
instead of claiming an unperformed setup, screenshot comparison or deployment.
Generated entry files are checked by `npm run agents:check`; regenerate with
`npm run agents:sync` after changing their generator, not by duplicating policies.

## Default project workflow

At the start of every implementation session/task, read `trekpress-project.json`
(when present) first, then SESSION-HANDOFF.md, PROJECT-BRIEF.md and
PROJECT-PROGRESS.md, and follow docs/SESSION-CONTINUITY.md. Run `npm run doctor`
before starting implementation and report any source, database, Git remote/branch,
preview or handoff mismatch before making changes.
Verify saved state and resume the recorded next step; do not restart completed
work or assume a new chat has the previous agent's memory. Checkpoint source,
progress, actual tests, pending reviews and next actions at meaningful milestones
and before stopping/switching or anticipated limits. Regenerate SESSION-HANDOFF.md
from verified state with `npm run handoff`. Preserve relevant WordPress
data/media privately (`npm run project:backup`) as well as code; Git alone is not
a site backup. Every checkpoint must report separate code & content status:
code pushed, database backed up, media backed up, preview verified and hosting
migration pending/completed. A Git push must never imply saved website content
was delivered.

When the user asks to build a trekking website or integrate a supplied design,
start with `.agents/skills/trekpress-project/SKILL.md` and `docs/AI-WORKFLOW.md`.
The intended user experience is clone, describe the site, then let the agent
provision and implement it. Populate PROJECT-BRIEF.md from the request yourself.
For new client sites read docs/PROJECT-WORKSPACE.md and use
`npm run setup -- --project <slug>` for the real projects/<slug>/ WordPress site.
During setup, record the chosen `--delivery-format` (`wordpress-cpanel` or
`source-packages`, with `wordpress-cpanel` committing `wp-admin`, `wp-includes`
and `wp-content` on `main` immediately) and `--review-mode` (`section-by-section`
or `uninterrupted`). Setup resumes an existing project instead of creating
duplicates; creating another runtime requires an explicit `--purpose`.
Implement the design/content, run checks and return a verified preview. Do not stop with a plan,
give the user avoidable admin setup chores, or describe an unimplemented mockup as
a finished project. For supplied designs read `docs/DESIGN-INTEGRATION.md`.
System prerequisites, unavailable private design sources and repository access
can still require user input; state a concrete blocker rather than promising it away.

## Independent client site and Git root

For new projects the outer clone is the agent/tool workspace. Create a full real
WordPress site in projects/<slug>/ with its own independent .git and client remote;
projects/ is ignored by the outer framework repo. Edit copied theme/plugin files
inside that site, not the outer starter packages or .cache WordPress. Build/check
with project:build/project:check and publish only with git -C projects/<slug> or
project:publish. Never push the outer framework history, AI files or progress notes
to the client runtime repo. Keep those records in the outer workspace/private backup.
Keep credentials/local runtime state outside Git. Core/runtime files and built
project assets must be delivered on the client repository's main branch. Do not
use an agent-named or migration branch as the final destination. Reconcile existing
main history safely and retain old branches; never force-push. Follow branch
protection requirements and report delivery pending until merged into main.
Database/uploads/config require private
preservation and initial migration. Use docs/PROJECT-WORKSPACE.md for commands,
manual hosting and safe legacy migration; do not replace an existing working site
or force-push an old framework-filled client branch to adopt the new layout.

## Choose the available database

Inspect the intended environment before setup. Preserve an existing WordPress
site's MySQL/MariaDB database and use the existing-site integration route. For a
new local project, prefer available MySQL/MariaDB with usable authorized access:
provision a dedicated empty project database/user when permitted, then pass its
settings through TREKPRESS_DB_* environment variables to `npm run setup`.
Read docs/AI-WORKFLOW.md for the settings and ownership checks. If MySQL access is missing, ask for a dedicated local database/account or create
the named database with authorized access using --create-database. Project mode
requires an explicit --database sqlite choice rather than silently falling back.
An installed mysql command alone does not prove a working database connection.
Never guess passwords, reuse another project's database, expose credentials or
silently fall back after a supplied MySQL connection fails. Ask only for missing
access that cannot be resolved from the authorized environment. Record the engine
and nonsecret connection context in PROJECT-BRIEF.md; never record passwords there.
Setup reruns retain the original database; switching requires a separate migration.

## Automatic quality defaults for website builds

Read `docs/PERFORMANCE.md` and the performance skill for every website build or
design integration. Resolve the reference's required licensed fonts and serve
them locally, compile CSS from the actual source, optimize image delivery and
check measured resource costs. Users should not have to request these basics.
"Dynamic CSS" means automatic source-driven builds, not a browser compiler or
expensive stylesheet generation on each WordPress request.

For both a new design and a supplied design, follow docs/CLIENT-EDITING.md:
foundation/assets, header, hero, then each actual planned section and footer.
For a supplied design, reproduce it faithfully using docs/DESIGN-INTEGRATION.md;
when a remaining required page is missing from the supplied reference, design and
build it consistently on the basis of the previously established design pattern
(matching colors, typography, spacing, components and header/footer) rather than
leaving it unstyled or stalling.
Build, connect editable data, verify admin saves, compare, fix and follow the
project's `review_mode` setting in `trekpress-project.json` (`section-by-section`
or `uninterrupted`, chosen once during setup). Record progress, evidence and actual
decisions in `PROJECT-PROGRESS.md`; never treat silence as approval. When
`review_mode` is `section-by-section`, present each section for client review
before moving to the next dependent visual section. When `review_mode` is
`uninterrupted`, self-review each section, share progress and continue without
repeatedly stopping; record client review as pending.
These checkpoints apply to website implementation, not repository documentation edits.
Repeat section-by-section implementation, data/admin verification, reference
comparison and review for every designed route/template, including single trek,
destination and blog pages. Before switching pages record that page's own section
inventory and resume point. Do not build/review inner pages as one bulk task;
autonomous delivery removes waiting, not per-section quality checks.
After all sections of EACH page, run the full-page acceptance checkpoint in
docs/QA-CHECKLIST.md: compare the complete rendered page output against the
supplied design reference (or, for pattern-derived pages, against the previous
design reference and approved pages), and recheck assembled design, applicable
functionality, admin edits/removals, responsive/accessibility/performance behavior
and shared-component regressions. Fix/retest issues, record comparison evidence
and show the client the page-level results before marking it verified. Section
approval does not imply page approval.

## Client-friendly editing is part of every section

Read docs/CLIENT-EDITING.md for every website build. All routine client-owned
content and agreed layout choices need clear working admin controls. Reuse native
menus/Site Identity, page editing, existing TrekPress fields and plugin settings;
extend the appropriate plugin/theme or add a necessary compatible plugin for real
gaps. Do not leave hardcoded client content or require code/CSS edits for routine
updates. Preserve a supplied theme's functioning editing system and content.
Follow docs/CONTENT-WORKFLOW.md: create each section's admin controls first,
import supplied/approved content into WordPress, then render that saved content.
Never use hardcoded client-copy fallbacks. Cleared fields/removed items stay absent;
hide empty sections and never reseed deletions on setup, views or reactivation.
Verify edit, clear, remove, reload, importer rerun and restore behavior before review.
Provide one representative complete local trek preview per docs/CONTENT-WORKFLOW.md,
using supplied content or a separately labeled demo when needed. Populate actual
admin fields for the designed sections, show edit/preview links and verify updates.
Do not treat a minimal demo seed as a finished detail page or publish sample data live.
For recommended/popular trek, blog, destination and taxonomy sections, follow
docs/CONTENT-COLLECTIONS.md. Use main records/terms and their permalinks, not
duplicate photo/title/custom-link cards. Provide searchable selection, add/remove
and drag/keyboard ordering; save ordered references. Central record edits must
update every consuming card. Empty selections hide without substitutions.
Keep admin editing centralized: use `Appearance → Customize → TrekPress Sections → Homepage Sections`
for homepage selection and order, native Trek/Destination/Departure/FAQ/Testimonial
editors for trek content, and one shared `Settings → TrekPress Company Details`
screen for public contact fields. Avoid duplicate fields controlling the same
output. Custom designs need explicit field connections to these same central sources.
Before calling a section complete, save a synthetic change, reload the editor and
verify its public output and blank/long-content/layout states. Check actual staff
access. Maintain ADMIN-GUIDE.md and the editing map in PROJECT-PROGRESS.md.
Every completed-section update must explain in plain language what was built,
where the client edits its content (actual admin path/field), how to save, what was
verified and any limitation, alongside the preview/review request. Routine tool
updates need not repeat the manual. Never claim an untested control is working.

## Page files and template assignments

Read docs/PAGE-TEMPLATES.md for both build paths. Give every designed editorial
page its own template entry file in the active theme, with shared template parts
for reusable sections. Create/reuse its WordPress Page, assign the appropriate
named template and connect real menu links; verify the actual public route.
Explain to the client how to create/edit that page, select its named template and
save, with exact names/paths in ADMIN-GUIDE.md. Normally perform setup for them;
if they request manual setup, give the exact steps rather than creating duplicates.
Respect front-page/posts-index/CPT routing and block-theme conventions. A file or
template metadata assignment alone is not a verified working page. Record the
page ID, URL, file, displayed template name and tests in PROJECT-PROGRESS.md.

## Complete the backend required by the project

TrekPress Core is a starting point, not a complete backend for every client.
Read docs/BACKEND-DECISIONS.md for builds and new dynamic features. Inspect actual
gaps and choose the appropriate existing model, page fields/blocks, metadata,
options, taxonomy, new CPT, plugin extension/new project plugin or justified
third-party integration. A CPT can be registered by a plugin; these are not
mutually exclusive choices. Ordinary backend decisions belong to the agent.
New entities/features are allowed; preserve existing TrekPress contracts and avoid
duplicate trek models. Implement the missing backend, usable admin UI and public
behavior together. Record the rationale and exact admin path in PROJECT-PROGRESS.md.
Test every dynamic feature's relevant save/persistence, input/relationship, access,
frontend/query and lifecycle behavior. Add focused automated coverage for new
logic, validation, endpoints and migrations; verify actual editor/public output.
Record expected/observed results and evidence per feature. Generic syntax checks
or existing baseline tests do not prove new features. Untested/failed features
remain incomplete even if the section looks finished; report missing tools honestly.

## Client project Git setup

Before each implementation task, follow docs/GIT-WORKFLOW.md's startup checkpoint:
read the existing project record and inspect Git. Reuse the established identity
and destination for the same project. If this is a new/unidentified project, ask
for its name and existing repo URL, requested new owner/name/visibility, or explicit
local-only choice before setup/installation/site changes/implementation. Read-only
inspection may continue while waiting; silence is not a destination choice.
Record the answer/source in PROJECT-BRIEF.md and maintain a task/change/check/
commit record in PROJECT-PROGRESS.md. Do not repeatedly ask known details for
later sections, fixes or resumed sessions.
For a client website build, inspect the existing
repository and ignore rules, apply standard generated/private-file exclusions,
then ask once about additional files to keep local and the client's destination
repository when not already supplied; record any explicit publication restrictions.
The cloned TrekPress remote is framework provenance, not automatically the
destination for a client's website. Once required identity/history choices are
recorded, continue local implementation while optional exclusions are pending.
A supplied project-output repo URL authorizes normal commits/pushes; do not wait
for redundant publication approval. Never push to an unconfirmed destination. Honor
existing authorization for the same repository instead of repeatedly asking.
Keep source, lockfiles, licensed required assets and required compiled CSS tracked.
Review the staged file list/diff before commits and verify the remote before pushes.
Framework maintenance retains the established repository and authorization.

## Source delivery and manual hosting

The default development deliverable is the tested WordPress project source,
compiled production assets and its hosting README pushed from projects/<slug>
to the client repo. AI/development guides remain in the outer workspace.
A supplied project destination URL authorizes normal commits/pushes unless the
user explicitly restricts them. After every completed/self-checked section or
verified error/bug fix, run relevant checks, review/stage intended new and changed
source, commit and push to that destination before the section review update.
Report actual commit/branch/push status; do not wait for another push prompt or
whole-project completion. Try private-repo access early. If access/push fails,
report the error and ask for the specific missing access immediately, keep an
explicit unpushed queue and never silently finish as local-only. Follow
GIT-WORKFLOW.md for destination verification and supported branch protections.

Follow docs/LAUNCH.md to provide manual cPanel, Plesk or other hosting instructions
in the README/handover. The user connects the repository and deploys the site;
ordinary development must not request hosting credentials, set up servers/DNS or
wait for staging. Do not add deployment automation or copy the local preview to
hosting by default. Git stores code, while database/media migration remains a
separate documented private step. Hosting support requires a separate explicit
request. Report code/test/push results accurately; do not claim an untested feature
or an undeployed site is production-verified.

## Project Objective
Build a professional, responsive WordPress trekking and
travel website.

## Technology Stack
- WordPress
- PHP 8+
- Tailwind CSS
- JavaScript
- MySQL
- Git and GitHub

## Architecture

Use two separate layers:

1. Custom WordPress theme:
   - Frontend templates
   - Tailwind styling
   - Reusable components
   - Responsive layouts

2. Custom WordPress plugin:
   - Trek post types
   - Destination management
   - Trek itineraries
   - Departures
   - Pricing
   - Booking management
   - Business logic

## Frontend Standards
- Mobile-first responsive design.
- Use Tailwind CSS.
- Reuse components.
- Use semantic HTML.
- Maintain consistent design tokens.
- Avoid unnecessary JavaScript.

## WordPress Standards
- Follow WordPress Coding Standards.
- Use OOP PHP where appropriate.
- Sanitize input.
- Escape output.
- Verify nonces.
- Check user capabilities.
- Use WordPress APIs.

## Development Workflow
1. Inspect existing code first.
2. Understand existing architecture.
3. Plan major changes.
4. Implement features in small steps.
5. Avoid unrelated modifications.
6. Test functionality.
7. Report changed files and test results.

## Important
Never edit WordPress core.
Never remove existing functionality without approval.
Never introduce unnecessary dependencies.
Never assume a feature is complete without testing.

## TrekPress repository contract

This repository is a reusable starter, not a WordPress document root. Start with
README.md, PROJECT-BRIEF.md, docs/ARCHITECTURE.md and docs/CONTENT-MODEL.md.
Existing rules above apply to this extracted framework.

- Theme: `wp-content/themes/trekking-platform-theme/` (display name TrekPress).
- Plugin: `wp-content/plugins/trekking-platform-core/` (display name TrekPress Core).
- PHP 8+, WordPress 6.0+, Tailwind 4.2.2 CLI, Node 20+, Python 3.9+.
- Preserve `trekking_*`, `TREKKING_*`, class names, slugs, metadata and text domains.
  Client branding changes presentation; it is not a data migration.
- Use local skills below as applicable. Examples about other workspace projects
  are historical context; this repo's discovered model takes precedence.
- Read docs/CUSTOMIZATION.md before overriding templates, especially booking controls.
- Booking means a pending request, not payment or guaranteed seats. For new
  transactional work read docs/BOOKING.md and the booking skill first.
- Do not add WordPress core to the outer framework Git repo. The independent
  client runtime repo includes core. Never commit wp-config.php, credentials,
  uploads, logs or reference trees to either repo.
- Optional reference revisions live in dev-references/manifest.json; fetch with
  `npm run references -- <name>`. Reference repositories are read-only context.
- New company work starts with PROJECT-BRIEF.md. Do not invent operator facts,
  contact details, review quotes, imagery rights, prices or availability.

## Local skills

All skill paths are relative to this repository:

| Task | Read |
| --- | --- |
| Whole website from a description or supplied design | `.agents/skills/trekpress-project/SKILL.md` |
| Content discovery and trek features | `.agents/skills/trekking-website/SKILL.md` |
| Template rendering and asset integration | `.agents/skills/wordpress-theme/SKILL.md` |
| Portable data/admin/plugin changes | `.agents/skills/wordpress-plugin/SKILL.md` |
| PHP validation and domain logic | `.agents/skills/php-development/SKILL.md` |
| Tailwind build and responsive implementation | `.agents/skills/tailwind-frontend/SKILL.md` |
| Visual hierarchy and interaction design | `.agents/skills/travel-ui-design/SKILL.md` |
| Reservations, pricing and payments | `.agents/skills/trekking-booking/SKILL.md` |
| Concrete sensitive endpoint/security changes | `.agents/skills/wordpress-security/SKILL.md` |
| Measured performance work | `.agents/skills/wordpress-performance/SKILL.md` |
| Requested review | `.agents/skills/wordpress-code-review/SKILL.md` |

## Required verification

For requested SQLite-to-MySQL migration read docs/SQLITE-MYSQL.md. Use db:convert
for supported SQLite Integration 3.x schemas, verify an isolated empty-target
import with db:verify, then test the actual WordPress runtime. Preserve source
config/engine and private backups. Never skip unsupported objects, commit private
bundles or treat export alone as verified migration. Live hosting/import stays
manual unless explicitly requested otherwise.

For framework changes run `npm run build`, `npm run check` and `npm test`.
For client projects build with `npm run project:build -- --project <slug>`, run
`npm run project:check -- --project <slug> --lint` and real project/WordPress tests;
run `npm run package` for a deliverable. Commit compiled CSS with source changes.
For behavior changes, use a disposable WordPress installation and follow
`docs/QA-CHECKLIST.md`. Report actual runtime/browser checks and unavailable tools.
Do not claim a running WordPress integration test from syntax tests alone.
