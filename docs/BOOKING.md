# Booking request behavior

The AJAX action `trekking_submit_booking` validates the public request, calculates
an estimate on the server, creates a nonpublic `trek_booking` with status `pending`,
and attempts staff/customer email notifications. `trekking_get_pricing_details`
returns public estimates for the form. The browser uses a WordPress nonce. Public estimate/submission endpoints reject
unpublished treks, malformed scalar fields, traveler counts outside 1–25, and
departures that are unpublished, unrelated, past, or unavailable. The browser
sends the lead traveler at index zero and companions at subsequent indices.

After storing a successful request, `wp_mail()` attempts two HTML emails: the
WordPress administration email receives the request and a protected admin link;
the customer receives an acknowledgement and the USD estimate. Both use the
shared email-safe layout in `includes/email-template.php`, the saved site name,
Customizer logo and `trekpress_brand_color`. A custom theme can supply its accent
through `trekking_email_brand_color`. Layout uses inline styles and tables rather
than frontend CSS that mail clients cannot load reliably.

Set the site name and administration email in Settings → General. Set the logo
in Appearance → Customize → Site Identity and the brand color in TrekPress's
Customizer color controls. HTML emails keep request-only wording. Metadata
`booking_admin_mail_accepted` and `booking_client_mail_accepted` records whether
WordPress accepted each send attempt, not inbox delivery. Mail failure does not
erase the stored request. SMTP/provider configuration and inbox testing still
belong to each deployed site; local tests intercept mail without contacting users.

A hidden honeypot rejects filled bot fields before creating a record. Identical
normalized submissions are suppressed atomically with a salted option key in
fixed ten-minute windows, including concurrent attempts. A window boundary allows
a fresh request; this is duplicate suppression rather than strict idempotency.
Failed inserts release the guard for retry. Cleanup is scheduled through WP-Cron;
delayed cleanup cannot extend suppression beyond the window. If scheduling fails,
the submission fails before storage and the guard is released. These controls
are a first layer: changing submitted content bypasses exact-duplicate checks,
so high-volume sites still need appropriate rate limits/edge protection.

The price priority is a linked departure price, then a matching group tier,
then the base trek price, otherwise price on request. Existing arithmetic uses
floating-point USD estimates. A request does not decrement seats or confirm a
reservation. There is no payment provider, charge, refund, deposit or accounting ledger.

Staff must review a request and contact the traveler. Confirm email delivery with
synthetic accounts in staging; a stored request and a successful `wp_mail` call do
not guarantee delivery. Avoid collecting unnecessary traveler personal details.
The inherited form/storage supports companion information including passport
numbers; assess the need, staff access and retention before enabling those fields
for a real operator.

Booking records use dedicated `trek_booking` / `trek_bookings` capabilities.
Administrators receive these on upgrade automatically; editors, authors and Trek
Managers do not receive booking access by default. A site administrator may grant
the dedicated capabilities to an approved staff role. Existing records and their
metadata remain intact. HTML and plain-text notifications omit the structured
passport field; staff can inspect the existing value in the protected admin screen.
Messages are free text: operators must still advise travelers not to include
sensitive documents or identifiers in messages. Storage is not encrypted by this
change, and retention/minimization remain launch requirements.

Framework updates affect new copies. Existing client projects must deliberately
apply the updated plugin and run the role/access checks before release; setup
reruns intentionally preserve their plugin files.

## Before transactional booking work

Use `.agents/skills/trekking-booking/SKILL.md`. Define authoritative currency and
integer minor-unit arithmetic, atomic seat holds, expiration, unique idempotency
keys, verified provider events, reconciliation and notification retries. Test
concurrent last-seat requests, duplicate submits and callback replay in a sandbox.
These are new features; relabeling the current request button cannot implement them.

For public launch, validate anonymous request abuse controls and staff role access
against the client’s requirements.
This scaffold’s syntax and template regression tests do not certify the inherited
booking implementation as production hardened.
