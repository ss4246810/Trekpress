---
name: travel-ui-design
description: Design travel and trekking page layouts, information hierarchy, visual systems, and accessible interaction states for WordPress. Activate for design decisions or translating a reference into a coherent UI; use frontend implementation guidance for Tailwind build mechanics.
---

# Travel UI design

## Frame the design task

Inspect the current site's brand, navigation, typography, imagery, reusable components, and content density. Identify the visitor's immediate decision: find a suitable trek, compare routes, understand a departure, or complete a reservation. Preserve the established identity unless a redesign is requested. Workspace examples range from dense classic travel themes to a newer trek shell; do not impose one site's look on another.

## Design standards

- Build hierarchy around real traveler questions. On trip pages prioritize title, location, duration, difficulty definition, altitude, pricing qualification, and the relevant inquiry or booking action. Keep detailed itinerary and exclusions easy to reach rather than burying them under decorative sections.
- Establish a small token set for color, type scale, spacing, radius, and elevation, then map it to the project's Tailwind configuration or supported theme tokens. Use existing fonts and icon resources when suitable; avoid a new font family, carousel package, or icon library for each section.
- Design mobile-first: start with a readable single-column flow and add supporting columns only when they improve comparison. Ensure filter controls, pricing tables, date choices, and lengthy itinerary entries remain usable without page-wide horizontal scrolling.
- Use destination imagery that represents the actual trip and preserves useful crops across widths. Provide calm text surfaces and sufficient contrast over photographs. Avoid autoplay video or a large carousel as the default hero treatment.
- Target WCAG 2.2 AA: visible focus, semantic order, adequate text and control contrast, and non-color status cues. Prefer touch targets around 44 CSS pixels while respecting the applicable minimum and spacing rules. Support zoom, reduced motion, and keyboard use.
- Define default, hover, focus, disabled, loading, empty, unavailable, success, and error states for components involved in the task. Do not let a disabled button be the only explanation for an unavailable departure.
- Keep calls to action truthful: distinguish “Send inquiry,” “Request booking,” and “Pay deposit.” Show currency and material pricing conditions beside the amount; use urgency badges only when backed by actual inventory or deadlines.
- Keep forms visibly labeled with helpful examples and a logical order. Do not request passport or health details simply because a generic booking template includes them. Preserve entered data during correction and ensure sticky actions do not cover errors or content.
- Carry the design into semantic WordPress markup with Tailwind utilities and minimal native JavaScript. Design recommendations alone do not authorize a framework migration or changes to payment behavior.

## Trekking example

An Annapurna trek card can pair a landscape image and region label with a concise title, duration, difficulty, and qualified price. On small screens its primary link remains easy to tap, with no nested interactive elements inside a fully linked card. A departure selector shows date, availability text, and price as a readable list on mobile and aligned columns on larger screens.

## Review the result

For supplied designs, use the section-by-section comparison and client review
workflow in `docs/DESIGN-INTEGRATION.md`. Preserve layout, typography, imagery,
spacing and component states rather than replacing the reference with a new design.
Verify the actual font has loaded before comparing line breaks and geometry.
Store section evidence and decisions in PROJECT-PROGRESS.md; keep inferred mobile
behavior and missing assets explicit. Respect the user's chosen review mode.

Evaluate the design with actual content: a long trek name, missing image, sold-out departure, multi-currency label, and translated button text. Check visual order against DOM and keyboard order. Explain any new design tokens and the traveler decision they support; identify mock content clearly instead of inventing trust claims.
