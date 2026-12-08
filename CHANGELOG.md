# Changelog

## Branded booking notifications and request guards — 2026-12-08

- Added the missing shared HTML email layout, using saved site branding for both
  administrator and customer acknowledgements through wp_mail.
- Recorded send acceptance/failure separately for each recipient without implying
  inbox delivery or changing pending booking semantics.
- Added a honeypot and atomic exact-duplicate suppression in fixed ten-minute
  windows, scheduled cleanup and retry after storage/scheduling failures.
- Added mail capture/escaping checks in real WordPress and request guard tests.

## Booking access and notification privacy — 2026-12-08

- Isolated booking permissions from ordinary WordPress posts. Administrators
  receive booking capabilities automatically; content roles require explicit grants.
- Removed structured passport numbers from both HTML and plain-text emails,
  preserving existing stored data and the pending-request workflow.
- Added notification regressions and real WordPress role/ownership checks.

## Coding agent compatibility — 2026-12-02

- Added thin entrypoints for Antigravity (current and legacy layouts), Claude Code,
  Gemini CLI, Cursor-compatible agents, Copilot and Windsurf-compatible agents;
  Codex continues to use the shared AGENTS.md directly.
- Added entrypoint generation/consistency checks, user-owned configuration guards
  and shared-file routing so agent-specific workflows do not drift apart.
- Documented the portable prompt, actual capability requirements and a verification
  matrix that distinguishes configured entrypoints from completed agent evaluations.

## Client Git onboarding — 2026-12-02

- Added automatic baseline exclusions and a one-time client question for extra
  local-only files, repository destination and commit/push preferences.
- Added guidance to preserve required assets, review staged files, honor existing
  authorization and distinguish client repositories from inherited framework origin.
- Extended dependency/cache exclusions to nested theme builds while retaining
  required generated CSS and source/lockfiles.

## Design fidelity and performance workflow — 2026-12-02

- Made performance defaults part of every agent website build: required licensed
  local fonts, source-driven compiled CSS, appropriate images/scripts and measurements.
- Added a supplied-design section workflow: inspect, implement, compare, fix,
  present for client review, then advance through header, hero, sections and footer.
- Added PROJECT-PROGRESS.md to preserve actual section decisions, evidence,
  mismatches and resource measurements across agent sessions.
- Added an explicit autonomous-delivery override, rechecks after shared style
  changes and final assembled-page verification. Unverified work is labeled honestly.
- Updated the README, project skill, specialized skills and QA guidance so users
  do not need to repeat these instructions for each section.

## AI project workflow — 2026-12-02

- Rewrote the README around clone → describe → agent builds a working site.
- Added an end-to-end project skill, natural-language brief handling and separate
  instructions for integrating HTML, screenshots and existing WordPress themes.
- Added `npm run setup` and `npm run start`: isolated WordPress/SQLite provisioning,
  generated local credentials, linked packages, activation, navigation, booking
  page wiring, frontend installation/build and a loopback preview server.
- Setup resumes without resetting local content and retains custom active themes.
- Added checksum verification, protected local credential/database storage, local
  mail interception, bootstrap boundary tests and HTTP/admin-login smoke coverage.
- Added automated WordPress setup and integration smoke checks to the PHP 8.3 CI job.

## 0.1.0 — 2026-12-02

- Extracted the existing custom plugin and theme into an independent starter;
  excluded WordPress core, site settings, logs, uploads and archive imagery.
- Added ten repository-local AI skills, agent instructions, a client brief,
  content/architecture contracts, setup, customization, QA and handover guides.
- Pinned six optional source references to the supplied workspace revisions.
- Added Tailwind 4.2.2 CLI, a lockfile and committed production CSS without Preflight.
- Added a bounded trek homepage section, skip link, wrapping navigation and system fonts;
  removed invented footer contact information and external font requests.
- Fixed child/parent/theme template precedence and booking partial overrides.
- Kept full plugin detail/archive output as the default theme fallback.
- Preserved existing homepage/posts-page assignments on activation and handled
  page creation errors explicitly.
- Fixed the inherited form payload that omitted the lead traveler, aligned the
  25-person limit, added public selection/input validation and handled failed inserts.
- Clarified request-only booking labels and live feedback, supplied missing image
  placeholders, removed nested main landmarks and corrected unsupported stock schema.
- Added portable install/check/package/reference commands, targeted regression
  tests and GitHub Actions for PHP 8.0/8.3/8.5.

Plugin display name: TrekPress Core (0.4.4). Theme: TrekPress (0.6.0).
Existing storage keys, slugs, classes, constants and text domains are retained.
See docs/UPSTREAM.md for the baseline commit and inherited limitations.
