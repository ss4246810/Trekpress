# Integrate a supplied design with TrekPress

Users can provide an existing WordPress theme, HTML/CSS/JS files, screenshots,
brand assets or an accessible design link. Put local references in `design-reference/`
or use the source path/link supplied by the user. That directory's inputs are
ignored by Git; copy only approved final assets into the deliverable.

Read CLIENT-EDITING.md for admin editing and client communication requirements.
These apply alongside visual matching; a section is complete only when both work.
Read CONTENT-WORKFLOW.md: build the section editor, import the reference's content
into real WordPress records/fields, then reproduce the design using saved values.
Never retain reference copy as a frontend fallback. Clearing/removing admin content
must hide it and must not be undone by imports, setup or reactivation.
For recommended/popular trips, blog and destination cards, follow
[CONTENT-COLLECTIONS.md](CONTENT-COLLECTIONS.md). Match reference cards to real
records, select them in reference order, then render their central saved fields
and permalinks. Do not implement these as separate image/custom-link repeaters.

## Match the supplied design

Reproduce the supplied layout and visual identity; do not turn an exact-integration
request into an "inspired by" redesign. Inspect source styles, fonts, asset files,
reference dimensions, page variants and interaction states first. Record the
reference revision and discovered sections in PROJECT-PROGRESS.md. If only a
desktop reference exists, label the mobile layout as an adaptation rather than
claiming a match to an unseen mobile design.

If a requested or required page is missing from the supplied design reference
(for example, an inner page, archive, single trek, destination, blog, about or
contact template not provided in `design-reference/`), do not leave it unstyled
or stall waiting for another mockup. Design and build that remaining page on the
basis of the previously established design pattern—reusing the exact same color
tokens, typography, spacing, header/footer, card components, buttons and section
rhythm—connect it to editable WordPress data, follow the project's `review_mode`,
and record it in `PROJECT-PROGRESS.md` as derived from the established design
pattern rather than claiming a supplied reference existed.

Resolve shared typography and assets with PERFORMANCE.md before fine visual
comparison. A fallback font, different image crop or placeholder copy can alter
line wrapping and section geometry; record those differences explicitly.

## Work section by section automatically

The agent initiates this workflow; the client should not need separate prompts
for the header, hero, fonts, CSS build or comparison.

### Apply the same quality checkpoints to every page

The homepage is not the only section-based task. Repeat the full workflow for
each designed page/template: single trek, destination detail, destination/trek
listing, blog detail/archive, About, Contact and any other requested route.
Switching pages never switches to a whole-page implementation/review shortcut.

Before editing the next page, inspect its own reference and record its actual
sections, interactions, source content, data/admin mapping and viewport variants.
Identify the exact page/template/URL and current section in PROJECT-PROGRESS.md.
Do not reuse the homepage inventory as the plan for a different design.

For example, a trek detail reference might contain a gallery, summary/pricing,
overview, itinerary, departures, inclusions, FAQs and related treks. A destination
reference might contain a hero, introduction, filters, trek listing and practical
information. These are examples only: follow the actual reference order and do
not insert sections the supplied design does not contain. A sidebar, sticky
booking panel, tabs and mobile variants need explicit interaction checkpoints
alongside the sections they affect; do not postpone them to final page cleanup.

Complete one section's real admin controls, imported content, frontend layout,
responsive/interaction checks, saved-edit/removal tests and reference comparison
before presenting it. In section-review mode await that section's review before
the next dependent section, on every page. Autonomous mode changes waiting only;
it still requires per-section implementation, evidence and progress updates.
Never use one full-page screenshot or a bulk template commit as evidence that
every section has been checked. Reuse verified shared header/footer components,
but recheck their appearance and behavior in the new page context.

At page completion, compare the assembled rendered page output against the
supplied design reference (or, for pattern-derived pages missing from
`design-reference/`, against the previous design reference and approved pages)
for section transitions, spacing, typography, colors, sticky/sidebar behavior
and navigation. Fix any visual drift before presenting the page. Test
representative records with different content lengths and optional/empty states
when a template serves many records. Keep per-page status: a finished homepage
does not make destination or single templates complete. Preserve earlier approved
work and resume the actual next unfinished section instead of rebuilding entire
pages.

1. Inventory the reference and establish shared containers, tokens, licensed local
   fonts and the asset/build pipeline. Create the section plan in PROJECT-PROGRESS.md.
   Preparing that plan is followed by implementation, not a request for permission
   to perform every routine coding action.
2. Implement the header first, then the hero, then each actual reference section
   in order, then the footer. Use the reference's sections rather than inserting
   generic travel sections. For every additional page, repeat this section-level
   sequence using its own recorded reference inventory and review checkpoints.
3. For each section, connect the actual TrekPress data, admin editing controls and
   interactions as it is built. Map every routine content item and agreed layout
   choice to a usable editor; verify a saved edit reaches the public page. Preserve
   exact supplied assets, alignment, dimensions, spacing, font
   weights, colors, borders, shadows, image crops and visible states. Extract
   reusable parts without changing their appearance.
4. Run the active theme's CSS build. Open the real WordPress preview, wait for
   required fonts/images, and capture the section at the reference's viewport and
   consistent zoom/device scale. Compare with a reference crop, side-by-side view
   or overlay. Check computed typography, line breaks and geometry, not just a
   subjective impression. Fix visible discrepancies before presenting the section.
5. Also inspect narrow widths, wrapping, keyboard/focus states and any menu, sticky,
   expanded or form/error states that apply. Record which reference variants were
   provided and which behaviors were inferred. Check that asset changes did not
   add duplicate loads, oversized media or new layout shifts.
6. Commit/push the completed section or verified fix using GIT-WORKFLOW.md; report
   actual commit/branch/push or blocked status and request missing access if needed.
   Present the completed section with a preview URL, reference/preview screenshot
   evidence, a short comparison result and any remaining differences. Keep detailed
   measurements and saved-edit evidence in PROJECT-PROGRESS.md. Explain the actual
   admin path/fields and save action for this section, update ADMIN-GUIDE.md and
   give the client a concise review request.
   Do not make the client discover obvious mismatches that the agent can already fix.
7. In the default **section review** mode, wait for client approval or corrections
   before the next dependent visual section. Continue useful independent work
   where possible. Record actual decisions; silence and elapsed time are not
   approval. Apply requested corrections and compare again before resubmitting.
8. If the user explicitly chooses **autonomous delivery**, perform the same
   self-comparison and updates, but continue without waiting for client approval.
   Mark client review pending. Do not keep asking whether to continue after that
   preference is already established.

These are review checkpoints for tangible output, not repeated technical setup
permissions. A missing reference/browser tool means the visual match is unverified;
do not manufacture screenshots or claim pixel-perfect integration. Request missing
source access only when needed and report exactly which comparison is unavailable.

## Protect earlier approvals and review the complete page

For trek detail designs, follow CONTENT-WORKFLOW.md's complete-trek preview rule.
Populate one representative record's real admin fields and relationships before
comparison; a minimal sample card is not a full-page preview. Show the exact record
edit path and URL, and apply the same section-level checks to every designed part.

After a shared font, token, CSS rule or component changes, recheck affected approved
sections. If the appearance changes, record the change and reopen their review;
do not silently invalidate a previously approved header while styling the hero.
Refactors with verified unchanged output do not need repeated client approval.

After section reviews, compare the assembled page: container alignment, transitions,
spacing between sections, header/hero offsets, footer, navigation and responsive
behavior. Test dynamic content, real links, empty states and pending booking flow.
Run performance checks from PERFORMANCE.md and record remaining reviews/gaps.
This is required after every page, before its completion report or the next
dependent page, using QA-CHECKLIST.md's full-page acceptance checkpoint. Test the
assembled page's applicable interactions and saved admin behavior, fix defects,
rebuild/retest affected parts and present actual page-level results. Section
approvals do not substitute for page-level acceptance. In autonomous mode continue
after verified self-review while recording client approval as pending.

## HTML, CSS and JavaScript

Inspect routes, components, assets, interactions and the build tool. Convert the
supplied layout into the classic theme's templates and reusable parts. Replace
hardcoded trek data with `trekking_*` helpers or bounded WordPress queries. Use
WordPress media URLs and APIs for supplied images. Preserve existing CSS/JS when
needed for the design; introduce Tailwind for new surfaces without rewriting
working behavior merely to satisfy a preferred toolchain.

## Existing WordPress theme

Keep its identity and files. For new project integration, copy its actual source as real files into
`projects/<slug>/wp-content/themes/` and activate its actual slug using the local
WP-CLI. Keep TrekPress Core active; the default TrekPress theme is optional.
Setup reruns retain the active custom theme after the first completed bootstrap.

Inventory existing post types, metadata and integrations. If it already owns a
trip model, map and migrate deliberately instead of creating duplicate records or
renaming keys blindly. A visual integration alone must not discard its existing
business features. Use a child theme when that is the appropriate update boundary.

The supplied theme's root `single-trek.php`, `archive-trek.php`,
`single-destination.php` and `archive-destination.php` can render its own design.
Alternatively use `trek-templates/<filename>.php`. Child overrides win before
parent overrides; plugin templates are the fallback. The booking form can be
restyled in `trek-templates/booking-form-template.php`. Keep field names/IDs and
selectors consumed by the plugin JS, or update and test both ends together.

A block theme or SPA needs its own deliberate rendering/data adapter. Do not
claim that copying classic PHP templates automatically integrates those systems.
Keep the requested frontend stack where feasible and explain concrete limitations.

## Screenshot or visual design reference

Derive layout, typography, spacing, color and component states from the supplied
reference. Implement responsive templates with actual TrekPress content. A
screenshot is not source code: check mobile behavior, keyboard operation and
missing/error states that it does not show. Access private design links only with
available authorization; request an accessible export if the source is unavailable.

## Data and behavior to connect

| Visible component | Existing interface |
| --- | --- |
| Trek listing/card | `trek` query; `trekking_get_trek_price()`, `trekking_get_trek_duration()` |
| Destination | `destination` records and `trek_destination_ids` relationship |
| Detail/itinerary | `trekking_get_trek_meta()`, `trekking_get_itinerary()` and related helpers |
| Dated departures | `trekking_get_upcoming_departures()` |
| Booking action/form | `[trek_booking_form]` and its template/JS contract |
| Reviews/FAQs | Supplied testimonials and FAQ records, not invented endorsements |

Read CONTENT-MODEL.md and actual helper definitions for signatures and return
shapes. If the new active theme has its own build, run that build too and ensure
TrekPress checks include its files. Verify rendered records, not static mock cards.
