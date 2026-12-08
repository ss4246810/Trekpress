# Booking request behavior

The AJAX action `trekking_submit_booking` validates the public request, calculates
an estimate on the server, creates a nonpublic `trek_booking` with status `pending`,
and attempts staff/customer email notifications. `trekking_get_pricing_details`
returns public estimates for the form. The browser uses a WordPress nonce. Public estimate/submission endpoints reject
unpublished treks, malformed scalar fields, traveler counts outside 1–25, and
departures that are unpublished, unrelated, past, or unavailable. The browser
sends the lead traveler at index zero and companions at subsequent indices.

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
