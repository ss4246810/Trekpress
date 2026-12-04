# Select and reorder shared content

Use this for Recommended Treks, Popular Trips, Featured Destinations, Latest
Articles and other record-driven sections. A design's card is a view of a real
record, not a separate photo/title/custom-link entry. This is a required agent
implementation workflow; the starter does not yet supply a universal picker.

## One record, many places

| Section content | Authoritative source | Card destination |
| --- | --- | --- |
| Trek | Existing `trek` CPT and its metadata | Record permalink |
| Blog article | WordPress `post` | Record permalink |
| Destination | Existing `destination` CPT | Record permalink |
| Region or other classification | Actual registered taxonomy and term | Public term archive where supported |
| Other reusable entity | Existing model or justified plugin-owned CPT | Its actual public route |

Inspect CONTENT-MODEL.md and installed code. Destination is a CPT in this framework;
do not invent a duplicate taxonomy or competing trek model. Read title, featured
image, excerpt, duration, price and supported badges from their saved sources.
Changing the main record must update all cards using it. Hide absent optional
elements per CONTENT-WORKFLOW.md. Reuse rendering components while preserving
each design's card appearance.

The section owns its heading, introduction, display variant and selection rules.
Store references, not duplicated record text, images or URLs. Keep genuinely
external promotions separately identified only when required by the design/client.
Do not use custom links or routine per-card copy overrides to bypass main records.

## Search, select, add, remove and reorder

For each section reuse or implement a grouped editor with:

- An actual editing location, such as Pages → Home → Recommended Treks. Verify
  the real screen before documenting it.
- A searchable picker showing record titles, thumbnails where available and type,
  with useful existing category/region filters. Do not ask clients for raw IDs.
- Add/remove controls, drag-and-drop ordering and keyboard-accessible Move Up/Down
  controls. Save ordered unique references and preserve order after reload.
- A bounded card count and constrained layout/visibility controls where needed.
  Removing a selection unlinks it; deleting its source is a separate action.
- Clear admin messages for empty or unavailable selections. Never silently replace
  deleted, private, draft or invalid selections on the public page.

Prefer reusable picker/save/query code configured for allowed types rather than
an inconsistent editor for every section. Each section keeps its own selections.
Portable relationships belong in a suitable plugin; the theme owns presentation.
Use existing editors when they meet the requirements.

## Manual and automatic modes must be explicit

Manual selection is normal for design-curated recommendations. Save ordered IDs
and render those eligible published records in exactly that order. An empty manual
selection hides the cards; never show all or fill gaps with unrelated records.

Offer automatic mode only when needed. Save its permitted content type,
taxonomy/term IDs, supported ordering rule and bounded limit. Explain the actual
rule in admin, such as latest published posts in Travel Tips. Do not infer popular
from random order or invented visits/booking counts. Use explicit editorial picks
or a supported featured flag unless a real popularity metric is implemented.
Mode changes must not silently restore old choices or repopulate cleared content.
No results means the empty section hides, not that another mode activates.

For mixed-type collections store validated typed references with an explicit type
allowlist; otherwise keep each collection type-specific. Validate positive IDs,
record/term types, relationships and public eligibility on save and render. Secure
writes with capabilities, nonces and sanitization.

## Safe queries and consistent updates

Short-circuit empty manual selections before querying: empty `post__in` must not
accidentally show every post. Preserve manual order with `orderby => post__in` or
the supported equivalent. Bound automatic queries, paginate/search picker results
and avoid per-card queries or loading entire libraries. If caching is useful,
invalidate for record/media/term updates, status changes and selection changes.
Edits must reach all consuming sections without code/CSS rebuilds or manual cache
surgery.

## Migrate design cards without losing existing work

Inventory cards and main records first. Match by stable IDs, slugs or confirmed
source identity. Create missing authorized records using WordPress APIs, then
select them in the design's original order. Preserve admin edits and make imports
repeatable without duplicates or recreated deletions. Back up old photo/custom-link
data before replacing it with references; verify mapping before retiring old fields.
Do not delete its media or unrelated records as an incidental cleanup.

## Verify before review

Test select/save/reload, drag and keyboard ordering, remove one and clear all.
Verify exact public order and empty-section hiding. Change a source title, image,
price and permalink and check every consuming location updates. Test deleted,
draft/private/wrong-type records, malformed IDs, duplicates, denied writes,
automatic filters/limits when present, and cache invalidation. Restore fixtures.
Record evidence, storage ownership and exact admin instructions. Static cards or
generic lint alone do not complete this feature.
