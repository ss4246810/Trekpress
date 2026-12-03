# TrekPress Core

Reusable trekking content and booking-request framework. Install into WordPress
6.0+ with PHP 8.0+; activate before the TrekPress theme. The folder, text domain,
PHP APIs, storage keys and AJAX actions retain `trekking` identifiers for compatibility.

Activation registers treks, destinations, departures, testimonials, FAQ sets and
nonpublic booking requests; creates seven starter pages; assigns Home/Blog when
Reading assignments are empty; grants travel-content capabilities; flushes rewrites.
Deactivation retains records. There is no uninstall deletion routine.

Shortcodes: `[trek_list limit="6"]`, `[trek_card id="123"]`,
`[trek_booking_form]`, `[trek_departures trek_id="123"]`, `[trek_testimonials limit="3"]`.
Add the booking shortcode to the Booking System page after activation.

Theme overrides: child then parent, `trek-templates/<file>.php` then root, then
plugin defaults. Includes booking-form-template.php. Keep booking JS selectors
and field names when restyling the partial.

Booking submissions are pending requests with USD estimates, not paid or
inventory-backed reservations. Review deployment/privacy/abuse controls and
staff capabilities before launch. The demo importer is for disposable local use;
confirm inherited image rights before distribution.

Repository docs provide full setup, content schema, booking scope and QA steps.
BASE-BLUEPRINT.md is retained historical source context, not the current release status.

Public company details are managed under Settings → TrekPress Company Details
using the native Settings API. `trekking_get_company_details()` returns the shared
contact/address/hours/social fields. The starter footer uses them; other themes
must connect the helper. These fields do not change booking notification recipients.
