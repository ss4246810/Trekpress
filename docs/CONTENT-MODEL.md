# Existing content model

These are compatibility keys from the imported framework, not proposed new types.
The PHP files remain the authoritative field definitions.
For new sections and integrations follow [CONTENT-WORKFLOW.md](CONTENT-WORKFLOW.md).
Import the actual supplied/approved content into these saved sources after the
admin controls exist; templates must render saved content and honor its removal.
For curated homepage/listing sections see [CONTENT-COLLECTIONS.md](CONTENT-COLLECTIONS.md):
store ordered references to these records/terms, not copied card fields. Reuse a
searchable add/remove/reorder picker and keep selections separate per section.

| Post type | Purpose | Public route |
| --- | --- | --- |
| `trek` | Reusable trip content and structured itinerary | `/treks/`, `/treks/<slug>/` |
| `destination` | Hierarchical destination records | `/destinations/`, `/destinations/<slug>/` |
| `departure` | Dated departure linked to one trek | Nonpublic; shown through trek helpers |
| `trek_faq` | FAQ set linked to a trek | Nonpublic; rendered on trek detail |
| `testimonial` | Supplied customer statement and rating | Nonpublic; rendered through shortcode |
| `trek_booking` | Private booking request | No public page or REST exposure |

Taxonomies: `trek_region`, `trek_difficulty`, `trek_season` on `trek`;
`faq_topic` on `trek_faq`. `destination` is a post type, not a taxonomy.

## Important metadata

| Owner | Keys / format |
| --- | --- |
| Trek basics | `trek_display_order`, `trek_duration` (days), `trek_duration_nights`, `trek_max_altitude` (meters), `trek_price` (USD), `trek_group_size` |
| Locations | `trek_start_location`, `trek_end_location`, `trek_transport`, `trek_accommodation`, `trek_meal_plan` |
| Destination relationship | `trek_destination_ids` array of destination post IDs |
| Trek narrative | `trek_overview`, `trek_highlights_title`, `trek_highlights_intro`, `trek_highlights`, `trek_cost_includes`, `trek_cost_excludes` |
| Rich structures | `trek_itinerary`, `trek_altitude_profile`, `trek_equipment_sections`, `trek_slider_image_ids` (`trek_gallery_ids` fallback), `trek_group_pricing`, `trek_trip_facts` |
| Media / labels | `trek_map_embed`, `trek_video_url`, `trek_featured`, `trek_badges` |
| Departure | `trekking_trek_id`, `departure_start_date`, `departure_end_date`, `departure_price`, `departure_status` |
| Destination | `destination_country`, `destination_featured`, WordPress `post_parent` |
| Testimonial | `testimonial_location`, `testimonial_rating`, featured image |
| Booking | `booking_trek_id`, `booking_departure_id`, `booking_name`, `booking_email`, `booking_phone`, `booking_date`, `booking_travelers`, `booking_status`, `booking_traveler_details`, price estimates |

Inspect `class-trek-meta.php` save/render methods before writing structured values.
Use the native admin editing UI for repeaters; do not infer array shapes from labels.

## Theme helpers

`trekking_get_trek_meta($id, $key, $default)` reads a field with a fallback.
Do not supply client-copy defaults in project rendering. Inspect actual return
semantics and preserve intentionally blank values; empty content must stay absent.
`trekking_get_trek_price`, `trekking_get_trek_duration`,
`trekking_get_trek_difficulty`, `trekking_get_trek_regions`,
`trekking_get_itinerary`, `trekking_get_altitude_profile`,
`trekking_get_equipment_sections`, `trekking_get_gallery_images`,
`trekking_get_group_pricing`, `trekking_get_trip_facts`,
`trekking_get_trek_faqs`, `trekking_get_upcoming_departures` and
`trekking_get_related_treks` supply the inherited display data.
See `includes/class-trekking-template-tags.php` for full signatures and return shapes.

## Shortcodes

| Shortcode | Supported attributes |
| --- | --- |
| `[trek_list]` | `limit`, `region`, `difficulty`, `featured`, `badge`, `destination_id` |
| `[trek_card]` | `id` |
| `[trek_booking_form]` | `trek_id` (optional; otherwise current trek or selection) |
| `[trek_departures]` | `trek_id` |
| `[trek_testimonials]` | `limit` |

Use a positive bounded `limit`. Prices in the existing UI are USD; changing the
currency requires backend, frontend, emails and formatting changes together.
Booking records use inherited WordPress `post` capabilities, while trip content
uses custom capabilities. Validate staff roles against your privacy requirements;
Trek Manager is not a dedicated booking-management role in this version.

## Shared company details

`trekking_get_company_details()` returns the plugin-owned `trekking_company_details`
option as a known-key array: `email`, `phone`, `address`, `hours`, `facebook`,
`instagram`, `youtube`. Each value is a string; unset fields return empty strings.
Edit through Settings → TrekPress Company Details (administrator). The starter
footer hides absent fields. Escape values for the output context in custom themes.
These are public editorial details; they do not change administrator/booking emails.
