# Build sections that clients can manage

Read this for every website build: a new design from a brief and integration of
an existing design/theme. A finished section includes its editing experience,
working frontend, verification and a plain-language explanation for the client.
Follow [the content lifecycle](CONTENT-WORKFLOW.md): admin controls first, saved
content import second, frontend rendering third. Clearing or removing saved content
hides it, with no default copy/images/cards and no automatic reseeding.
For recommended/popular cards use [shared record selection](CONTENT-COLLECTIONS.md):
search, add/remove and drag/keyboard reorder central records. Editing their main
content updates every card; clients should not maintain duplicate links or images.

## Two starting points, one completion rule

- New design: turn the brief into a concrete page/section plan, establish the visual
  direction, then implement and present header, hero, each planned section and footer.
  Review against the brief and agreed direction; do not claim an exact reference match.
- Supplied design: inventory and reproduce the actual sections in their order,
  following DESIGN-INTEGRATION.md for screenshot comparisons and preservation.

Both default to section review. Finish the current section's code, editable data,
responsive behavior and checks before requesting review. Await the client's review
before the next dependent visual section; continue independent work when useful.
Never infer approval from silence. Explicit autonomous delivery removes waiting,
not self-review, admin verification or concise progress updates.
This rule applies anew to each page/template, including trek detail, destination
and blog pages. Record that page's section inventory and complete each section's
editing/data/rendering checks and review before its next dependent section.

## Map the editor before writing section markup

Use PAGE-TEMPLATES.md to keep each designed page's template entry and WordPress
record connected. The agent normally creates/assigns them, verifies the route and
explains the actual Pages → Template → save steps so clients can manage pages
themselves. Preserve special homepage/posts/archive routing and existing content.

Read BACKEND-DECISIONS.md to choose the data model and implementation for each
missing feature. The starter does not complete every client's backend. The agent
may extend it, add genuinely new CPTs or a focused plugin, or configure a necessary
existing/third-party integration. Test every dynamic feature using that guide;
an existing field/plugin or a successful build is not proof the feature works.

Inventory existing plugins, fields, menus, options, theme support and editor tools.
Create an editing map in ADMIN-GUIDE.md. For every client-owned heading, paragraph,
image/alt text, link/button, contact, repeatable card, record relationship and
agreed layout option, specify its one source, editor path, field label and save action.
Do this as each section is implemented, not as a cleanup task after visual approval.

Reuse native WordPress controls first, then existing TrekPress/plugin interfaces.
Extend the current plugin or a focused client plugin for missing portable content;
put theme-specific display controls in the active theme. Install another plugin
only for a concrete gap: inspect current official documentation, compatibility,
maintenance, licensing/cost and asset impact; configure and test it rather than
merely listing its name. Do not install duplicate form, SEO, field or page-builder
systems. Ask for paid-service decisions or missing credentials only when needed.
Do not force a commercial field plugin for simple native controls.

For an existing theme, preserve its functioning editors and stored content. A block
theme uses its Site Editor/patterns where appropriate; do not promise classic
Appearance → Menus/Customize paths that its interface does not provide. Classic
themes use Menus/Customizer. Inspect the actual screens before documenting paths.

| Content | Preferred ownership/editor |
| --- | --- |
| Site title and tagline | Settings → General; native Site Identity controls |
| Logo | Native custom logo / active theme's identity controls |
| Header/footer navigation | Native menu locations for classic themes; Navigation blocks for block themes |
| Public email, phone, address, hours and social links | Shared plugin-owned company details; connect all occurrences |
| Hero/section text, media, buttons and repeated editorial rows | Existing page editor, named page fields or native blocks that suit the active theme |
| Treks, itinerary, prices, destinations, departures, FAQs and testimonials | Existing TrekPress records and relationships |
| Section visibility/order, variants, column counts and other agreed layout controls | Constrained active-theme/editor controls that preserve the design |

The starter includes only the baseline controls listed in ADMIN-GUIDE.md. New
client-specific sections need their own real fields/editor integration. Do not
describe an instruction file or an unconnected setting as an implemented editor.

## Make editing easy and predictable

Use clear group names such as Header, Homepage → Hero, Featured Treks and Footer.
Give fields meaningful labels, concise help text, image size/crop guidance and link
examples. Reuse Media Library pickers and real post/page selectors. Use repeaters
for repeatable content, with add/remove/reorder when required by the design.
Avoid huge ungrouped settings pages, raw JSON/HTML, PHP edits and duplicate fields
for the same company information. Preserve existing values during upgrades.

Clients should update routine content without editing source or rebuilding CSS.
Store media as attachment IDs and resolve URLs/sizes at render time where possible.
Use bounded queries and finite layout choices mapped to literal CSS classes. Native
Customizer refresh/postMessage or the theme's existing preview system should show
changes predictably. Keep structural design constraints deliberate; do not expose
arbitrary CSS, executable scripts or unlimited values as an editing solution.

Use capabilities, nonces, Settings API or metadata save checks, strict input shapes,
sanitization and contextual escaping. Give the intended staff role only the needed
access, verify it, and document who can edit what; do not grant everyone administrator.
Company details are public editorial data, not credentials or traveler records.

## Finish and demonstrate each section

1. Connect all routine client-owned content and the agreed layout controls to real
   WordPress data. No hardcoded client copy, image URLs, contact details, social
   links or fake functional buttons. Ordinary UI labels can remain translated strings.
2. Use synthetic edits to save, reload the admin screen and check the frontend as
   a logged-out visitor. Verify the edit changed the intended element, did not alter
   unrelated sections and persisted after refresh. Test supported staff access and
   denied access where relevant. Restore test content afterwards.
3. Check clearing optional values, long text, missing images, repeaters and every
   offered layout/visibility state at mobile and desktop sizes. Blank values should
   hide optional content or show a useful deliberate fallback, never fake company facts.
   Verify invalid inputs and stale cache behavior. A routine edit must not need a build.
4. For supplied designs, compare against the reference; for new designs, review
   against the brief and agreed direction. Fix issues before asking the client.
5. Update ADMIN-GUIDE.md and PROJECT-PROGRESS.md with actual paths, role, save action,
   verification/evidence, limitations and review decision. A section lacking usable
   admin controls is unfinished even if its screenshot looks correct.
6. Follow GIT-WORKFLOW.md: commit/push the completed section or verified fix to the
   supplied project repo before presenting it. Report actual commit/branch/push or
   blocked status; prompt for missing access if needed. A push does not approve the design.
7. Present a short update: what is complete, the preview, where to edit its content
   and how to save, what was verified and any material gap, then the review request.
   Explain only fields relevant to this section; do not dump the complete manual.

Example after completing a classic-theme header:

> The header is ready at [preview]. Change the logo in Appearance → Customize →
> Site Identity. Edit navigation in Appearance → Menus and assign Primary Menu.
> Change the button in Appearance → Customize → TrekPress Sections → Header.
> Click Publish in the Customizer or Save Menu in Menus. I checked saved changes
> on mobile and desktop. Please review the header before I build the hero.

Use this example only when those actual controls and checks exist. Each completed
section gets its own accurate editing explanation. Routine tool updates need not
repeat the guide, and an autonomous delivery preference must not trigger a pause.

## Handover

Before handover and after EACH page, apply QA-CHECKLIST.md's full-page acceptance
checkpoint. Demonstrate saved edits and removals on the assembled page, test its
functions and design, fix/retest issues and report page-level evidence. Present
the whole-page preview for client review; record approval separately from section
approvals. Autonomous delivery retains self-review and marks client review pending.

Deliver ADMIN-GUIDE.md with the complete actual editing map, safe media guidance,
role-specific access, a short update walkthrough, backup/rollback contact and any
remaining limitations. Link it from the handover. Verify the complete assembled
site after shared content/layout changes. Do not claim a fully editable client
website while any routine content still needs a developer change.

WordPress references: [Customizer controls and settings](https://developer.wordpress.org/themes/classic-themes/customize-api/customizer-objects/),
[Settings API](https://developer.wordpress.org/apis/settings/).
