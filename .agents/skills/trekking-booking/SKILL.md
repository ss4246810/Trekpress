---
name: trekking-booking
description: Implement or repair WordPress trek reservations, departure inventory, pricing, deposits, payment callbacks, and booking confirmations. Activate for transactional booking behavior; a visual-only form redesign does not require changing reservation logic.
---

# Trekking booking

## Trace the transaction first

Inspect current forms, endpoints, departure storage, pricing rules, payment adapters, callbacks, email jobs, and administration screens. Identify whether the operator accepts an inquiry, a provisional request, or an immediately confirmed booking. Do not silently turn one workflow into another. Nearby workspace sites contain custom booking templates and payment plugins; determine actual ownership in the target site before editing.

## Transaction standards

- Define allowed reservation and payment transitions explicitly. A useful starting model is requested → held → confirmed, with expired/cancelled branches, while payment state tracks pending, paid, failed, and refunded separately. Adapt to the existing contract rather than imposing these names.
- Validate trip/departure eligibility, dates, traveler counts, required contact fields, and chosen options on the server. Derive authoritative price, currency, deposit, discounts, and remaining balance from trusted records. Browser totals and hidden fields are display hints only.
- Store a booking-time snapshot of agreed price, currency, departure, and terms version so later trip edits do not rewrite the purchase. Use currency-aware integer minor units or the existing precise decimal approach and define rounding.
- Reserve seats atomically. An unchecked read followed by a metadata write can overbook. Use the existing inventory system or a conditional database update/locking strategy whose storage engine and transaction boundaries support it. A transient is not a dependable inventory lock.
- Give holds an expiry and an idempotent release process. Recheck expiry when accessing inventory because WordPress scheduled jobs may be late. Coordinate payment, expiry, and cancellation so only one transition consumes or releases a seat.
- Persist an idempotency key with a uniqueness guarantee for reservation creation and provider events. Browser double submits and callback retries must not create extra reservations, charge twice, or send duplicate confirmations.
- Use the provider's documented hosted or tokenized flow. Never collect or store raw card details. Verify callbacks using the provider's exact signature scheme and payload requirements; match amount, currency, merchant reference, and transaction identity to the expected booking.
- A browser success redirect cannot prove payment. Apply payment state only after verified provider evidence. For ambiguous timeouts, reconcile using the same provider reference before retrying a charge. Stop and surface unresolved state rather than initiating another payment blindly.
- Keep guest lookup protected by a strong, revocable secret or equivalent authenticated flow; a sequential booking ID is insufficient. Collect only necessary personal information, restrict access, and exclude checkout, guest details, and confirmation secrets from shared caches and logs.
- Use mobile-first Tailwind for forms, preserving values after errors and associating errors with fields. Provide a clear review step showing currency, amount due now, remaining balance, and relevant terms. Use existing mail infrastructure with retry-safe notification behavior.

## Trekking example and verification

For two travelers reserving the last two Annapurna departure seats, two concurrent submissions must not both succeed. A replayed verified payment event must leave the same booking confirmed once. A payment arriving after a hold expires needs an explicit reconciliation outcome—such as manual resolution or refund—not automatic overbooking.

Use provider sandboxes and synthetic travelers. Check tampered totals, invalid departures, duplicate submits, concurrent last-seat requests, callback replay, out-of-order events, delayed payment, expiry, email failure, and payment cancellation. Confirm which invariants were exercised; never use live charges as a routine test.
