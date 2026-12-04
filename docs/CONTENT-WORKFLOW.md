# Admin content is the source of the website

Apply this to new websites and supplied designs, one section at a time. The agent
sets up the editor and populates WordPress; the client should not need to enter
all the reference content manually. This is a required implementation workflow,
not a claim that the starter already contains every client's fields or importer.
For trek, blog, destination and taxonomy card sections follow
[CONTENT-COLLECTIONS.md](CONTENT-COLLECTIONS.md): select and reorder existing
records instead of maintaining separate photo/title/custom-link copies.

## Build the editor, import content, then render it

1. Inventory the section's actual text, images, alt text, links, buttons, cards and
   record relationships. Map each to one WordPress source and its real admin path
   in the editing guide. Reuse existing content and fields before adding more.
2. Create or extend the usable admin controls and their secured save handlers.
   Choose page content/blocks, metadata, settings, menus or existing CPTs according
   to BACKEND-DECISIONS.md. Keep portable content in a plugin and presentation in
   the theme. Do not duplicate a trek's data in a second homepage-only record.
3. Populate those saved sources through WordPress APIs, WP-CLI or the existing
   editor. Import the supplied design's actual content and approved assets, create
   the needed records, connect relationships and save page/template assignments.
   Use Media Library attachments where appropriate. For a new design, save the
   supplied or approved copy the same way. Ask for missing facts; leave unavailable
   content absent. Use clearly labeled sample content only when requested, stored
   as editable records, never as template defaults.
4. Render only those saved values or selected published records. Templates contain
   layout, escaping and query logic; they must not contain an alternative copy of
   the client's text, images, links or cards. No hardcoded reference markup may
   remain behind the editable controls. Build and visually compare the section
   after its real data is populated.
5. Test a saved change, clearing/removal and restoration before review. Explain
   the exact editor path, field and save action. Record the checks and any missing
   content; publish the verified section to client main as usual.

## Import real data from the supplied design

If the reference contains content, the agent must feed it into WordPress after
the corresponding editor exists. Do not ask the client to retype available data.
Extract from accessible HTML/source files; transcribe legible screenshot content
carefully and request clarification for uncertain text, amounts or units.

| Supplied design data | Saved WordPress source |
| --- | --- |
| Trek title, overview, duration, price, itinerary, inclusions and images | Existing trek record, supported metadata and Media Library attachments |
| Destination, region, difficulty or season | Existing destination records/taxonomy terms and real trek relationships |
| Blog title, article text, image and categories | WordPress post, attachments and taxonomy terms |
| Header/footer, company details and page-section copy | Appropriate existing menus, shared settings or page fields |
| Recommended/popular cards | References to the imported or matched main records, in the design's order |

Match existing records before creating new ones, keep a source-to-record mapping
and verify saved values through admin and public output. Create missing controls
for real model gaps; do not discard supplied content because the starter lacks a
field. Preserve exact known amounts/units and add currency support deliberately
if required; never treat a different currency as USD. Leave missing itinerary,
dates, prices or availability absent rather than inventing bookable trip facts.
Resolve conflicting source values and protect existing client edits. Import each
section's needed data before its visual comparison, with safe reruns as below.

## One complete trek for client preview

For a trek website, prepare one representative, fully editable local trek so the
client can inspect the complete designed detail page rather than only empty fields
or a homepage card. Reuse a suitable existing supplied trek first. Do not replace
its real content or create duplicate records just to call something a demo.

Match the actual design's sections: for example gallery, summary, overview,
highlights, day-by-day itinerary, inclusions/exclusions, facts, map/video, FAQs,
related treks and departure/pricing display where present. These are examples;
do not add sections absent from the reference. Extend missing admin controls and
populate their saved fields/relationships through WordPress APIs. A bare setup
`--demo` record is not evidence that this design-specific full preview is complete.

Use actual supplied content and authorized assets. If there is not enough content
for a full preview, use a separate explicitly labeled demo record with clearly
identified fictional sample values for missing fields, unless the client requested
real-content-only work. This is permission for local preview fixtures, not for
invented facts in real trek records. Track its stable ID and sample fields in the
progress record; preserve it on reruns without duplicating or refilling cleared
values. Never fabricate customer endorsements, actual seat availability or operator
claims. Any sample departure/price is visibly test-only, not a bookable offer.

Keep demo-only records out of live publication and real booking/email flows.
On the local preview, use an authenticated preview or an explicitly local-only
published demo if needed for listing checks. Before a live data migration, remove
or exclude demo records and their selections, or replace samples with confirmed
content and verify every relationship. Do not silently promote fixtures to live.

Show the client the exact admin edit path and preview URL. Review the page one
section at a time, verify edits/removals publicly and verify its card in the
selected homepage/destination lists. Demonstrate changing at least one field,
removing an optional element and saving reordered data where supported; restore
the fixture afterward. The client must be able to reproduce these updates without
code changes. Missing sections, fields or checks remain explicit pending work.

## Empty means hidden

- A cleared heading, paragraph, image or link stays absent. Do not display the
  reference copy, demo content, a stock image or a generic company detail instead.
- Render a button only with its required saved label and usable URL. Render a
  card only when its required saved data exists. Do not leave empty anchors,
  broken images, blank decorative wrappers or unnecessary spacing.
- Filter repeaters and queries to eligible saved records. An empty selection or
  removed/trashed/unpublished record must not trigger a query for unrelated posts
  or recreate demo cards. When a section has no renderable content, hide its wrapper.
  Removing one optional field must not hide other valid content in that section.
- Preserve explicit blank values in save handlers and repeaters. Distinguish a
  missing field from intentionally cleared data; do not substitute defaults using
  PHP truthiness or treat a valid numeric zero as absent. Validate typed data.
- Editor help and field placeholders are allowed, but must not become saved or
  public content automatically. Translated interface text, validation errors,
  accessibility labels and template-file resolution are separate from client copy;
  keep those functional without inventing replacement editorial content.
- In project templates, inspect helper arguments, Customizer defaults, menu
  fallbacks, thumbnail placeholders, render-time seed logic and CSS/JS-generated
  text for hidden content fallback. Preserve storage keys and helper contracts;
  configure or adapt the client rendering rather than breaking shared APIs.

## Import once without undoing client edits

Use an explicit, scoped, repeatable importer with stable source identifiers and
an import completion/version record. A second run must not duplicate records,
overwrite admin changes, refill cleared fields or recreate deleted items. Track
processed items independently of whether their content is currently empty. Resume
partial imports safely. Any later overwrite/reimport needs an explicit request,
a private backup and a review of what it would change.

Do not seed on page views, admin saves, ordinary startup, theme switching or plugin
reactivation. Do not insert directly into database tables to bypass WordPress
validation and hooks. Preserve existing site content and database during upgrades.

## Required section verification

Verify the actual site using its intended staff role and public preview:

| Action | Required result |
| --- | --- |
| Save changed text/image/link and reload admin | Saved values persist and appear publicly |
| Clear an optional field and save | That element disappears; no default replaces it |
| Remove a row or selected record | Its card disappears without substitution |
| Remove all section content | The empty section and unused spacing disappear |
| Reload, rebuild assets and rerun normal setup | Removed content stays absent |
| Rerun the importer | No duplicates, restored deletions or overwritten edits |
| Restore the fixture's original saved values | Original valid output returns |

Use disposable test records or a private checkpoint and restore the original data
after testing. Add feature-level regression coverage for nontrivial custom save,
import and rendering behavior. Basic lint or an initial populated screenshot does
not verify this lifecycle. Document unrun checks honestly.
