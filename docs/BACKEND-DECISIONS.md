# Choose and verify the backend for each requirement

Read this for new builds, supplied-design integration and new dynamic features.
TrekPress Core is a starting backend, not a complete backend for every business.
Inspect the request and actual installed code before deciding what to reuse or add.
The agent owns ordinary implementation decisions; clients should not need to choose
between a CPT, metadata or options just to get an editable website.

## Choose storage and implementation separately

A custom post type (CPT) is a way to model records, not an alternative to a plugin.
A plugin can register CPTs, taxonomies, metadata, settings and services together.
First choose the data model; then choose where the behavior belongs.
For recommendation/listing cards follow [CONTENT-COLLECTIONS.md](CONTENT-COLLECTIONS.md).
Use ordered references to existing trek/post/destination records or taxonomy terms,
with a reusable searchable picker and drag/keyboard reordering. A card design is
not a reason to create a new CPT or duplicate source fields in page settings.

| Requirement | Good starting choice | What to check |
| --- | --- | --- |
| Existing trek, destination, departure, FAQ, testimonial or booking feature | Existing TrekPress records/APIs | Inspect actual supported behavior; extend missing parts without duplicating its model |
| Heading, hero image, button or small section belonging to one page | Existing page editor/blocks or named page metadata | Preserve the active editor; keep fields grouped and connect their rendered output |
| Ordered rows used only inside one page/record | Native blocks or validated repeater metadata | Support required add/remove/reorder; do not create a CPT for each decorative card |
| Independently managed/reused entities such as guides or equipment rentals | Existing suitable entity, otherwise a plugin-owned CPT with metadata | Need for its own editor, publication status, list/detail routes, queries and relationships |
| Reusable categories or filters such as guide languages | Taxonomy when terms classify records | Use relationship IDs; inspect existing taxonomies first |
| Shared company/business details | Existing plugin option/settings | One source across pages, appropriate access and clear grouped fields |
| Theme-specific visibility, variants, ordering and appearance | Active theme's native editor or constrained theme mods | Preserve design and make classes finite; portable business data stays in a plugin |
| Forms, SEO, multilingual, commerce or other substantial specialized behavior | Suitable installed integration, focused extension or necessary maintained plugin | Compare actual requirements, current compatibility, licensing, maintenance and performance |
| Data needing proven query, scale or transactional guarantees unavailable in the existing model | Consider a plugin-owned custom table/service | Document evidence, schema/indexes, migrations, backups, database compatibility and invariants |

Examples: a single homepage team introduction can use page fields. Guides with
biographies, languages and links from multiple treks may merit a Guide CPT and
relationships. An additional trek field belongs on the existing trek model. A
hero headline does not need a new plugin or table by itself. Choose based on the
actual editing/query needs, not the number of visually repeated elements.

Prefer the smallest maintainable solution that meets the requirement, editor
experience, supported environment and expected growth. A CPT is not automatically
better than page fields, and custom tables are not automatically faster.

## Choose who owns the code

Inspect existing functionality and its extension hooks first. Extend TrekPress
Core for reusable framework capabilities; use a focused project plugin for
client-specific portable behavior. Native editor/theme controls own presentation.
A new CPT or plugin is allowed for a genuine missing entity or feature; preserving
TrekPress contracts does not mean refusing new backend work. Keep existing storage
keys/routes stable and do not register a competing trek model.

Use a third-party plugin when it is the better maintained solution to a real gap.
Before selecting one, check current official documentation and the installed
WordPress/PHP/database versions, existing plugins, editor support, data ownership,
export/uninstall behavior, licensing/cost and asset overhead. Configure its actual
fields/forms/templates and test the integration. Do not edit vendor files, add
duplicate systems or install a builder solely to avoid implementing a simple field.

Make routine choices and continue implementation without asking technical questions
the agent can resolve. Explain the chosen approach briefly in plain language. Ask
only for business decisions, costs/licenses, missing access or genuinely destructive
migrations that need client input. Honor permissions already established.

Record each material decision in PROJECT-PROGRESS.md: requirement, existing gap,
chosen model, code owner/dependency, reason, admin path and acceptance checks. For
new models define fields/types, relationships, public/draft/private behavior,
capabilities, validation and migration/retention rules. Keep backups and make
migrations repeatable; do not rewrite existing content to fit a new display.
Update CONTENT-MODEL.md in the client project when its actual model changes.

## Test every dynamic feature before calling it complete

Create a row for every dynamic feature in PROJECT-PROGRESS.md before review.
Shared fields can have one save test, but verify every rendered location that
consumes them. A passing generic test suite does not prove newly added features.

- **Save and persistence:** create/update, save, reload the editor, and verify
  public output without a code/CSS rebuild. Check intended draft/private behavior.
  Test deletion/unlinking where offered, and add/remove/reorder for repeaters.
- **Inputs and relationships:** test empty/optional and long content, malformed
  values, missing/deleted linked records and the actual allowed limits. Ensure
  changes affect the right record and all intended shared locations.
- **Access and protection:** test the intended staff role, denied/low-privilege
  access and anonymous behavior. For writes/endpoints verify capabilities, nonce
  or the integration's equivalent protection and invalid input handling. Private
  data must not appear in public pages or APIs.
- **Frontend and queries:** verify links, media/alt text, every offered layout
  state, responsive output and empty states. For lists/filters test sorting,
  pagination and query bounds; for cached data verify edit/delete invalidation.
- **Feature-specific behavior:** test actual form storage, errors, duplicate
  handling and configured notification delivery with synthetic/sandbox data as
  applicable. Payments/inventory need the booking skill's provider/idempotency/
  concurrency checks; existing pending requests are not proof those features exist.
- **Lifecycle and regressions:** test new plugin/CPT/table activation and reruns,
  upgrades/migrations and relevant theme switches without losing records. Recheck
  existing trek/booking behavior after shared backend changes.

Apply the relevant checks to every feature; record a concrete reason for checks
that do not apply. Add focused regression/integration tests for new business logic,
storage/migrations, validation, permissions and endpoints, and wire them into the
appropriate project test command or CI. Reuse existing tools rather than adding
an entire test stack for a simple label. Editor/browser save checks still matter
for UI-only controls; do not create tests that merely assert instruction wording.

Record expected versus observed results, actual command or UI steps, environment,
evidence and remaining gaps. Use synthetic data in disposable local/staging sites
and restore it. Run the relevant build/check/test commands and real WordPress
integration; syntax checks alone cannot demonstrate a working dynamic feature.
If tools/access are missing, mark the feature unverified and incomplete, explain
the blocker and continue independent work. Never mark skipped tests as passed.

Only present a section as complete after its backend, editor and public behavior
pass their relevant checks. Include actual admin editing instructions as required
by CLIENT-EDITING.md. Autonomous delivery does not remove the testing requirement.

WordPress references: [plugin-owned CPTs](https://developer.wordpress.org/plugins/post-types/registering-custom-post-types/),
[metadata editors](https://developer.wordpress.org/plugins/metadata/custom-meta-boxes/),
[custom tables and updates](https://developer.wordpress.org/plugins/creating-tables-with-plugins/).
