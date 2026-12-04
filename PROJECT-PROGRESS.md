# Website implementation and review record

The agent maintains this file; the client does not need to fill it out. Replace
the starter rows with sections actually present in the supplied reference/brief.
Keep credentials, personal records and private source exports out of this file.
Keep SESSION-HANDOFF.md current after meaningful milestones and before pauses,
agent switches or session limits; use docs/SESSION-CONTINUITY.md. It summarizes
the latest verified state and exact next action; this file keeps detailed history.

- Project/reference source and revision:
- Outer agent workspace and independent runtime/Git root (projects/<slug>):
- Coding agent/client version, model and available tools (when reported):
- Repository instruction entrypoint/context check:
- Review mode: section review (default for both build paths); record an explicit
  autonomous-delivery request here if the user chooses it.
- Reference viewport(s), preview URL(s) and screenshot conditions:
- Font families/weights/languages and approved asset sources:
- Current section and next action:
- Missing reference information or agreed deviations:

## Implementation task record

Before implementation, verify this task belongs to the project/history destination
recorded in PROJECT-BRIEF.md. Ask only for missing or conflicting details using
docs/GIT-WORKFLOW.md. Reuse established decisions for later work.

| Date / request | Project identifier / history destination | Status / changed areas | Actual checks / evidence | Delivered commit / branch / push result or local-only |
| --- | --- | --- | --- | --- |
| Agent records each implementation request | Confirm before implementation | Not started | Not run | No delivery yet |

Update the row when work finishes or its status changes. Never claim a commit,
push, test or delivery that did not happen; keep secrets out of the record.

## Page and template map

| Page ID / title | URL / slug | Template entry file / displayed name | Assignment or special routing | Admin create/edit/select/save steps | Actual route / saved-edit evidence |
| --- | --- | --- | --- | --- | --- |
| Agent inventories each requested page | To verify | To implement/discover | To verify | To document | Not tested |

Use docs/PAGE-TEMPLATES.md. Keep distinct editorial page entry files and shared
components. Record actual homepage/posts/CPT routing rather than assuming a
template dropdown controls every URL. A source file is not a WordPress Page.

## Section progress

| Page / section | Reference | Status | Preview / comparison evidence | Remaining differences | Client decision |
| --- | --- | --- | --- | --- | --- |
| Shared header | To inspect | Not started | — | — | Pending |
| Homepage hero | To inspect | Not started | — | — | Pending |
| Remaining reference sections | Agent inventories these individually | Not started | — | — | Pending |
| Shared footer | To inspect | Not started | — | — | Pending |

Use concrete statuses: not started, in progress, self-checked, awaiting review,
needs revision, approved or unverified. Mark only actual client approvals as
approved. Autonomous self-review does not become client approval. Store private
screenshots/overlays/traces under `.cache/reviews/` and reference their paths here.
If no browser/reference access is available, record the unperformed comparison.

## Editing verification for each section

| Page / section | Data source / actual admin path and field | Save action / staff access | Save, reload and public-output evidence | Blank/long content and layout states | Remaining gaps |
| --- | --- | --- | --- | --- | --- |
| Agent adds each implemented section | To map | To verify | Not tested | Not tested | Unfinished |

A section is unfinished until its routine content and agreed layout choices have
usable editors and verified saved output. Keep the client-facing paths and short
instructions in ADMIN-GUIDE.md. Do not put passwords or real traveler data here.

## Backend decisions

The agent inventories actual gaps; the starter's existing features are not a
limit on the client's backend. Use docs/BACKEND-DECISIONS.md. Keep one source for
each piece of data and preserve existing records/contracts.

| Requirement / backend gap | Chosen model / implementation owner | Why it fits / alternatives considered | Admin path / dependency version if used | Migration / access / retention notes |
| --- | --- | --- | --- | --- |
| Agent records each material feature decision | To decide | To inspect | To verify | To verify |

## Tests for every dynamic feature

| Feature / section | Acceptance case / expected behavior | Actual command or UI steps / environment | Observed result / evidence | Status / remaining gaps |
| --- | --- | --- | --- | --- |
| Agent adds cases for each dynamic feature | Save/reload/public output plus relevant validation, relationships, access, query and lifecycle cases | Not run | No evidence yet | Incomplete |

Record relevant success, error and boundary cases separately. Shared sources need
checks at all intended rendered locations. Explain inapplicable checks explicitly.
Use passed, failed, not run or blocked accurately; failed/unverified features are
incomplete. Baseline test success does not replace feature-specific verification.
Keep private evidence under .cache/ and include no real traveler data or secrets.

## Performance evidence

| Page / viewport / conditions | Initial measurement | Current measurement | Evidence / remaining work |
| --- | --- | --- | --- |
| CSS files/bytes and actual requests | Not measured | Not measured | — |
| Font files/weights/bytes and actual requests | Not measured | Not measured | — |
| Hero image and page image transfer | Not measured | Not measured | — |
| Available load/layout/interactivity measurements | Not measured | Not measured | — |

Distinguish source file size, compressed transfer size, cached requests and lab
timing. Record device/network/cache/tool conditions. Do not invent measurements
or translate a local score into a claim about production visitors.

## Final assembled-page review

- Recheck approved sections after shared font/token/component changes.
- Check section spacing, responsive transitions, navigation, data and booking flow.
- Record actual automated/browser checks and unresolved client reviews.

## Source delivery and manual hosting handover

Use docs/PROJECT-WORKSPACE.md, docs/GIT-WORKFLOW.md and docs/LAUNCH.md. Commit/push each completed section or
verified fix from projects/<slug> to the supplied project repo, unless explicitly restricted. Record
actual push failures and requested access; no silent local-only completion.

| Section / fix | Actual checks | Source commit / branch | Push verification / blocked error and requested access | Final release / manual hosting guide status |
| --- | --- | --- | --- | --- |
| Agent records each completed checkpoint | Not run | No commit yet | Not pushed | No final release claimed |

Default handover is tested source in Git plus user-facing cPanel/Plesk/other-host
instructions. Live deployment and hosting configuration belong to the user unless
separately requested; do not mark them completed from a Git push.
