---
name: trekking-website
description: Model and implement trekking website content, trip discovery, itineraries, destinations, and trip detail information in WordPress. Activate for trek-domain features and content structure, excluding transactional booking internals and purely visual styling.
---

# Trekking website features

## Discover the content contract

Inventory trip post types, destination/activity taxonomies, custom fields, templates, search routes, editorial tools, and SEO plugin ownership. Existing workspace sites use different content models, including an `information` post type and destination taxonomy. Preserve the target project's slugs and field keys; the examples below are concepts, not a migration prescription.

## Domain and implementation rules

- Keep duration, walking days, maximum altitude, starting/ending locations, difficulty, best seasons, inclusions, exclusions, and itinerary entries distinct. Store measurable values with defined units and derive localized display labels. Do not infer safety or suitability from a difficulty label alone.
- Distinguish a reusable trip from its dated departures, price variants, and reservations. Published “from” prices need a currency and clear conditions. Missing availability should remain unknown rather than automatically becoming “available.”
- Model repeatable itinerary days with stable ordering and optional elevation, walking time, accommodation, and notes. Do not hardcode one trek's day count into the template or treat acclimatization days as missing walking data.
- Reuse existing editor facilities and field plugins when present. Add a dependency only for a concrete unsupported need; do not require a commercial field plugin for a simple native metadata form.
- Preserve content ownership in an appropriate plugin for new portable data features. Register field validation and access rules alongside the model. Use WordPress queries with bounded pagination and explicit allowlists for filter and sort inputs.
- Make trip filters shareable through URLs. Define how region, activity, duration, and difficulty combine and what clearing filters does. Preserve selected values across pagination and provide an informative zero-results state.
- Keep core trip content server-rendered and linked through meaningful archive and destination URLs. Coordinate titles, canonical URLs, breadcrumbs, and structured data with the installed SEO plugin rather than emitting duplicate metadata. Structured data must describe visible, truthful content.
- Build new public interfaces with mobile-first Tailwind. Keep itinerary navigation usable on small screens and offer a text alternative to map-only route information. A map should not require another library if a static route illustration or external link meets the task.
- Do not invent permit rules, route access, seasonal guarantees, testimonials, certifications, or medical advice. Use supplied operator content; verify time-sensitive travel claims against relevant official sources when the task requires publishing them.

## Trekking example

An Everest Base Camp detail page can show an operator-supplied itinerary, maximum altitude with units, trek duration, seasonal guidance, included services, and links to dated departures. A region archive can combine destination and duration filters without mixing “14 itinerary days” with “14 walking days.” An absent price displays “Request a quote” only if that is an actual supported operator workflow.

## Acceptance checks

Verify one fully populated trip, one draft or incomplete trip, a long itinerary, conflicting filters, pagination, and legacy URLs. Confirm that editing content updates the rendered page and any relevant cache. Report unconfirmed domain facts and field mappings that require operator input; do not replace them with plausible copy.
