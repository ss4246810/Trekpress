# Integrate a supplied design with TrekPress

Users can provide an existing WordPress theme, HTML/CSS/JS files, screenshots,
brand assets or an accessible design link. Put local references in `design-reference/`
or use the source path/link supplied by the user. That directory's inputs are
ignored by Git; copy only approved final assets into the deliverable.

## HTML, CSS and JavaScript

Inspect routes, components, assets, interactions and the build tool. Convert the
supplied layout into the classic theme's templates and reusable parts. Replace
hardcoded trek data with `trekking_*` helpers or bounded WordPress queries. Use
WordPress media URLs and APIs for supplied images. Preserve existing CSS/JS when
needed for the design; introduce Tailwind for new surfaces without rewriting
working behavior merely to satisfy a preferred toolchain.

## Existing WordPress theme

Keep its identity and files. For local integration, link its folder into the
managed site's `wp-content/themes/` and activate its actual slug using the local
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
