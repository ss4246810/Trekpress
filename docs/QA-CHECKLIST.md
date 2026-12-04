# Project and release verification

Record the version, PHP/WordPress/database/browser versions, commands and results.
Do not mark checks complete from code inspection alone.

## Automated

- `npm ci && npm run build`; compiled CSS is committed and contains new utility classes.
- `npm run check`: PHP/JS syntax, JSON, skill metadata and distribution exclusions.
- `npm test`: parent/child/template fallback, activation page assignments and
  24 booking/pricing cases including invalid selection, group requests and storage failure.
- `npm run package`: plugin/theme ZIPs and SHA-256 manifest.
- GitHub Actions: PHP 8.0/8.3/8.5 after publishing; local results cover the local runtime only.

## Independent client WordPress project

- PROJECT-WORKSPACE.md: full core and real copied packages under projects/<slug>,
  with its own .git/client origin; parent framework ignores it. No outer framework
  history/AI files enter the runtime repo. Verify active source and build paths.
- Connect a dedicated authorized MySQL/MariaDB database (create only with explicit
  --create-database capability) or choose SQLite explicitly. Verify persistence,
  ownership refusal, setup rerun/source preservation and no secret/config publication.
- Run project:build and project:check --lint, real WordPress/admin/browser checks
  against that project root, then reviewed project:publish. Verify remote source
  includes core/theme/plugins and excludes local config/mail/SQLite/private media.
- A contaminated old client branch is preserved; migration uses a verified new
  runtime branch, never a force push or silent reset/reinstallation.

## Legacy automated local bootstrap

- Before setup/implementation for a new project, project identity and an existing/
  new repository destination or explicit local-only choice are recorded using
  GIT-WORKFLOW.md. Missing answers permit read-only inspection only. Existing
  answers are reused for later tasks; inherited framework origin is not a client choice.
- PROJECT-PROGRESS.md contains the task/request, status, performed checks and actual
  commit/branch/push outcome or local-only result. No invented delivery records.

- From a fresh clone run `npm run setup -- --demo`, then `npm run start`.
- Verify the returned website URL and log into `/wp-admin/` using the generated
  credentials in `.cache/local/site.json`.
- Stop the server and run `python3 tests/local_preview.py --editing` for HTTP/login and company editing checks
  on a disposable site with the bundled theme.
- Rerun setup: credentials, existing page content and a custom active theme survive.
- The optional demo seed is not duplicated; local email remains intercepted.

## Session checkpoints and recovery

- SESSION-CONTINUITY.md: source/progress/handoff are saved during milestones and
  before planned stops/switches, not only in a final chat message. Record unfinished
  work, dirty/untracked paths, tests, reviews, blockers and an exact next action.
- Verify active custom theme/plugin source is preserved outside ignored runtime
  folders; check authorized commit/push results and do not discard user edits.
- Relevant WordPress data/media have a private checkpoint with actual integrity/
  content verification, or an explicit incomplete-backup status. No secrets or
  database dumps appear in Git. Verify restore in an isolated target when moving.
- On resume compare notes with the actual branch/HEAD/diffs/site/artifacts, preserve
  pending reviews and decisions, verify/restart only the necessary runtime, then
  continue the next step. A fresh clone alone must not be called a restored site.

## Disposable WordPress

- Fresh plugin activation, theme activation, core pages and permalink resolution.
- Deactivate/reactivate; records and existing Reading assignments survive.
- Create/edit/reload one of every content type; check native repeaters and relationships.
- Populated and empty homepage, archive, detail, search, page, blog and 404 output.
- Long/missing titles and imagery, long itinerary, zero results and archive pagination.
- Child template wins over parent; booking partial override renders with working fields.
- Theme with plugin deactivated renders without missing-dependency failures.
- Anonymous visitor cannot read booking REST data; staff roles access only intended records.
- Submit a synthetic booking request, invalid fields and wrong/closed departures;
  verify storage, error behavior and sandboxed email delivery.
- Demo import/removal only locally; no synthetic reviews or unverified claims at handover.

## Client editing and section completion

- PAGE-TEMPLATES.md: each designed editorial page has its dedicated entry file,
  actual WordPress Page, valid template assignment/routing and real navigation link.
  Verify template discovery/save/reload, rendered route and content edits; reruns
  preserve pages and assignments. Check front-page, posts-index and CPT exceptions.
- Record the actual page ID/URL/file/displayed template name in PROJECT-PROGRESS.md
  and explain create/edit/select-template/save steps in ADMIN-GUIDE.md. Do not
  mistake an example file path or saved metadata for a verified public page.

- Apply BACKEND-DECISIONS.md to each backend gap; record the chosen model/code
  owner and rationale. New CPTs/plugins are allowed where requirements justify
  them; do not duplicate an existing TrekPress model or uncritically add dependencies.
- Every dynamic feature has acceptance cases and actual expected/observed results
  in PROJECT-PROGRESS.md: persistence/CRUD as offered, inputs and relationships,
  role/anonymous access and write protection, public/layout/query/cache behavior,
  and lifecycle/migrations where relevant. Explain checks that do not apply.
- New logic, endpoints, permissions and migrations have focused automated coverage
  in the project's checks/CI. Verify actual editor/public behavior too. A passing
  generic baseline or syntax check does not prove a new dynamic feature.
- Failed, blocked or unrun feature checks keep that feature incomplete; report the
  evidence and blocker honestly. Autonomous mode retains all verification.

- Both new builds and supplied designs follow CLIENT-EDITING.md section reviews;
  autonomous delivery keeps self-checks and editing guidance without waiting.
- Every routine client-owned text/image/link/record and agreed layout option has
  a clear existing or implemented admin control. No routine edits require source
  changes or CSS builds. Verify bounded layout states and optional/long content.
- Save an edit, reload its admin screen and confirm the public page changes; restore
  synthetic values. Verify intended staff access, denied access and save protection.
- Company details reuse one plugin-owned source across sections; supplied themes
  explicitly connect it. Existing theme/plugin editors and content are preserved.
- Each completed-section update includes the preview, actual admin path/field,
  save action, performed checks, any gap and review request in plain language.
- ADMIN-GUIDE.md covers every delivered section and is included in the handover.
- Run the optional `tests/admin-editing.php` integration test on a disposable site
  with the bundled theme; adapt assertions for supplied themes.

## Browser and delivery

- Inventory supplied reference sections and viewports in PROJECT-PROGRESS.md.
- Header, hero and each section have reference/preview comparison evidence,
  corrected mismatches and actual client decisions in section-review mode.
- Autonomous mode retains self-checks and clearly marks client reviews pending.
- Shared font/token changes trigger rechecks of affected approved sections.
- 320–390 px, tablet and desktop; no page-wide overflow; long labels remain readable.
- Keyboard navigation, skip link, visible focus, labels, heading order and reduced motion.
- Logged-in admin bar, menus, booking feedback, error correction and selected departures.
- No browser Tailwind compiler, duplicate asset loads or public debug logs.
- Check SEO plugin/schema ownership, currency labels and actual availability wording.
- Confirm image/content rights, license choice, company contacts, backup and rollback plan.
- Log unperformed checks and material inherited limitations in the handover.

## Performance and assets

- Required fonts are licensed, served locally and limited to actual weights/styles
  and language coverage; actual faces load without missing glyphs or unwanted synthesis.
- No redundant remote font requests, browser Tailwind compiler or per-request CSS build.
- Production CSS includes active-theme/plugin dynamic states and excludes unnecessary
  utility families; custom-theme source/build coverage is verified.
- Actual CSS/font/image requests and sizes, loading order and layout behavior are
  recorded with comparable device/network/cache conditions in PROJECT-PROGRESS.md.
- Hero/LCP media is appropriately sized and not lazily delayed; below-fold images
  reserve layout space and load appropriately. Keyboard/reduced-motion behavior survives.
- Performance changes preserve the reference; reported gains are measured, not inferred.

## Source publication and manual hosting handover

- A client project destination URL (including private repos) establishes normal
  commit/push authorization unless explicitly restricted. Test access early; do
  not leave publication permission pending or ask for repeated push approval.
- Every completed/self-checked section and verified bug/error fix has relevant
  test evidence, intended runtime source staged only in projects/<slug>, a descriptive commit and an
  attempted/verified push. Include the actual new custom theme and built assets.
- Each checkpoint reports commit/branch/pushed or blocked status. Access failures
  are explained promptly with the specific required login/access/correction;
  track unpushed work and verify final delivery rather than silently finishing local.
- Default development requires no hosting login, staging, DNS work or deployment
  automation. Deliver tested source in GitHub and manual cPanel/Plesk/other-host
  instructions in README/handover using LAUNCH.md.
- Document actual package mapping, host prerequisites, private database/media
  migration status and user-run live/email/admin checks. Do not claim a hosting
  connection, migration or production verification that the agent did not perform.
- Explain manual pulls/releases, persistent live database/uploads/config and backups.
  The included CI is checks-only; development pushes must not be treated as live releases.

## Optional integration command

With a disposable local WordPress installation and both packages active:

```sh
TREKPRESS_TESTS=1 wp --path=/absolute/path/to/wordpress eval-file /absolute/path/to/trekpress/tests/wordpress.php
```

Set `WP_ENVIRONMENT_TYPE` to `local` in that disposable installation. The test
creates and deletes a synthetic trek and exercises content helpers, shortcodes,
privacy flags and repeated setup. It does not submit email or test paid reservations.
It leaves the normal activation-created starter pages in place.


## Admin content lifecycle (every client section)

Follow [CONTENT-WORKFLOW.md](CONTENT-WORKFLOW.md). Verify controls exist before
importing supplied/approved content, and the actual page reads saved values. Save
an edit and reload; clear text/image/link; remove a card/record; clear the section.
Confirm elements/empty wrappers hide with no fallback copy or substitute records.
Rerun the importer and normal setup; client edits/deletions stay intact and no
duplicate data appears. Restore test fixtures. Record actual evidence and gaps.


## Shared-content section controls

Follow [CONTENT-COLLECTIONS.md](CONTENT-COLLECTIONS.md). Test search/select,
add/remove, drag and keyboard reordering, persisted exact order and clearing all.
Verify central title/image/price/permalink edits update every consuming card.
Test invalid/deleted/draft/private records, denied writes, bounded automatic
filters if offered and cache invalidation. Empty selections must not query all
posts or substitute unrelated records. Restore test fixtures and record evidence.


## Every page uses section-level integration

Maintain a page/template/URL → section → admin/data source → checks/comparison →
review-status map. Verify the workflow repeats on single trek, destination and
blog pages, not just Home. Each actual section needs populated data, saved-edit
and removal checks, responsive/interaction checks and reference evidence before
review. In autonomous mode keep the same checks and mark approval pending.
Check the assembled page after its sections and representative records using
shared templates; do not count a full-page screenshot as all section checks.
Supplied trek/article/destination data must exist in the appropriate admin records
and relationships, with source identity mapping and no invented missing facts.


## Complete editable trek preview

Verify one representative trek covers the actual designed detail-page sections
with saved admin data/relationships, not just a setup demo card. Check its edit
path, detail preview, selected listing cards, saved changes, removals and ordered
data. Use real supplied content first; label any separate local demo and its
sample fields. Verify no duplicate/reseed behavior and document demo exclusion
from live data and real booking/email flows. Preserve real-content-only requests.


## Full-page acceptance checkpoint (after every page)

Run after all sections of each homepage, trek, destination, blog or editorial
page are integrated. Applies to new and supplied designs, in both section-review
and autonomous modes. Passing individual sections is not a completed page review.

1. **Identify the page.** Record its real URL/template, reference revision,
   representative record(s), viewport conditions and completed section list.
   Test the actual running WordPress page with saved data, not a static mockup.
2. **Review the complete design.** Compare at matched viewports: typography,
   images/crops, containers, section order/transitions, spacing, alignment,
   header/footer, sticky elements and sidebars. Check mobile, tablet and desktop,
   long content and optional/empty states. For new designs use the agreed brief;
   never claim a supplied-reference match where no reference exists.
3. **Exercise every applicable function.** Inventory actual page controls and test
   navigation, card/button destinations, breadcrumbs, search/filter/sort/pagination,
   tabs/accordions, galleries/video, menus and booking/contact forms as present.
   Check valid/invalid/empty cases, genuine destination routes, submission storage
   and intended access. Use controlled test data/inboxes; do not send real customer
   requests or claim email delivery from a local interceptor. Mark absent features
   not applicable with a reason rather than inventing them or silently skipping.
4. **Verify the assembled data experience.** Save an admin edit, reload and inspect
   its real page output; remove optional content and selections, check hiding and
   ordered lists, and restore fixtures. Verify central records, images/permalinks
   and relationships across consuming cards. Check intended staff permissions.
5. **Check quality and regressions.** Build the active theme and run relevant
   syntax/feature/runtime checks. Inspect console/network failures, missing assets,
   broken routes, keyboard/focus behavior, labels, horizontal overflow and measured
   page performance using PERFORMANCE.md. Recheck earlier pages affected by shared
   CSS/components/data. A generic lint pass does not cover this checklist.
6. **Fix and retest.** Record defects, fix the affected source/data safely, rebuild
   where needed and repeat affected checks. Maintain pending items when access,
   reference or tools are missing. Do not mark unperformed checks as passed or
   describe an incomplete page as fully verified.
7. **Save and present the page checkpoint.** Publish completed page fixes to client
   main using GIT-WORKFLOW.md and verify the commit. Update PROJECT-PROGRESS.md,
   ADMIN-GUIDE.md and SESSION-HANDOFF.md with actual evidence, tested scope, known
   gaps and next action. Provide the client the page URL, reference/comparison
   evidence, concise function/admin test results, edit paths and commit/push status.
   Request a whole-page review in section-review mode before the next dependent
   page; independent work may continue. In autonomous mode self-review and continue
   with client approval recorded as pending. Never infer page approval from earlier
   section approvals, silence or a successful push.

A useful report is: “Trek detail is ready for page review at [URL]. [Actual checks]
passed; edit [fields] at [admin path]. [Known gaps or none found within tested
scope]. Fixes are verified on main at [commit]. Please review the assembled page.”
Use only checks actually performed; page completion does not imply the entire
website or production hosting has been verified.
