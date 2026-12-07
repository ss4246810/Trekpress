---
name: trekpress-project
description: Build a complete trekking website from a company description or integrate supplied HTML, screenshots, design references, or a custom WordPress theme with TrekPress. Use for end-to-end project setup and implementation in this repository, not isolated plugin fixes.
---

# Build a TrekPress project

This workflow is agent-neutral. Native skill discovery is optional: read this
file and its relevant references directly. Use your agent's own file, terminal,
browser and user-input facilities; see docs/AGENT-COMPATIBILITY.md for entrypoints
and capability checks. The same setup/build/test commands apply across agents.

## Choose the requested outcome

Read SESSION-HANDOFF.md and docs/SESSION-CONTINUITY.md first for existing work.
Verify repository/dirty files, source paths, runtime/data and actual progress;
resume the recorded next step rather than rebuilding approved sections. Preserve
user decisions and pending reviews across sessions or agent switches. Checkpoint
files, progress, test results and precise next action after meaningful milestones,
before pauses/switches/stops and anticipated limits. Save WordPress data/media
privately when needed; follow established commit/push permissions, not assumptions.

Read `AGENTS.md`, the user request, `PROJECT-BRIEF.md` and `docs/AI-WORKFLOW.md`.
Record supplied requirements in the brief yourself; a blank brief is not a reason
to stop. Inspect the source before choosing new-build or design-integration work.
Ask for blocking information and the Git/review choices required below; continue
read-only discovery while required project identity/history choices are pending.
Independent implementation can continue after that startup checkpoint is satisfied.
Leave absent company content empty; use editable, clearly labeled samples only
when requested, never as template fallbacks. Do not invent
operator facts, testimonials, credentials, prices or availability.
Record review mode and the discovered page/section inventory in
`PROJECT-PROGRESS.md`. Both new builds and supplied designs default to section review;
honor an explicit user request for autonomous delivery instead of waiting.

## Establish client Git preferences

Read `docs/GIT-WORKFLOW.md`. Inspect Git status/remotes and existing .gitignore
before changing them. At each implementation task, verify the recorded project
identity and history destination. Reuse answers already established. If unknown,
ask for a project name and existing repo URL, new owner/name/visibility, or explicit
local-only choice; wait for that answer before setup or implementation. Record the
answer/source in PROJECT-BRIEF.md and maintain the task record in PROJECT-PROGRESS.md.
Read-only inspection may continue while waiting. Automatically exclude standard generated/private files;
ask once which additional files should remain local and confirm the destination
only if not already established. A supplied project destination URL authorizes normal
commits/pushes unless the user explicitly limits them; do not leave that pending. Show
concrete proposed exclusions so the client need not write ignore patterns.
After the required startup record is established, continue local work while optional
exclusion answers are pending. Keep unreviewed private
inputs unstaged and verify the actual destination before each push.
Reuse prior answers/authorization; autonomous visual delivery does not choose a
remote by itself. The supplied client destination establishes normal source
publication; record that and any explicit restrictions in PROJECT-BRIEF.md.
Check private-repo access early. Deliver the runtime website to the client's main branch.
Do not use agent-named or migration branches as final delivery. Safely reconcile
existing main history and the private branch record; never force-push. Protected
main may require a PR, whose merge must be verified before claiming delivery.
After each completed section or verified fix, run
relevant checks, then use project:publish (or git -C projects/<slug>) to commit
only that runtime repo and push before its review
update. Report the actual commit/branch/push result. If blocked, immediately explain
the error and request missing access; track unpushed work instead of silently
leaving it local. See GIT-WORKFLOW.md for protections and branch/PR handling.

## Establish a working preview

Inspect available database services and authorized access first, following
AGENTS.md's database rule and docs/AI-WORKFLOW.md. Prefer a dedicated MySQL/MariaDB
database when usable; preserve the database of an existing WordPress installation.
Pass new local MySQL settings through TREKPRESS_DB_*; ask for missing database access or create the dedicated database when authorized;
choose SQLite explicitly if that is intended. Record the choice without credentials in the brief.
Read docs/PROJECT-WORKSPACE.md. For a new client site use
`npm run setup -- --project <slug> --name "<site name>" --repo <client-url>` with
chosen database settings. Missing MySQL access needs a user-created database or
authorized --create-database; SQLite requires explicit --database sqlite.
The actual site is projects/<slug>/, containing full WordPress core and copied
project theme/plugins, with an independent client Git repository. Edit and build
those real files. The outer clone retains skills, tooling, brief/progress/handoff;
never publish that framework root or its history as the client's website.
Add --demo only for a requested synthetic preview. Reruns retain project source,
data and active theme. Existing legacy sites need a backed-up migration rather
than reinstallation; --project does not overwrite/adopt an unowned directory.
Record both paths and the inner client Git branch in the brief/handoff.
Fetch relevant optional source references yourself with
`npm run references -- <reference-name>` when they help; do not require the user
to fetch or read every reference before implementation.

## Implement the project

Read docs/PAGE-TEMPLATES.md. Plan a dedicated entry template for each designed
editorial page, create/reuse its WordPress record, assign its named template and
connect navigation. Preserve special homepage/posts/archive routing. If a
remaining required page is missing from a supplied design reference, design and
build it based on the previously established design pattern (matching its tokens,
typography, components, spacing and header/footer) and record it as pattern-derived.
Record the page/file/URL/assignment map and verify actual rendering and saved edits. Tell the
client the exact create/edit/template-selection/save steps for each page; perform
the setup yourself unless manual setup was requested or access is unavailable.

Read `docs/BACKEND-DECISIONS.md`, `docs/CLIENT-EDITING.md`, `docs/PERFORMANCE.md`
and `docs/CONTENT-WORKFLOW.md`. For each section, implement the admin editor first,
import supplied/approved content into saved WordPress sources, then render only
those sources. Clearing/removing content hides its element or empty section; never
replace it with hardcoded defaults or reseed it. Verify importer reruns preserve
client edits and deletions as well as testing save/clear/remove/restore publicly.
Use the performance skill for every website build. Implement each section with its admin editing controls,
verify saved edits on the public page and maintain ADMIN-GUIDE.md. Reuse existing
WordPress/plugin editors and extend them for concrete gaps; add another plugin
only when needed and after checking compatibility, licensing and performance.
TrekPress Core may not cover the requested backend. Choose and implement the
appropriate model and code owner for each gap: page fields/blocks, metadata,
options, taxonomy, genuinely new CPT, plugin extension/project plugin or a suitable
integration. A CPT belongs in a plugin when its data must survive theme changes.
Read the plugin skill for backend implementation and the booking skill for any
payment/inventory work; preserve their lifecycle and transactional requirements.
Do not ask the client to make routine technical choices. Record material decisions
and per-feature acceptance checks in PROJECT-PROGRESS.md. Test every dynamic
feature, not just the bundled baseline; incomplete tests mean incomplete delivery.
Routine client content must not require code changes or a CSS rebuild. Resolve
shared fonts/assets before visual comparisons; obtain only required licensed font
files, serve them locally and keep CSS source-driven and compiled. Measure resource
costs and behavior; do not promise a speed score from code inspection.

For a new design, read the theme, Tailwind and travel UI skills as needed. Implement
the brief in the theme using the actual plugin data contract. Create and populate
pages/menus through WordPress APIs or the local WP-CLI; do not give the user admin
chores that the agent can complete with the available tools. Work header, hero,
each planned section and footer in order. Complete the frontend and admin editing
experience, check responsive output against the brief/agreed direction, and present
it for client review before the next dependent section. In every completed-section
update explain the actual admin path/field and save action in plain language,
with the preview, verification and any gaps. Honor autonomous delivery instead of
waiting when explicitly requested; never invent an exact reference for a new design.

For supplied design/theme work, read `docs/DESIGN-INTEGRATION.md` before modifying
files. Inventory source format, assets, template ownership, build system and any
existing content model. Reuse the supplied design and preserve its working behavior.
Apply the same section-level workflow to every page/template, including single
trek, destination detail/listing and blog routes. On each page switch inventory
its actual reference sections and record the current page/URL/section. Never skip
to bulk whole-page implementation after finishing the homepage. Autonomous mode
still requires section-level verification and evidence. Recheck the assembled page
and shared components after its sections are complete.
Apply docs/QA-CHECKLIST.md's full-page acceptance checkpoint after EVERY page,
for new designs and supplied designs alike. Exercise actual applicable functions,
saved admin changes/removals, routes and responsive states; compare the assembled
design and recheck shared-component regressions. Fix and retest before presenting
the page preview, actual checks, remaining gaps and verified main checkpoint.
Keep client approval separate; autonomous mode still requires this page review.
Work in reference order: header, hero, each remaining section and footer. For each,
implement, connect real editable data and verify saved admin changes, build,
compare screenshots at matching viewports and fix observed differences before presenting the result. Update PROJECT-PROGRESS.md
with evidence, admin field mappings, remaining mismatches and the review decision.
Explain where the client edits this section and how to save alongside its preview.
Default to awaiting the client's review before the next dependent visual section; continue independent
work where useful. When asking at a checkpoint, explain that the supplied-design
review mode in this skill and docs/CLIENT-EDITING.md is the reason, and link
the applicable instruction. In autonomous mode, continue after self-review and mark
client approval as pending. Never invent approval or claim an unverified exact match.
If the pause follows this skill's default rather than an explicit client review
request, name/link this SKILL.md and briefly quote its checkpoint instruction.

Connect visible trip cards/details/departures/forms to actual TrekPress records.
Prepare one representative complete trek preview following
docs/CONTENT-WORKFLOW.md's demo guidance. Reuse a suitable supplied record or make
one clearly labeled local demo when needed, populate the actual design's admin
fields and relationships, and show its edit/preview links. Verify the detail page
section by section and its selected cards. A setup --demo seed alone is insufficient.
Keep sample data out of live migration and real booking/email flows.
When SQLite data must move to MySQL hosting, follow docs/SQLITE-MYSQL.md and use
db:convert for supported Integration 3.x schemas, then db:verify against a separate
empty-target import and real WordPress runtime checks. Export alone is not verified
migration. Never omit unsupported objects or change the working site's engine;
keep private bundles out of Git and leave live hosting/import to the user.
When the supplied design contains real trek or other content, extract and import
it into the correct WordPress records/fields, not only static templates. Map
supplied trek titles, images, durations, prices, itineraries and destinations to
existing fields/relationships; do not invent missing details. Follow
docs/CONTENT-WORKFLOW.md for identity mapping, imports and preservation of edits.
Read docs/CONTENT-COLLECTIONS.md for all record-driven sections. Build or reuse
searchable trek/post/destination/term selection with add/remove and drag/keyboard
ordering. Store references; fetch saved content and actual permalinks. Do not
duplicate photo/custom-link cards or turn empty selections into show-all queries.
Verify source edits propagate, exact order persists and removals hide.
A supplied theme may remain the active theme; preserve its name and text domain.
Do not rename TrekPress storage keys or register a competing trip model.

Keep layout and brand in the theme and portable behavior in the plugin. Use
`docs/CONTENT-MODEL.md` and `docs/ARCHITECTURE.md` for interfaces, template lookup
and JS form selectors. Booking is a pending request, not a payment/inventory system.

## Finish with a working result

Before ending or handing off unfinished work, update SESSION-HANDOFF.md and the
progress/task records. Verify what is saved locally/committed/pushed and backed
up, note uncommitted source and missing artifacts, and provide the resume prompt.
Never call unfinished work complete merely because a session limit is near.

For a client site run project:build, project:check --lint and relevant real
WordPress/browser/feature tests against projects/<slug>. Framework npm run check
and npm test cover the starter/tooling and do not replace those client checks. For a custom active theme, adapt the WordPress assertions to that theme
rather than switching away from the supplied design just to pass a default-theme test.
Start the preview with `npm run start -- --project <slug>` in a persistent
terminal; run the actual project theme build/watcher for styling. Verify the URL actually responds.

Return the preview/admin URLs, local login location (`.cache/projects/<slug>/site.json`),
implemented pages, ADMIN-GUIDE.md, verification of saved edits/staff access and
any material gaps. A section without usable editing controls remains unfinished.
Keep credentials out of Git.
Before an authorized commit/push, inspect staged files/diffs, confirm required
assets remain included and verify the actual push destination and branch. Report
the commit and push status honestly. Do not send client code to framework upstream
merely because that remote was inherited by the clone.
Continue through implementation subject to the selected review checkpoints; a plan
or static mockup alone is not completion. Recheck approved sections when shared
fonts, tokens or components change their appearance, then check the assembled page.
Default delivery ends with the tested project source/compiled assets pushed to
the supplied client repository from its independent site folder, with manual hosting steps from docs/LAUNCH.md.
Write the exact theme/plugin mapping and cPanel/Plesk/other-panel connection steps
in the README/handover. The user configures hosting, domain, database/media and
manual deployment. Do not ask for hosting credentials, require staging or configure
live automation as part of ordinary development. Separate explicit hosting work
can expand that scope. Final handover must identify the delivered commit/branch,
actual tests and any remaining limitations/unpushed work. Never silently stop with
only a local commit when the client supplied a repository destination.
