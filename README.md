# TrekPress

A reusable WordPress starter for trekking and travel companies, built from
Suresh Shrestha’s existing theme and plugin. Clone it, keep the content framework,
and build each company’s design in the theme.

**Included:** trek and destination editing, itineraries, departures, group prices,
FAQs, testimonials, booking requests, a default classic theme, compiled Tailwind,
ten AI skills, pinned developer references, checks, and uploadable ZIP packaging.

## Start a project

Clone your TrekPress Git remote into a new client folder. From that folder:

```sh
npm ci
npm run build
python3 scripts/install.py --path /absolute/path/to/wordpress --link
```

Requires an existing WordPress installation, PHP 8+, Node 20+, and Python 3.9+.
Use `--link` locally so theme edits appear immediately. Omit it to copy files.
The installer refuses to overwrite installed packages.

Activate **TrekPress Core**, then **TrekPress** in WordPress admin. Save permalinks,
set the site name/logo and menus, and add your content. Core activation creates
starter pages and assigns Home/Blog only if those assignments are empty.
On the Booking System page add `[trek_booking_form]`. Run `npm run dev` while designing.
See [the full setup guide](docs/QUICKSTART.md).

## Where to work

| Location | Purpose |
| --- | --- |
| `wp-content/plugins/trekking-platform-core/` | Portable content, administration and booking request logic |
| `wp-content/themes/trekking-platform-theme/` | Your templates, components, brand and assets |
| `.agents/skills/` | Ten task-specific AI skills copied from `trekking-website` |
| `AGENTS.md` | Project rules and a map to skills and architecture |
| `docs/` | Setup, design contracts, content model, QA and client handover |
| `dev-references/manifest.json` | Six reference repositories pinned to your local snapshots |
| `scripts/` | Install, validate, package and fetch optional references |

For each company, fill out [PROJECT-BRIEF.md](PROJECT-BRIEF.md), then follow
[the customization guide](docs/CUSTOMIZATION.md). Keep the existing folder names,
field keys and `trekking_*` APIs. Display branding is independent of those identifiers.
A child theme is also supported.

## Work with an AI coding agent

Open this repo as the workspace. Start with this prompt:

> Read AGENTS.md, PROJECT-BRIEF.md and docs/ARCHITECTURE.md. Use the relevant
> .agents/skills instructions. Inspect the current templates and content model.
> Implement the supplied company design in the theme, keeping plugin data contracts
> compatible. Run the build, checks and tests; report browser checks separately.

Fetch only the optional reference sources you need:

```sh
npm run references -- tailwindcss _tw
```

References are development reading material; they are not runtime dependencies.
See [dev-references/README.md](dev-references/README.md).

## Validate and deliver

```sh
npm run build
npm run check
npm test
npm run package
```

The two ZIPs in `dist/` can be uploaded through WordPress’s plugin and theme
installers. Built CSS is committed, so ZIP recipients do not need Node.
GitHub Actions checks PHP 8.0, 8.3 and 8.5, rebuilds CSS and packages artifacts.
[QA](docs/QA-CHECKLIST.md) covers the browser and WordPress checks beyond syntax tests.

## Scope

Booking is a **pending request workflow with USD price estimates**. The inherited
framework does not implement payments, atomic seat holds or a payment ledger.
Do not sell it as confirmed inventory or paid checkout. See [booking behavior](docs/BOOKING.md).

WordPress core, site credentials, uploads and logs are intentionally outside this
starter. Source provenance and release changes are recorded in
[UPSTREAM.md](docs/UPSTREAM.md) and [CHANGELOG.md](CHANGELOG.md).
Custom-code licensing and inherited demo-image rights need owner confirmation
before public distribution; see [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).
