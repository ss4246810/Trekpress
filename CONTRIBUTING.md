# Contributing to TrekPress

Read AGENTS.md and docs/ARCHITECTURE.md before changing framework behavior.
Use a dedicated branch and keep client-specific branding/content in the client
project. Add reusable behavior to the plugin and presentation to the theme.

Preserve storage keys, slugs and PHP/AJAX interfaces. Document migrations and
breaking changes; use semantic versions for the starter and update package headers
and CHANGELOG.md when shipping changed plugin/theme packages.

Run `npm ci`, `npm run build`, `npm run check` and `npm test`. Commit compiled CSS
with its source. Run relevant WordPress/browser checks from docs/QA-CHECKLIST.md;
include the actual environment and results in your pull request.

Use synthetic travelers and sandbox notifications. Keep configuration, uploads,
logs and credentials outside the repository. Do not edit generated WordPress core
or reference repositories to implement a client feature.
