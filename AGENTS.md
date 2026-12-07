# TrekPress — AI Website Framework

Shared rules for all coding agents. Thin entry files (`CLAUDE.md`, `GEMINI.md`, `.agent/`, `.agents/`, `.cursor/`, `.windsurf/`) route here; regenerate them with `npm run agents:sync` and verify with `npm run agents:check`.

## 1. Non-Negotiable Contracts

- **Never edit WordPress core**, remove existing functionality without approval, or invent operator facts, contact details, reviews, imagery rights, prices, or seat availability.
- **Framework vs. Client Site:** The outer repo is the framework/agent workspace. Provision each real client site in `projects/<slug>/` with its own `.git` and client remote (`npm run setup -- --project <slug>`). Edit copied theme/plugin files inside `projects/<slug>/`, never the outer starter packages or `.cache/`. Never push framework history, AI files, credentials, `wp-config.php`, `uploads/`, or progress notes to a client repo.
- **Preserve Core Identifiers:** Keep `trekking_*`, `TREKKING_*`, class names, post types (`trek`, `destination`, `departure`), metadata, and text domains intact. Theme: `wp-content/themes/trekking-platform-theme/` (`TrekPress`). Plugin: `wp-content/plugins/trekking-platform-core/` (`TrekPress Core`).
- **Booking Semantics:** Bookings are **pending requests** with USD estimates, not paid reservations or guaranteed seats.
- **Database Choice:** Prefer authorized local MySQL/MariaDB via `TREKPRESS_DB_*` env vars or `--create-database`; never guess passwords or silently fall back to SQLite after a MySQL failure. Project mode requires explicit `--database sqlite` when SQLite is intended.
- **Honest Reporting:** Report missing tools/access directly. Separate code status (pushed commit) from content status (DB backup, media backup, preview verified, hosting migration). Never claim a running WordPress check from syntax checks alone.

## 2. Session Startup & Checkpoint Workflow

1. **At session start:** Identify the target `<slug>` from the user's request or `trekpress-project.json` (if multiple folders exist in `projects/` and the user didn't name one, ask which project to work on before editing). Read `.cache/projects/<slug>/docs/` (`SESSION-HANDOFF.md`, `PROJECT-BRIEF.md`, `PROJECT-PROGRESS.md`; fall back to root templates only if absent), run `npm run doctor`, and report any mismatch.
2. **Resume, don't restart:** Verify saved state and continue from the recorded next step.
3. **Checkpoint & handoff:** At meaningful milestones and before stopping, update `.cache/projects/<slug>/docs/PROJECT-PROGRESS.md`, run `npm run project:backup -- --project <slug>` for DB/media, and regenerate `.cache/projects/<slug>/docs/SESSION-HANDOFF.md` with `npm run handoff`. Keep root starter docs clean so client work never dirties the framework repo.
4. **Delivery:** Commit and push verified client code on `projects/<slug>` `main` (never force-push). Hosting/DB/media migration is manual unless explicitly requested (`docs/LAUNCH.md`).

## 3. Website Build & Quality Rules

- **Build flow:** Follow `review_mode` in `trekpress-project.json` (`section-by-section` or `uninterrupted`). Implement foundation/assets → header → hero → each planned section → footer, then repeat per-section for every inner page (treks, destinations, blog, info pages). Run `docs/QA-CHECKLIST.md` after each complete page.
- **Client-friendly editing:** Create admin controls first, import supplied content into WordPress, and render saved data—no hardcoded client-copy fallbacks. Cleared/removed items must stay hidden without reseeding. Use central records/permalinks for trip/blog/destination collections (`docs/CONTENT-COLLECTIONS.md`).
- **Performance defaults:** Serve required licensed fonts locally, compile Tailwind CSS from source (`npm run build` / `project:build`), optimize images, and avoid browser CSS compilers.
- **Architecture:** WordPress 6.0+, PHP 8+ (OOP where appropriate, sanitize input, escape output, verify nonces, check capabilities), Tailwind CSS 4.2.2 CLI, MySQL/SQLite.

## 4. Reference Routing (Read Only What Your Task Needs)

| Topic | Read |
| --- | --- |
| End-to-end site build / supplied design | `.agents/skills/trekpress-project/SKILL.md`, `docs/AI-WORKFLOW.md`, `docs/DESIGN-INTEGRATION.md` |
| Workspace setup, commands & cleanup | `docs/PROJECT-WORKSPACE.md`, `docs/SESSION-CONTINUITY.md`, `docs/GIT-WORKFLOW.md` |
| Architecture & content model | `docs/ARCHITECTURE.md`, `docs/CONTENT-MODEL.md`, `docs/BACKEND-DECISIONS.md` |
| Admin editing, templates & collections | `docs/CLIENT-EDITING.md`, `docs/CONTENT-WORKFLOW.md`, `docs/CONTENT-COLLECTIONS.md`, `docs/PAGE-TEMPLATES.md` |
| Booking, customization & performance | `docs/BOOKING.md`, `docs/CUSTOMIZATION.md`, `docs/PERFORMANCE.md`, `docs/QA-CHECKLIST.md` |
| SQLite → MySQL & manual hosting launch | `docs/SQLITE-MYSQL.md`, `docs/LAUNCH.md` |
| Domain skills | `.agents/skills/` (`trekking-website`, `trekking-booking`, `wordpress-theme`, `wordpress-plugin`, `php-development`, `tailwind-frontend`, `travel-ui-design`, `wordpress-security`, `wordpress-performance`, `wordpress-code-review`) |

## 5. Required Verification

- **Framework changes:** `npm run agents:check && npm run build && npm run check && npm test`
- **Client project changes:** `npm run project:build -- --project <slug>`, `npm run project:check -- --project <slug> --lint`, and real WordPress/browser checks per `docs/QA-CHECKLIST.md`.
- **SQLite → MySQL migration:** `npm run db:convert` and `npm run db:verify` against an isolated empty target, then test the actual WordPress runtime.
