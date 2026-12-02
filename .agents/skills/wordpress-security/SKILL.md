---
name: wordpress-security
description: Audit or harden WordPress themes, plugins, forms, REST routes, and payment integrations for concrete security risks. Activate for security reviews, reported vulnerabilities, or sensitive endpoint changes; do not turn ordinary styling work into a site-wide audit.
---

# WordPress security

## Establish the attack surface

Inspect the requested files and trace external input through authorization, validation, storage, and output. Include anonymous forms, AJAX and REST endpoints, admin actions, uploads, payment callbacks, and access to traveler records where relevant. Read source and configuration structure without printing secrets, database credentials, private keys, or real traveler data. Keep testing local or within the authorized environment.

## Security rules and review method

- Check capabilities and object-level access for every protected action. “Logged in” or a role-name comparison is insufficient when permissions can change. A user authorized to edit one booking must not automatically access another user's documents.
- Protect browser-originating state changes from CSRF using the appropriate WordPress nonce flow. Nonces do not authenticate users, guarantee single use, prevent duplicate purchases, or reliably distinguish anonymous visitors. See the official [nonce security guidance](https://developer.wordpress.org/apis/security/nonces/).
- Public inquiry and booking endpoints need deliberate anonymous access, strict request schemas, size limits, and abuse controls suited to the site. Do not require an administrator capability for a legitimate guest booking. Signed provider webhooks use provider authentication rather than a browser nonce.
- Reject unexpected arrays, invalid identifiers, and out-of-range values; unslash accepted WordPress request scalars before context-appropriate validation/sanitization. Check referenced object type, visibility, ownership, and status, not just whether an ID exists.
- Escape at output: `esc_html()` for text, `esc_attr()` for attributes, `esc_url()` for URLs, and an appropriate `wp_kses()` allowlist for intended rich HTML. Use `wp_json_encode()` and supported script-data APIs for JavaScript data; HTML escaping alone does not make inline JavaScript safe.
- Prepare SQL values and allowlist identifiers and sort clauses. Sanitizing text does not prevent SQL injection. Avoid executing commands or including files based on user-controlled paths.
- Validate uploads through WordPress upload APIs, intended MIME/type restrictions, size limits, and permissions. WordPress media uploads are commonly public; sensitive passports require access-controlled storage and delivery, not merely an unlisted attachment URL.
- For remote requests, constrain destinations and redirects, use safe WordPress HTTP functions for untrusted URLs, keep TLS verification enabled, and bound timeouts and response sizes. Do not add a user-supplied image fetcher that can reach internal services.
- Keep secrets out of source and logs. Avoid exposing personal data through public REST fields, caches, debug responses, analytics, or notification URLs. Do not disable all REST or XML-RPC access as a substitute for fixing a specific access-control flaw.
- Verify dependency vulnerability claims and provider signature behavior against current primary sources. Do not label a version exploitable solely because it looks old.

## Trekking example

A booking export at `?booking_id=123` must verify the requesting staff member's capability or the traveler's authorized access before returning contact or passport data. Demonstrate the failure with synthetic records and a second account, then fix the access boundary. Do not paste real exported records into a finding.

## Verification and reporting

Reproduce with the least invasive local proof available. Recheck anonymous, low-privilege, authorized, expired-nonce, and cross-record requests after a fix. Report file and line, attack preconditions, concrete impact, and mitigation; separate confirmed issues from hypotheses. Do not perform destructive probes or production-wide configuration changes as an incidental audit step.
