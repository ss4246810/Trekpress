# Initial scaffold verification — 2026-12-02

## Passed locally

- Clean `npm ci`, production Tailwind build and ZIP packaging.
- PHP, JavaScript and Python syntax; JSON and skill metadata; distribution boundary checks.
- Parent/child/template precedence, booking partial override and path allowlist regression.
- Existing Reading assignments, fresh defaults and repeated page creation regression.
- 24 booking/pricing cases: single/group pending requests, malformed values,
  nonce rejection, private treks, invalid counts/dates/departures and insert failure.
- Real WordPress 7.0.1 installation and plugin/theme activation on PHP 8.5.10,
  using a disposable SQLite Database Integration database.
- WordPress integration: post types, nonpublic booking flags, metadata, template
  helpers, list/card/form shortcodes and repeated page setup.
- HTTP requests: homepage, trek/destination archives and details, booking page and
  search return 200; unknown page and booking REST route return 404.
- Chromium/Brave layout checks on those eight routes at widths 360, 768 and
  1440 pixels: one main landmark, no page-wide horizontal overflow or JS exceptions.
- Visually inspected mobile homepage and desktop trek detail screenshots.
- Real browser form submission for one traveler and two travelers. Group estimate
  matched the selected departure (USD 1,150 × 2 = USD 2,300). Requests persisted
  as pending. Outbound email was intercepted by a disposable test-only mu-plugin.
- Installer symlink/copy modes and overwrite refusal; ZIP integrity and excluded
  site files; reference fetches (`wp-cli` and `_tw`) at their manifest revisions.

## Limits

The local integration used SQLite, not production MySQL/MariaDB. The PHP 8.0/8.3
matrix is configured in GitHub Actions and has not run on GitHub yet. No production
site, real customer, email delivery, payment, concurrency, complete accessibility
audit or load test was used. Browser data was synthetic, with missing-image
fallbacks. WP-CLI’s existing executable emitted PHP 8.5 deprecation notices in its
own color library; custom-code syntax checks and integration assertions passed.

Local test files/databases/screenshots are ignored under .cache/. They are not
included in Git or the two uploadable WordPress archives. Use QA-CHECKLIST.md for
each client’s real content, integrations, staff roles, staging and handover.

## AI workflow automation verification — 2026-12-02

- Provisioned a fresh WordPress 7.1.5 local site using only the new setup command,
  PHP 8.5.10, Node/npm and Python. No manual database creation or admin activation.
- Repeated the complete setup in a separate clean source checkout with no existing
  WordPress, node_modules, credentials or database; npm installation/build passed.
- Seven Python bootstrap tests passed: repeatable credentials/configuration, port
  validation, ownership guards, symlink collisions, failed-download integrity and
  archive traversal rejection. Existing PHP regression tests also passed.
- Local WordPress integration assertions passed after automated installation.
- A custom classic theme rendered plugin trek data and remained active after setup
  reran. The default theme was not forced back onto an already configured project.
- The HTTP smoke test verified homepage, pretty archive URLs, booking page, blocked
  configuration access and a real login using generated credentials. The test
  caught an admin-directory routing issue, which was corrected in the local router.
- The new project skill passed the skill validator.

These checks validate the framework's automated local environment and integration
contracts. They do not claim an AI-generated client design, public deployment or
production database/email verification. Hosting needs an authorized target.

## Performance and section-review instructions — 2026-12-02

- Validated all four changed skill definitions with the skill validator.
- Verified local links in changed Markdown files and repository check/whitespace checks.
- Reviewed default section-review and explicit autonomous-delivery routes, including
  truthful approval states, missing-reference handling and rechecks after shared styles.
- This update changes instructions and documentation only. No client design or
  required font was supplied for integration, and no new runtime speed improvement
  or visual match is claimed. Future project evidence belongs in PROJECT-PROGRESS.md.

## Agent entrypoint compatibility — 2026-12-02

- Checked the documented repository-rule formats for Codex, Antigravity, Claude,
  Gemini, Cursor-compatible agents, Copilot and Windsurf-compatible agents.
- Generated seven thin entry files and checked their shared instruction links,
  native import syntax and always-on frontmatter. Root AGENTS.md remains shared.
- Five new tests passed for user-owned file/linked-folder protection, missing
  sources and non-mutating drift detection; all twelve Python tests and existing
  PHP regression tests passed. Repository checks and Markdown links passed.
- No separate model-driven build was run inside every listed product. Configuration
  validation is not certification that every agent/model/version follows every rule.
  AGENT-COMPATIBILITY.md records the context check and build-evaluation procedure.

## Available database selection — 2026-12-03

- All fifteen Python tests passed, including automatic database selection,
  credential retention/correction before configuration, incomplete-setting refusal,
  destination/engine-switch refusal and preservation of older SQLite previews.
- Production CSS build, repository checks, existing PHP regressions and project
  skill validation passed.
- Provisioned an isolated MariaDB instance and dedicated empty database. The new
  MySQL setup installed WordPress without a SQLite drop-in or SQLite data file.
  Setup resumed using retained settings with no TREKPRESS_DB_* variables supplied.
- WordPress integration assertions and HTTP checks passed on that MariaDB-backed
  site, including trek helpers/shortcodes, booking privacy flags, homepage, archives,
  booking page, private-config protection and generated admin login.
- The MySQL ownership preflight rejected an unrelated nonempty database, a wrong
  ownership token and invalid access. The unrelated table remained intact.
- A separate fresh SQLite preview installed successfully with its SQLite drop-in
  and data file; the same HTTP and generated-admin-login checks passed.

These were disposable local databases with synthetic content. Production hosting,
remote/TLS database configurations, live email and a separate Oracle MySQL server
were not tested. Agent service discovery remains an instructed workflow; the
bootstrap selects MySQL from supplied settings rather than guessing credentials.

## Editable sections and client guidance — 2026-12-03

- Added shared section/editing requirements for both new builds and supplied
  designs, a maintained ADMIN-GUIDE.md, per-section editing evidence and handover
  checks. Validated the project, theme and plugin skills.
- On a disposable WordPress site, tested the plugin company settings through the
  real Settings API form: administrator login, nonce-protected save, editor reload
  and logged-out footer output. An invalid nonce returned 403 without saving.
- Verified Customizer settings/controls and capability checks, saved header/footer
  text, homepage heading/link/visibility, bounded trek counts, cleared optional
  fields, rejected unsafe URLs/invalid field shapes and validated color variables.
  Public company settings and theme appearance values were restored after tests.
- Existing WordPress content/helper/template assertions, PHP regressions, fifteen
  Python tests, production build and repository checks passed. CI is configured
  to run the new editing integration and HTTP checks; no CI result is inferred.

This validates the bundled classic theme's baseline controls. No supplied client
theme or complete new client design was integrated in this change. Design-specific
editors, visual/responsive comparisons and each client's staff roles still need
implementation and verification under CLIENT-EDITING.md. No universal visual match
or production security/performance certification is claimed.

## Requirement-driven backend choices and feature testing — 2026-12-03

- Added BACKEND-DECISIONS.md and routed shared instructions/project/plugin skills
  through it. It distinguishes data-model choices from plugin ownership and permits
  genuinely missing backend capabilities while preserving existing contracts.
- Added backend decision and per-feature expected/observed test records to the
  progress template, plus matching editing, QA, handover and README requirements.
- Repository checks, existing PHP regressions and fifteen Python tests passed.
  The two edited skills passed validation and the diff passed whitespace checks.

This change updates agent instructions and documentation; it does not implement
an unspecified client feature or certify future architectural decisions. Each
client build must implement its missing backend and execute the feature-specific
tests before claiming completion. No new model-driven client build was run here.

## Per-page files and template assignment — 2026-12-03

- Added PAGE-TEMPLATES.md and shared project/theme instructions for dedicated
  editorial page entry files, real WordPress records, verified assignments and
  client-facing creation/template-selection/save guidance.
- Recorded homepage/posts-index/CPT and block-theme routing exceptions; inspected
  the starter's existing front-page.php, named page wrappers and activation pages.
- Repository checks, existing PHP regressions, fifteen Python tests and both
  edited skill validators passed; the diff passed whitespace checks.

This update changes instructions and documentation, not the starter's PHP routing
or a client's pages. Example About/Contact/Booking files must be implemented for
the requested project; no new client page or template assignment is claimed here.

## Project identity and history checkpoint — 2026-12-03

- Made project name and existing/new repository destination or explicit local-only
  choice prerequisites for new-project setup/implementation. Read-only discovery
  can continue while missing answers are requested; known decisions are reused.
- Updated Git onboarding, shared instructions, project skill, brief/progress
  templates, README, compatibility expectations and QA guidance. Added a task log
  for requests, status, checks and actual delivery/commit/push outcomes.
- Repository checks, existing PHP regressions, fifteen Python tests and the edited
  project skill validator passed; whitespace checks passed.

This is an agent workflow update, not a shell-level interception of every command.
No new client repository was created or published to test the onboarding question.
Framework maintenance retains the already established repository and authorization.

## Session continuity and agent handoff — 2026-12-03

- Added a compact SESSION-HANDOFF.md template and SESSION-CONTINUITY.md, linked
  from shared instructions, the project skill, workflow, Git rules, README and QA.
- Defined milestone checkpoints, unfinished-work/next-action records, actual
  local/commit/push status, pending-review preservation and resume verification
  against the real branch/diffs/site rather than conversation memory.
- Documented tracked-source checks and private database/media checkpoint/restore
  verification, including same-workspace versus cross-machine limitations.
- Repository checks, existing PHP regressions, fifteen Python tests and project
  skill validation passed; whitespace checks passed.

This change provides the agent workflow and maintained checkpoint template, not
an unattended backup daemon or a new universal restore tool. No cross-agent build
or cross-machine database/media restore was executed for this documentation change.
Each project must create and verify its actual source/data checkpoints.

## AI/Git staging and live launch guidance — 2026-12-03

- Added the README launch steps/prompt and LAUNCH.md, routed through shared/project
  instructions, workflow, Git guidance, brief/progress, QA and handover records.
- Checked official WordPress/GitHub documentation for hosting/static-site limits,
  database/media migration and serialization-aware URL updates. Documented current
  checks-only CI, host-specific staging deployment, separate data migration,
  live verification, persistent production data and compatible rollback.
- Repository checks, existing PHP regressions, fifteen Python tests and project
  skill validation passed; whitespace checks passed.

This change documents the launch workflow. No host, DNS or production credentials
were supplied, and no staging/production release, pipeline, SQLite-to-MySQL
migration or live email delivery was configured or tested in this task. Those
results must be verified against each client's actual authorized hosting target.

## Manual hosting and section/fix source publication — 2026-12-03

This supersedes the preceding default AI-managed launch guidance: ordinary
development ends with tested source pushed to GitHub and manual hosting handover.

- Rewrote README/LAUNCH.md for user-managed cPanel/Plesk/other hosting connection,
  package mapping, private-repo keys, initial content/media steps and manual updates.
  Checked current official cPanel and Plesk documentation. No hosting credentials
  or staging deployment are required for ordinary development.
- Made supplied client-output URLs authorize normal commits/pushes unless explicitly
  restricted. Required each completed section/verified fix to be committed/pushed,
  including new custom source, with actual commit/branch/push evidence. Added early
  access checks, prompt failure/access requests, stale pending-note correction and
  explicit unpushed queues/final delivery checks.
- Repository checks, existing PHP regressions, fifteen Python tests and project
  skill validation passed. Manual cPanel YAML parsed and its shell task syntax
  passed without executing any hosting commands; whitespace/guide links passed.

This is an instruction/documentation update. No client-private repository access
or cPanel/Plesk installation was exercised; actual credentials, permissions and
delivery must be verified in the relevant client project. Framework source push
results are reported separately from any client's source or website deployment.


## Independent client WordPress workspace — 2026-12-04

New projects use projects/<slug>/ as their real local WordPress root and independent
Git repository. This supersedes earlier guidance that delivered the framework tree
to a client repository; existing sites require deliberate migration.

- Added project setup/build/check/preview/publication with physical source copies,
  destination checks and ordinary verified pushes after section/fix checkpoints.
- Isolated real MariaDB setup with authorized database creation, and explicitly
  selected SQLite setup, passed local installation/build/runtime/admin-editing
  checks. Reruns preserved project edits. These tests used disposable fixtures.
- Git fixture tests exercised repeated pushes, preservation of newer remote work,
  rejection of framework/private/linked source, multiple or changed push targets,
  and required core excluded from delivery.
- Framework build, syntax/distribution checks, PHP regressions, Python regressions
  and packaging are checked before this framework checkpoint is published.

No existing HikingTrek database/site was migrated, no client GitHub history was
rewritten, and no production hosting installation was executed. Git delivery
contains runtime code; database, uploads and private configuration require separate
backup and initial migration. Per-project production readiness still requires its
actual feature, design, runtime and content checks.


## Client delivery on main — 2026-12-04

- Setup and publication reject non-main delivery records instead of silently
  retaining an agent or migration branch. Updated shared instructions, project
  skill, README and migration guidance to deliver the website on main.
- Repository checks, PHP regressions, all 23 Python tests and project skill
  validation passed. A regression covers saved legacy branch rejection.
- Existing remote main must be inspected and reconciled without force-pushing;
  protected branches require a verified merge before delivery is claimed.


## Saved admin content without editorial fallbacks — 2026-12-04

Added a shared content lifecycle guide and routed project/theme/plugin skills,
shared instructions, design integration, content model, editing guide, QA and
README through it. Requires editor-first implementation, API-based content import,
saved-source rendering, intentional blank/removal behavior and repeatable imports
that preserve client edits and deletions. Missing copy is absent unless samples
are requested and saved explicitly.

This checkpoint changes agent instructions and documentation. It does not migrate
existing client fields, remove starter PHP fallbacks or implement a universal
importer. Each actual site must implement and test its specified content lifecycle.

Repository syntax/distribution checks, all three changed skill validations and
whitespace checks passed. Runtime client behavior was not changed or retested by
this documentation-only checkpoint.


## Central record selection for card sections — 2026-12-04

Added CONTENT-COLLECTIONS.md and routed shared/project/theme/plugin instructions,
README, content model/lifecycle, backend decisions, design integration, editing and
QA through it. Requires searchable shared-record selection, add/remove, drag and
keyboard reordering, real permalinks and saved-source rendering; distinguishes
manual and explicit bounded automatic modes and defines empty/invalid/cache tests.

This is a framework instruction/documentation change. No universal picker backend
or frontend component was added, and existing HikingTrek sections were not changed
or certified. Actual project implementations must satisfy these acceptance checks.


## SQLite to MySQL launch instructions — 2026-12-04

Added README steps for private backup, WordPress XML content transfer into a fresh
MySQL target, uploads, settings/relationship reconstruction, serialization-aware
URL changes and live acceptance. Distinguished this limited route from a full
engine conversion and supplied an AI prompt requiring an isolated verified full
migration. Linked the hosting guide. Checked official WordPress SQLite integration,
export/import and WP-CLI documentation. No converter or live migration was run.
Repository checks, changed-file whitespace and documented shell syntax passed.


## Per-page section quality and supplied design data — 2026-12-04

Clarified that section-level implementation, saved-data verification, visual
comparison and review repeat on every designed page/template, including trek
detail, destination and blog routes. Added per-page inventories, shared component
rechecks, assembled-page acceptance and representative-record checks. Explicitly
mapped supplied design data to WordPress records/metadata/terms/media with safe
imports, existing-record matching and no invented missing facts.

This changes shared instructions, the project skill, README and implementation/QA
guides. No client templates or database records were modified; actual inner-page
quality and imports still require project-specific implementation and evidence.

Repository checks, project skill validation, changed-file whitespace and guide
links passed. No client runtime checks were claimed for this instruction update.


## Complete local trek preview guidance — 2026-12-04

Added a design-specific representative trek requirement to shared/project rules,
README, content/design workflow and QA. Requires actual admin fields populated
for designed sections, edit/preview links, section-level checks and connected card
verification. Supplied records are preferred; separate local fictional fixtures
are labeled and excluded from live data and real booking/email flows. Minimal
setup demo data is not described as a completed detail page.

This is an instruction update; no client database was populated and no detail
page was verified by this checkpoint. Per-project acceptance is still required.


## Full-page acceptance after section integration — 2026-12-04

Added a mandatory per-page acceptance checkpoint covering assembled visual design,
applicable interaction inventory, saved admin edits/removals, central data, routes,
forms, permissions, responsive/accessibility/performance checks, shared regressions,
fix/retest, verified source checkpoints and separate whole-page client review.
Routed README, shared/project instructions, design and client-editing workflows to
it. Autonomous mode retains self-review without inventing client approval.

This is an instruction/documentation change; no existing client page or production
functionality was reviewed by this checkpoint. Actual page acceptance remains
project-specific and requires recorded runtime evidence.


## Implemented SQLite-to-MySQL conversion — 2026-12-04

Supersedes the earlier statement that TrekPress has no database converter.

- Added db:convert: readonly source backup (including committed WAL), Integration
  3.x schema reconstruction on an isolated copy, strict CREATE/INSERT SQL with hex
  text/blob values, original IDs/serialized bytes and deleted-ID sequences, private
  snapshot/manifest/checksums and no overwrite of existing bundles. Unsupported or
  stale schemas stop rather than dropping tables/constraints/indexes.
- Added db:verify: read-only target snapshot, exact table set, supported column/
  default/collation/index/sequence comparison and row-count/multiset digests. No
  private row values are printed. Every attempt clears stale success evidence.
- Added synthetic real-driver tests for Unicode/NUL/quotes, serialized settings,
  blobs, decimal/double/null/zero values, source preservation/WAL, schema guards,
  zero IDs and sequence 501 after deleting ID 500, private outputs, bundle tamper
  and deliberate target-data mismatch.
- Local isolated MariaDB 11.8.8: full regression suite passed (32 Python tests with
  no skipped migration tests, template/page PHP checks and 24 booking cases).
- A private HikingTrek snapshot imported and compared successfully (12 tables,
  1279 rows at that checkpoint). Source SQLite/config were not changed. This is
  snapshot data evidence, not current-client production acceptance or deployment.
- A separate synthetic managed WordPress site was exported/imported and compared
  using the current code. WordPress API/metadata/template/booking/admin regressions
  passed, followed by actual HTTP homepage/pretty routes/private-config protection,
  administrator login, settings save/reload/public rendering, invalid nonce refusal
  and Customizer checks on the MySQL-backed runtime. Test server was stopped.
- Build, repository syntax/distribution checks, project skill validation, changed
  guide links/shell syntax and workflow YAML checks passed. Added CI matrix jobs
  for MySQL 8.4 and MariaDB 11.4 with fidelity and WordPress-runtime scenarios;
  those remote jobs have not been run/verified in this local task.

No hosting import/deployment, source engine switch, live-data replacement, URL
rewrite, sample cleanup or media transfer was performed. The converter is limited
to supported Integration 3.x schemas, not arbitrary SQLite databases. Unsupported
views/triggers/virtual/generated/foreign/check/partial-expression objects require
an explicit migration. Target schema/collation compatibility and actual project
runtime/data/media acceptance remain required before initial manual live import.
