---
name: php-development
description: Implement or refactor PHP services, validation, date and money handling, and WordPress-facing application logic. Activate for PHP correctness and compatibility work rather than template styling or an unsolicited architecture rewrite.
---

# PHP development

## Establish runtime constraints

Inspect Composer metadata, plugin/theme requirements, deployment configuration, and existing syntax before choosing language features. Treat the supported runtime as a compatibility contract. In this workspace, PHP exists inside several classic WordPress themes and custom plugins; do not infer a common PHP version from a neighboring project.

## Coding standards

- Follow WordPress PHP Coding Standards for WordPress integration and the repository's established convention for standalone namespaced packages. Use available PHPCS rules instead of introducing a competing formatter.
- Prefer explicit parameter and return types in new controlled code where the runtime supports them. Match WordPress hook contracts: hook values may be false, null, strings, or mixed types. Do not impose strict types or modern syntax across legacy files as unrelated cleanup.
- Separate input parsing, domain decisions, persistence, and rendering. Keep functions small enough to expose their inputs and failure behavior; avoid hidden globals, mutable singletons, and abstractions without multiple concrete uses.
- Validate shape before sanitization: reject arrays where a scalar is expected and reject malformed numeric or date values rather than coercing them into plausible data. For WordPress request data, unslash the accepted scalar before applying the appropriate sanitizer or validator.
- Use `WP_Error` at WordPress API boundaries when conventional, or a documented exception/result model inside an existing service layer. Handle errors at the boundary; do not suppress warnings with `@` or catch and discard failures.
- Use WordPress APIs for posts, users, HTTP, and options. If custom SQL is necessary, prepare values with `$wpdb->prepare()` and allowlist dynamic identifiers. Do not interpolate request values or assume a SQL fragment is safe because it was sanitized as text.
- Use integer minor units with the currency's exponent, or the established decimal-money library. Never use binary floating-point arithmetic for authoritative totals. Keep amount and currency together and specify rounding at conversion or percentage boundaries.
- Parse departure dates strictly as calendar dates in the trip's configured timezone; distinguish those from UTC event timestamps. Check parsing errors and round-trip formatting because parsers may normalize invalid dates.
- Use maintained dependencies already present; do not add a package for trivial validation or formatting. Preserve lockfiles and avoid unrelated dependency updates.

## Trekking example

For a USD-priced departure, three travelers at 125000 cents each with a 20 percent deposit require 75000 cents now, with the balance recorded separately. Treat this as sample arithmetic, not a site pricing policy. Reject zero travelers, overflow, invalid currency, and an out-of-range count before computing totals. If the currency has a different exponent, do not assume cents.

For `2027-02-30`, strict parsing must fail rather than silently moving the trek departure into March. Keep browser formatting separate from the stored date.

## Verification

Lint changed PHP files with a compatible interpreter and run the existing relevant unit or integration checks. For domain changes, cover invalid input shapes, boundaries, date rollover, currency rounding, and API failure behavior. Report unavailable tools instead of implying execution; do not add an entire testing stack for a low-impact edit.
