# Performance defaults for every website build

The agent applies these during implementation without a separate optimization
prompt. Preserve the supplied design while checking actual loading behavior.
This document also applies when integrating a custom theme; use that theme's
existing build and asset APIs where appropriate.

## Resolve and host the required fonts

1. Inspect the design/source CSS for actual font families, weights, styles and
   required languages. Reuse supplied licensed files; otherwise obtain them from
   the typeface's official or authorized distribution and retain license notices.
   Download during development, never on a visitor's request.
2. Use WOFF2 when available. Select only necessary weights/styles and glyph
   coverage. A subset must support the site's actual languages, including
   Devanagari when required. Use a variable file only when its size/axes suit the
   used styles; do not label a static file as a whole variable weight range.
3. Put approved files under the active theme's `assets/fonts/` and declare them
   with local `@font-face` URLs. In the default theme, declarations belong in
   `assets/src/app.css`; resolve output URLs relative to `assets/css/app.css`.
   Map the actual family to the theme's typography tokens. Include font licenses
   with the deliverable and use versioned/content-hashed filenames when font
   contents change. Do not replace a required proprietary font without
   permission or download it from an unauthorized mirror.
4. Set `font-display` deliberately (`swap` is the usual starting point), use a
   suitable fallback and check font-swap layout shift. Verify real network loads,
   glyphs, weights and computed styles before visual comparison. Do not rely on
   synthetic bold/italic when the reference requires a supplied face.
5. Preload only a small, actually critical above-the-fold font when the network
   trace justifies it, with the correct URL/type/crossorigin. Do not preload every
   weight or add preconnects for fonts that are now local. Remove redundant remote
   font CSS/loads after confirming the local replacement works.

Keep the current system font when neither the reference nor brief requires a
custom typeface. If a required
font/license is unavailable, report that concrete mismatch and request the missing
asset; do not call the substitute an exact match. Other independent work can continue.

## Generate CSS automatically from actual source

"Dynamic CSS" here means source-driven build generation. `npm run dev` rebuilds
while templates change; `npm run build` produces minified production CSS. The
visitor receives a static versioned asset. Do not ship a browser Tailwind compiler
or run a stylesheet compiler on every WordPress request.

Inspect the active build, installed Tailwind major version and source detection.
Include the active/child theme's templates, parts, relevant JS and any plugin PHP
that emits utility classes. Keep complete literal class maps for conditional
states. For arbitrary user-selected values, use validated CSS custom properties
or a finite supported token map, rather than constructing undetectable utilities.
Safelist only specific necessary classes; do not retain entire utility families.

After each visual section, rebuild and inspect real output for default, responsive,
hover/focus, selected, empty and error states. For a custom theme with a different
pipeline, run its production build and extend checks to cover its output too.
Do not remove a supplied stylesheet simply because it is not Tailwind.

Inspect browser coverage/network before removing shared plugin CSS. Retain rules
used by booking forms, departures, other routes and editor output. Extract genuine
page-specific assets when it reduces delivery without breaking dependencies.
Avoid duplicate frameworks, repeated inline style blocks and unused icon libraries.
Enqueue assets through WordPress and use stable cache versions. Preserve the
framework's deliberate omission of Tailwind Preflight unless its impact is tested.

## Images, scripts and WordPress behavior

- Use WordPress responsive attachment images with dimensions and appropriate
  `sizes`; optimize the actual supplied assets. Preserve the reference crop and
  aspect ratio. Lazy-load below-the-fold images, not the likely LCP hero image.
  Prioritize only genuinely critical media; do not mark every image high priority.
- Load scripts on the routes/components that need them. Use small enhancements,
  preserve dependency order and avoid adding animation/slider packages for effects
  that existing tools or CSS already provide. Respect reduced motion.
- Bound/paginate queries and profile repeat reads before adding database indexes
  or caches. Keep private booking responses and traveler data out of shared caches.
  Never treat cached availability as authoritative reservation inventory.

## Evidence and completion

Record a baseline and subsequent measurements in PROJECT-PROGRESS.md, with detailed
traces/screenshots under `.cache/reviews/`. Inspect actual CSS/font/image requests,
file sizes versus transferred bytes, loading order, font swap and layout shifts.
Use comparable routes, content, viewport, device/network/cache conditions and tools.
If no numeric budget is supplied, record measured costs and concrete regressions;
do not invent a hard universal byte budget or claim every design can score 100.

When browser tools are available, measure relevant lab load/layout/interactivity
behavior and fix demonstrated problems. Repeat variable measurements. Local lab
results do not establish production Core Web Vitals or real-user INP. Record missing
tools and unperformed checks, and recheck visual fidelity after asset optimizations.

Primary references: [Tailwind source detection](https://tailwindcss.com/docs/detecting-classes-in-source-files),
[font delivery/rendering](https://web.dev/articles/font-best-practices),
[LCP measurement and optimization](https://web.dev/articles/optimize-lcp).
