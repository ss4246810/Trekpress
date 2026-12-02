---
name: wordpress-performance
description: Apply font, CSS, image and asset performance defaults during TrekPress website builds and design integrations, and diagnose measured WordPress slowness. Avoid speculative database or cache rewrites.
---

# WordPress performance

## Default website-build responsibilities

For new builds and supplied-design integration, read `docs/PERFORMANCE.md` and
apply its asset workflow without waiting for the user to request optimization.
Identify the reference fonts, obtain permitted WOFF2 files and license notices,
serve only required weights/styles/language coverage locally and verify actual
font loading. Keep the system stack when no custom font is required. Do not
substitute an unrelated typeface and then claim an exact design match.

Generate/minify CSS from the active theme and all class-producing source files at
build time. Use finite literal maps for dynamic classes, verify error/empty/selected
states and avoid broad safelists, duplicate frameworks and browser compilers.
Record CSS/font/image bytes and requests for representative rendered pages.
These are normal build defaults; caches, schema changes and plugin-wide asset
rewrites still require evidence of a bottleneck and compatibility checks.

## Measure before changing behavior

Identify the slow route, device/network conditions, cache state, visitor role, dataset size, and hosting constraints. Record a baseline using existing profiling tools, browser traces, query diagnostics, or repeatable HTTP measurements. Separate server time, database work, transfer cost, and rendering delay. A score alone does not establish the cause.

Workspace travel themes include large PHP files, multiple CSS sources, third-party icons, and browser-loaded Tailwind. Treat these as investigation leads, not proof that any particular asset causes the reported slowdown.

## Optimization standards

- Optimize the observed bottleneck with the smallest compatible change. Record query counts, timing, bytes, or rendering metrics relevant to the hypothesis. Avoid adding a cache or optimization plugin before understanding existing caching layers.
- Bound archive queries, paginate large result sets, remove unnecessary counts with `no_found_rows` only where pagination totals are not needed, and select IDs when full post objects are unnecessary. Use existing metadata/term cache priming when repeated reads otherwise create N+1 queries.
- Inspect actual query plans before adding indexes or introducing custom tables. Large numeric meta filters can be expensive, but a schema change needs migration and data-ownership planning rather than a blanket replacement of WordPress metadata.
- Define every cache's key, lifetime, variation, and invalidation. Include language, currency, filters, and other response inputs as needed. A transient may disappear before its expiry; cache misses must remain correct. Avoid flushing unrelated caches.
- Exclude traveler-specific pages, authenticated booking responses, secrets, and payment callbacks from shared page caches. Cached departure availability is advisory; reservation creation must read authoritative inventory. Cache public display data separately from private or transactional data.
- Use WordPress responsive attachment images with meaningful dimensions. Serve appropriately sized modern image formats where supported, preserve layout space, and lazy-load below-the-fold images. Do not lazy-load the likely largest visible hero image; prioritize it only when measurements and browser behavior justify doing so.
- Compile production Tailwind locally, ensure class detection covers real templates, remove duplicate framework delivery, and minify through the existing pipeline. Scope asset loading to relevant pages. Do not defer scripts blindly when inline consumers or dependency order require earlier execution.
- Replace oversized icon/font delivery only when usage analysis supports it. Prefer an existing subset or lightweight SVG over adding another library. Avoid remote API calls on every trip page render; use bounded caching or an existing background workflow where freshness permits.
- Keep mobile-first layout stable during loading. Reserve space for media and dynamic controls, minimize long JavaScript tasks, and check that sticky booking UI does not introduce layout shifts or input delay.

## Trekking example

For a slow destination archive, profile a representative page of trek cards. If each card triggers repeated itinerary and taxonomy reads, batch or prime the necessary data before considering full-page caching. If a multi-megabyte hero dominates rendering instead, query changes will not address that bottleneck. A public archive cache must vary by active filters and currency and invalidate when relevant trip data changes.

## Validate the result

Compare before/after using the same dataset and conditions, with repeated runs when timings fluctuate. Test cold and warm caches, mobile rendering, filter results, and booking correctness. Report measured gains and tradeoffs separately from estimates; do not claim a Core Web Vitals improvement from an unmeasured code change.
