# TrekPress

**Build a trekking website with an AI agent. Start here; detailed explanations follow below.**

Clone the framework → AI creates projects/your-site → build/review there → push only that WordPress folder → connect hosting yourself.

Prefer running the commands yourself? Follow [manual local setup](#manual-local-setup-without-an-ai-agent).
Already set up? See [admin login details](#where-do-i-find-the-admin-login).

## Start: follow these steps

### 1. Clone the project

```sh
git clone https://github.com/ss4246810/Trekpress.git my-trekking-site
cd my-trekking-site
```

If you want to initialize and start the local WordPress site yourself right away
(or verify an existing project before prompting the AI):

```sh
# 1. Provision projects/my-site, trekpress-project.json and initial main commit (SQLite example; use MySQL env vars for MySQL)
npm run setup -- --project my-site --name "My Trekking Company" --database sqlite --delivery-format wordpress-cpanel --review-mode section-by-section

# 2. Verify manifest, source, database, Git branch/remote and preview status
npm run doctor

# 3. Start the local preview server (reads trekpress-project.json automatically)
npm run start
```

Or skip running setup manually and let your AI coding agent run it in step 3 below.

### 2. Open the folder in your AI coding agent

Open **my-trekking-site** as the workspace. The agent needs file editing and
terminal access. Use the same folder throughout the project.

### 3. Send this project request

Replace the brackets. Choose **new design** or **my supplied design**.

```text
Read AGENTS.md and .agents/skills/trekpress-project/SKILL.md.

Project name: [your company/project name]
Project repository: [your destination Git URL, or request a new private
owner/repo, or say local-only for now]
Build mode: [new design OR integrate my supplied design at this path/link]
Style: [colors and preferences, or follow my supplied design]
Pages: Home, Treks, Destinations, About, Contact and Booking.
Content/assets: [what you have; leave missing content empty unless I request samples]

Create a separate full WordPress site in projects/[project-slug]/ with its
own Git repository pointing to my destination. Work on its actual files.
Keep the framework, AI instructions and progress records outside that folder.
Connect an available local MySQL/MariaDB database; create a dedicated one
with authorized access or ask me for missing database setup/access.
Build and preview the actual website in that project folder.
Make routine content editable from admin.
Create the admin controls first and import my supplied content into WordPress.
If my design contains trek details, destinations, articles or other real data,
extract it and populate the appropriate existing records, fields and relationships.
Do not make me retype supplied data or invent missing facts. Render the website
from saved data. If I clear or remove content, hide it without default
text/images/cards or automatic reseeding. Verify editing and removal for each section.
For recommended/popular treks, blog and destination cards, let me search/select
real records and drag to reorder. Use their central saved content and permalinks,
so changing a record updates its cards everywhere; do not duplicate photo/custom links.
Follow the built-in section review, backend selection, performance, testing and
session checkpoint workflow.
Apply section-by-section integration to EVERY page, including trek detail,
destination and blog pages. Inventory each page's actual sections, finish/test/
compare each section and request its review before the next dependent section.
Do not switch to whole-page bulk integration after completing the homepage.
After finishing each page, review the complete assembled page again: design,
responsive layout, every applicable interaction, saved admin edits/removals,
links, forms, accessibility, performance and regressions. Fix and recheck issues,
then show me the page preview, actual test results and remaining gaps for review.
Do not mark a page complete based only on its individual section checks.
Prepare one complete editable trek preview matching my design. Reuse a suitable
supplied trek; if needed, create one clearly labeled local demo with saved fields
for every designed section. Show its admin edit path and detail-page preview,
verify changes and removals, and keep fictional sample data out of the live site.
Commit and push every completed section and verified fix to main in my supplied repo.
Preserve existing work and reconcile branch history without force-pushing.
If access fails, explain the problem and ask for the missing access.
Give me the preview URL and admin login location.
I will connect hosting manually after receiving the tested project.
```

For a supplied design, place the files in **design-reference/** or provide an
accessible path/link. For a new design, describe the appearance you want.

### 4. Answer only the missing questions

The agent checks your project details, repository access, tools and content.
Provide missing company facts/assets or complete the required private sign-in.
You do not need to fill project documents. The agent configures WordPress; it
asks for a local database/account only when it cannot create/connect one with
available authorized access. SQLite is an explicit alternative, not a silent fallback.
Hosting credentials are not required during development; keep secrets out of chat/Git.

### 5. Review each completed section

Open the preview the agent provides. Reply with feedback or approval, for example:

```text
Make the logo smaller and show me the header again.
```

```text
Header approved. Continue with the hero.
```

The agent repeats this for the hero, remaining sections, footer and other pages.
Say **“Use autonomous delivery”** if you want it to continue after self-review
without waiting between sections; your final review still remains pending.

#### Where do I find the admin login?

After setup, open `.cache/projects/<project-slug>/site.json` in your local editor.
For example, project `hikingtrek` uses `.cache/projects/hikingtrek/site.json`.
Some editors hide `.cache`; use **Open File** and enter the path.

| Saved field | What to use it for |
| --- | --- |
| `url` | Your actual local website address |
| `admin_user` | Initial WordPress administrator username |
| `admin_password` | Initial generated WordPress administrator password |

Start the preview, open the saved `url` followed by `/wp-admin/`, and sign in.
The default address is `http://127.0.0.1:8090/wp-admin/`; a different configured
port changes it. These credentials are created during setup, not supplied by GitHub.
If you later change the password in WordPress, use your changed password; this
file is a setup record and does not automatically track account changes.

Keep this file private: it also contains local database configuration. Do not
commit it or paste its contents into chat. Production accounts are managed on
your actual hosted WordPress site; local setup credentials are not a hosting login.

### 6. Continue later when needed

Reopen the same project folder and send:

```text
Continue this project. Read AGENTS.md, SESSION-HANDOFF.md and
PROJECT-PROGRESS.md. Verify the saved state and continue the next step.
```

### 7. Receive the project and connect hosting yourself

After final checks, the agent returns the delivered GitHub commit/branch, admin
editing guide and manual hosting instructions, plus any unresolved gaps.
The client repo contains WordPress runtime files at its root, not this setup
workspace. You connect cPanel, Plesk or another host and deploy the selected
release. Use [the manual hosting guide](docs/LAUNCH.md). Database/uploads move
separately from Git; development pushes do not automatically make the site live.

## What the AI should return—and what you do next

These are expected responses, not claims that checks already ran for your project.

| Stage | The AI should tell you | Your next action |
| --- | --- | --- |
| Missing setup/access | The exact missing detail, tool or repository access | Supply that detail or complete private sign-in |
| Preview ready | Working website URL and local admin login location | Open the preview |
| Section complete | Preview, actual checks, admin editing path/save action, commit/branch and verified push status | Approve it or request corrections |
| Error fixed | What changed, how the fix was verified and its commit/push result | Review the corrected behavior |
| Push blocked | The actual error, unpushed work and specific missing access | Resolve the access issue; the agent retries |
| Session checkpoint | Saved state, pending work/reviews and exact next action | Resume later in the same folder |
| Final source delivery | GitHub release reference, test results, admin/hosting guides and remaining gaps | Follow the manual hosting steps |

You should not need to repeat “make it dynamic,” “test this,” “push this” or
“where do I edit this?” for every completed section. These are project defaults.

## Details: how TrekPress supports this workflow

### Pick content once and keep every card connected

The agent should build Recommended Treks, Popular Trips, blog and destination
sections from your existing records. You search/select items, add or remove them,
and drag them into order, with keyboard controls too. Edit a trek's main title,
image or price once and its cards update wherever it appears. Links use the real
record's permalink. Clear a selection and it stays empty without substitute cards.

An automatic filtered list is a separate explicit option when needed, such as
latest posts in a selected category. The agent must implement and test the actual
controls for your website; TrekPress does not yet include a universal picker.
See [the shared-content workflow](docs/CONTENT-COLLECTIONS.md).

TrekPress supplies an AI coding agent with a WordPress trekking plugin, starter
theme, instructions, skills, developer references and automated local setup.
The agent uses them to create a new design or integrate your existing design.
The backend starts with treks, destinations, itineraries, departures, price
estimates, FAQs, testimonials and pending booking requests, and can be extended
for your project's missing requirements.

### Development requirements

The development machine needs **Git, Node 20+ with npm, Python 3.9+, and PHP 8+
with the selected database's extensions**. The agent checks prerequisites and
reports missing tools. Project mode uses configured local MySQL/MariaDB access
(or explicitly selected SQLite) for the actual WordPress site. Docker is not required. See
[database and setup details](docs/AI-WORKFLOW.md#2-provision-local-wordpress).

## The project folder is the deliverable

```text
my-trekking-site/             Framework + AI/dev workspace (outer Git repo)
├── AGENTS.md, .agents/, docs/, scripts/
├── PROJECT-BRIEF.md, PROJECT-PROGRESS.md, SESSION-HANDOFF.md
├── .cache/projects/my-site/  Private local database/state/tools
└── projects/my-site/         Actual local WordPress + its own client Git repo
    ├── index.php, wp-admin/, wp-includes/
    ├── wp-content/themes/my-theme/
    ├── wp-content/plugins/
    └── wp-config.php         Private local file, excluded from Git
```

The agent develops the real site inside projects/my-site and pushes **that folder's
repository only**. Framework instructions, references and development history stay
outside it. The client receives full WordPress code, its project theme/plugins and
compiled assets. Real database content/uploads still need a private migration.
See [project workspace and commands](docs/PROJECT-WORKSPACE.md).

## Which AI coding agents can I use?

The repo includes shared-instruction entrypoints for **Codex, Antigravity,
Claude Code, Gemini CLI, Cursor-compatible agents, GitHub Copilot and
Windsurf-compatible agents**. They all use the same TrekPress workflow and commands.
If native skill loading differs, the entry file tells the agent to read the
shared skill directly. No separate copy of the framework is needed.

This is compatibility configuration, not a guarantee that every model/version
will produce identical results. The agent needs project-file and terminal access;
visual comparisons also need browser tools. See [agent compatibility](docs/AGENT-COMPATIBILITY.md)
for entry files, a context check and what has actually been tested.

## The agent chooses the available database

For a new project, the agent checks for usable MySQL/MariaDB access and uses a
dedicated project database when available. If access is missing, it creates the dedicated database when authorized or asks
you to create/provide it. SQLite can be chosen explicitly. Existing WordPress sites keep their configured database.
You do not need to repeat this instruction. The agent handles configuration and
asks only when access is missing. Setup never silently switches an existing
project's database. See [database setup](docs/AI-WORKFLOW.md#2-provision-local-wordpress).

## The agent also handles Git setup

Before starting a new project, the agent asks for its name and where to keep its
change history: **an existing repository URL, a new owner/name with visibility,
or “local-only for now.”** It records your answer before setup and coding. For
later tasks in the same project, it reuses that record instead of asking again.
Each implementation request gets a task/status/check/delivery entry in
PROJECT-PROGRESS.md.

The agent automatically excludes standard generated/private files, then asks once
which extra files should stay local and which repository should hold your project.
You can choose local-only work, an existing repository, or request a new one.
A supplied project destination URL authorizes normal commits/pushes. The agent
records this and any explicit local-only/no-push restriction; it does not require
a second permission answer before publishing project source.

Your cloned TrekPress remote is not automatically the destination for a client
website. Before committing/pushing, the agent reviews the file list, protects
private inputs, keeps required assets and verifies the destination. Once the
required project/history choice is recorded, work can continue while optional
exclusion answers are pending. Each completed section and verified fix is committed
and pushed from the independent projects/<slug> repo to your destination, with actual push status reported. See [the Git workflow](docs/GIT-WORKFLOW.md).

## Continue tomorrow or switch AI agents

The agent is instructed to save checkpoints after meaningful milestones and before
ending a session, handing off work or approaching a session limit. It records:

- Finished work, the current section and the exact next step.
- Changed files, test results, remaining issues and pending client reviews.
- Project/Git decisions, preview commands and required local data/assets.
- Whether work is saved locally, committed or pushed, plus private backup status.

The compact checkpoint lives in [SESSION-HANDOFF.md](SESSION-HANDOFF.md); detailed
history stays in PROJECT-PROGRESS.md. Open the same project folder in the next
session or agent and say:

```text
Continue this project. Read AGENTS.md, SESSION-HANDOFF.md,
PROJECT-BRIEF.md and PROJECT-PROGRESS.md. Verify the saved state
and continue the recorded next step.
```

The next agent must inspect the actual files/site, reuse your decisions and
continue from the checkpoint. It should not ask you to repeat the complete brief
or rebuild approved sections. Checkpoints happen during work so recovery does
not depend on receiving one final message before a session ends.

**Git saves code, not the complete WordPress site.** For a different machine,
database/uploads and necessary private assets must also be backed up and restored.
The agent follows [the continuity workflow](docs/SESSION-CONTINUITY.md), keeps
private backups out of Git and reports missing/unverified recovery artifacts.
Commits and pushes follow your existing preferences.

## Already have a design or custom theme?

Put your files in `design-reference/`, attach them to the agent, or give it an
accessible source path/link. You can supply HTML/CSS, a WordPress theme,
screenshots, a design reference or brand assets.

Use this prompt:

```text
Read AGENTS.md, .agents/skills/trekpress-project/SKILL.md and
docs/DESIGN-INTEGRATION.md.

My existing design/theme is at [path or accessible link].
Integrate it with TrekPress. Keep its visual identity and connect its trek
listings, detail pages, itinerary, departures and booking form to actual
TrekPress data. Inspect the existing theme and content model first.

Set up the local preview, implement the integration, run the relevant checks,
and follow the built-in section review and performance workflow.
Give me a working website to review. Preserve existing functionality and
explain any specific feature that cannot be integrated automatically.
```

The default theme is a starting point. A supplied WordPress theme can remain your
active theme while TrekPress Core provides the trekking functionality. Integration
is work performed by the agent; adding a screenshot alone does not change the site.

## Build and review one complete section at a time

This applies whether you describe a new website or supply your own design. You
should not need another prompt to request editable content or explain each section.

1. The agent plans the actual sections and inspects the existing editors/plugins.
2. It builds the header, then the hero, the remaining sections and the footer.
3. For each section it connects the content and agreed layout controls to WordPress
   admin, so routine updates do not need code changes.
4. It saves a test edit, checks the public result and responsive behavior, and
   compares supplied designs with their reference.
5. It shows the completed section and tells you **exactly where to edit its content
   in admin and how to save**, then asks for your review.
6. It applies your feedback before moving to the next dependent section.

For example: “The header is ready. Change your logo in Appearance → Customize →
Site Identity, navigation in Appearance → Menus, and the button in Appearance →
Customize → TrekPress Sections → Header. Use Publish or Save Menu to save.”
The agent must use the actual paths for your active theme.

Both build paths default to section reviews. Say **“Use autonomous delivery”** if
you want it to continue after self-review without waiting between sections. Your
final review remains pending. Progress and actual checks go in PROJECT-PROGRESS.md.

## Update the finished website from admin

The bundled classic theme and plugin provide these starting controls:

| Change | Admin location |
| --- | --- |
| Site name and tagline | Settings → General |
| Logo | Appearance → Customize → Site Identity |
| Header/footer menus | Appearance → Menus |
| Header button, homepage trek section, brand colors and footer labels | Appearance → Customize → TrekPress Sections |
| Public email, phone, address, office hours and social links | Settings → TrekPress Company Details |
| Homepage introduction | Pages → your assigned Homepage |
| Treks, itineraries, destinations, departures, FAQs and testimonials | Trek Framework → the relevant content list |

For your own design, the agent preserves its editor where possible and implements
any missing section fields, media pickers, repeatable content and required layout
controls. It reuses or extends existing functionality and adds another plugin only
for a concrete need. Simply installing a plugin or adding a field does not complete
an integration: the controls must actually update the public section.

The agent maintains [ADMIN-GUIDE.md](ADMIN-GUIDE.md) with the exact paths, save steps
and staff access for your project. Classic and block themes can have different
editing screens. See [the editing workflow](docs/CLIENT-EDITING.md) for what the
agent must implement and verify. The starter does not prebuild every custom design's editor.

## Each designed page has its own template

For both build paths, the agent gives each designed page a dedicated layout entry
file and connects it to an actual WordPress page. Shared headers, footers and
sections stay reusable. For example, an About page can use
`page-templates/template-about.php`, shown in admin as **About Us**.

The agent normally creates/reuses the page, assigns the template and adds its menu
link for you. It then explains how you can do the same manually:

**Pages → Add New/Edit → Template → About Us → Publish/Update → View Page.**

It records the actual page titles, template names and editing steps in ADMIN-GUIDE.md
and verifies that each public URL uses the intended layout. Homepage, blog and trek
archives have special WordPress routing that the agent must handle correctly.
These are project build requirements; example About/Contact templates are not all
prebuilt in the starter. See [page files and assignments](docs/PAGE-TEMPLATES.md).

## The agent completes missing backend features

TrekPress Core is a starting foundation. It does not already contain every feature
your business might need. The agent must inspect your requirements and choose a
suitable approach rather than leaving sections as static mockups.

For example, a hero headline may use page fields; independently managed guides may
need a custom post type (CPT); shared company information uses settings. The agent
can extend TrekPress, create a focused project plugin or configure another suitable
plugin when needed. It makes ordinary technical choices and briefly explains why.
You provide business requirements; you do not need to choose the storage technology.

**Every dynamic feature must be tested**: saved edits and public output, relevant
invalid/empty inputs, permissions, relationships and feature-specific behavior.
New backend logic needs appropriate automated coverage too. The agent records
expected and actual results in PROJECT-PROGRESS.md. An untested feature remains
incomplete even if the design looks finished; baseline tests alone are insufficient.

See [backend choices and testing](docs/BACKEND-DECISIONS.md) for the shared rules
followed by supported agents in both build paths.

## Performance is part of the default workflow

These rules are already in the project instructions and skills; you do not need
to add them to every prompt.

The agent is instructed to obtain the required licensed fonts, host them locally
and load only the needed styles and language coverage. The existing system font
is kept when your design does not require another font.

CSS is generated automatically from the project's actual source and minified for
production. It is rebuilt when templates change; visitors receive compiled CSS.
The workflow also covers responsive images, hero loading, minimal JavaScript and
checks for duplicate assets and layout shifts. These defaults do not need a
separate prompt. Performance results must be measured, not guessed.

## What is automated?

| Work | Who handles it? |
| --- | --- |
| Download/configure local WordPress with the chosen MySQL/MariaDB or SQLite database | Setup command |
| Connect and activate TrekPress Core and the default theme | Setup command |
| Configure starter navigation and the booking page | Setup command |
| Install frontend dependencies and compile CSS | Setup command |
| Turn your description into pages, layouts and populated content | AI agent |
| Adapt your supplied design/theme to TrekPress records and forms | AI agent |
| Build, connect admin controls, verify and present each section in either build path | AI agent |
| Explain where to edit each section and maintain the admin guide | AI agent |
| Obtain required licensed fonts and manage CSS/image loading | AI agent |
| Maintain ignore rules and connect the agreed project repository | AI agent |
| Run code checks, tests and available browser checks | AI agent using repo tools |
| Commit/push each completed section and verified fix to your supplied repo | AI agent |
| Provide the final source release and manual hosting instructions | AI agent |
| Connect cPanel/Plesk/other hosting and deploy the site | You |
| Review the design and approve company facts/content | You |

## Manual local setup without an AI agent

These steps create a **new local starter website**. You then build its design and
populate its editable content yourself, or ask an agent to continue. Do not use a
fresh installation to replace an existing website; follow the
[existing-project migration guidance](docs/PROJECT-WORKSPACE.md#existing-projects-and-repositories).

### 1. Install the prerequisites and clone

Have Git, Python 3.9+, PHP 8+, Node.js 20+ and npm available in your terminal.
PHP needs `mbstring`, `openssl` and `Phar`, plus `mysqli` for MySQL/MariaDB or
`pdo_sqlite` and `sqlite3` for SQLite. Setup checks these requirements. An internet
connection is needed for WordPress/tools and frontend dependency downloads.
The examples below use Bash, such as Linux, macOS or WSL.

```sh
git clone https://github.com/ss4246810/Trekpress.git my-trekking-site
cd my-trekking-site
```

Already cloned? Open a terminal in that outer framework folder. Keep the
framework's Git remote; your client website gets its own repository later.

### 2. Choose your database and run setup

**MySQL/MariaDB:** start your local database server and create a dedicated empty
database and account with access to it using your local database tool. Do not
use a populated database belonging to another site. Set your actual connection
details in the terminal; the password prompt below keeps it out of command history:

```bash
export TREKPRESS_DB_NAME='my_trekking_site'
export TREKPRESS_DB_USER='my_trekking_user'
export TREKPRESS_DB_HOST='localhost'
read -r -s -p 'Local database password: ' TREKPRESS_DB_PASSWORD
echo
export TREKPRESS_DB_PASSWORD
npm run setup -- --project my-site --name "My Trekking Company" --database mysql
unset TREKPRESS_DB_PASSWORD
```

Change those example values to your real database/account. If your authorized
account can create databases, you may instead add `--create-database` to create
the named missing database. It does not install a server or create an account.
If setup fails, resolve its reported connection/access issue before continuing.

**Explicit SQLite alternative:** for local development without a MySQL server,
run this instead of the MySQL setup command:

```sh
npm run setup -- --project my-site --name "My Trekking Company" --database sqlite --delivery-format wordpress-cpanel --review-mode section-by-section
```

Choose one engine (`mysql` or `sqlite`), your `--delivery-format` (`wordpress-cpanel`
for `wp-admin`, `wp-includes` and `wp-content` on `main`, or `source-packages` for
theme/plugin source only), and your `--review-mode` (`section-by-section` or
`uninterrupted`). Setup records these in `trekpress-project.json`, downloads
WordPress, copies the starter theme/plugin, configures the local site, creates
`projects/my-site/.git` on `main`, installs frontend dependencies and builds CSS.
Rerunning `npm run setup` resumes the existing project instead of creating a
duplicate; creating a separate runtime requires `--purpose "<reason>"`.
Add `--demo` only if you want a clearly labeled sample trek.

### 3. Verify with doctor, start the website and log in

From the outer framework folder:

```sh
npm run doctor
npm run start
```

(`--project my-site` is optional once `trekpress-project.json` exists.) Leave
that terminal running. Open `http://127.0.0.1:8090` for the website and
`http://127.0.0.1:8090/wp-admin/` for admin. Read `admin_user` and `admin_password`
from `.cache/projects/my-site/site.json` as explained in
[admin login details](#where-do-i-find-the-admin-login).

If port 8090 is occupied, stop your preview and rerun your setup command with
`--port 8091`, then start again. Use the updated address printed by setup.
For an existing managed project, `npm run setup -- --port 8091`
retains the saved database choice; do not supply a different engine.

### 4. Edit the real project and build

Edit the active theme/plugins inside `projects/my-site/wp-content/`. Use WordPress
admin for saved content. The outer `wp-content/` contains starter packages;
changing those does not update your already copied client theme.
For custom sections, [create their admin controls and save their content first](docs/CONTENT-WORKFLOW.md).

In a second terminal, from the outer framework folder:

```sh
npm run project:build
npm run project:check -- --lint
```

Rebuild after changing Tailwind templates/styles. The starter build does not
automatically rebuild on every edit. For its single Tailwind theme you can run
`npm run project:build -- --watch` while developing. A supplied
theme with a different build system needs its actual build command.
The check command verifies delivery scope and PHP syntax; test your actual pages,
admin edits, content removal, forms and responsive design too.

### 5. Back up content, stop and resume later

Press **Ctrl+C** in the preview terminal to stop it, and in the watch terminal if
you started one. Back up your database and uploaded media privately and
regenerate `SESSION-HANDOFF.md` from verified state:

```sh
npm run project:backup
npm run handoff
```

Next time, open the same outer framework folder and run:

```sh
npm run doctor
npm run start
```

You do not need to clone or install WordPress again. Your source, database and
uploads remain local; keep private backups as well as Git checkpoints.

### 6. Optionally connect your client GitHub repository

Create a separate empty GitHub repository for the website and authenticate your
Git client. Replace the example URL below with your real destination. Keep the
outer framework repository separate:

```sh
npm run setup -- --repo https://github.com/YOUR-ACCOUNT/YOUR-SITE.git
git -C projects/my-site status
git -C projects/my-site diff
```

After reviewing new/untracked files too, building and testing the website:

```sh
npm run project:publish -- --message "Complete and verify initial website"
npm run project:status
```

This commits and pushes the runtime repository to **main** and reports separate
code and content status (a Git push delivers code only; database and media
require separate migration). It requires your Git commit identity and write
access. If the remote already has work, reconcile its history using
[the Git workflow](docs/GIT-WORKFLOW.md); never force-push over it.
Database, uploads and private configuration are excluded. To host the populated
website, follow [manual hosting and initial data migration](docs/LAUNCH.md).

## Move a local SQLite website to live MySQL/MariaDB

**Git moves code; it does not move your database or uploaded media.** Use the
steps below for an initial site launch. If you already developed with MySQL,
follow the normal private database migration in [LAUNCH.md](docs/LAUNCH.md).

A SQLite `.sqlite` file or raw SQLite SQL dump is **not** a phpMyAdmin/MySQL
import. Disabling SQLite or changing database credentials does not convert it.
The [SQLite integration documentation](https://wordpress.org/plugins/sqlite-database-integration/)
explains that switching engines does not transfer the content.

### Choose the transfer method

| Method | What you get | What you must do |
| --- | --- | --- |
| Built-in SQLite Integration 3.x converter | SQL export preserving saved IDs, settings, relationships and supported plugin tables | Export, import into an empty test MySQL database, compare, then verify WordPress before live import |
| WordPress Export/Import below | Supported WordPress content transferred into a fresh MySQL installation | Rebuild settings and verify/remap relationships; this is not a full database conversion |
| Unsupported/custom schemas | Requires a separate migration | Do not discard unsupported objects or assume a generic plugin converts them |

### Convert your supported local database

From the outer TrekPress workspace, replace my-site with your managed project slug:

```sh
npm run db:convert -- --project my-site --output .cache/migrations/my-site-export
```

Your private MySQL file is `.cache/migrations/my-site-export/site.mysql.sql`.
The bundle also contains a consistent SQLite snapshot and a schema/count/checksum
manifest. The command leaves your working site unchanged and refuses to overwrite
an existing bundle. No credentials or database files go to GitHub.

Import the SQL into a **separate empty test MySQL/MariaDB database**, then configure
private `TREKPRESS_MIGRATION_DB_NAME`, `_USER`, `_PASSWORD` and `_HOST` environment
settings for that target and run:

```sh
npm run db:verify -- --bundle .cache/migrations/my-site-export
```

The verifier compares table data, supported schema, indexes and sequences without
writing to the target. Test the actual WordPress runtime/admin too. Then manually
import the tested SQL into an empty live database through phpMyAdmin/your host,
copy uploads separately and configure the real prefix, credentials and URLs.
Do not install fresh WordPress tables before importing this full SQL export.

Read [the complete conversion, verification and hosting steps](docs/SQLITE-MYSQL.md)
for password prompts, standalone `.sqlite` files, supported schema limits, safe
failure recovery and demo/local-data cleanup. SQLite Integration 3.x MySQL metadata
is required; unsupported objects fail rather than being silently omitted. SQL
generation alone does not prove a successful migration or a working live site.

### Manual WordPress content transfer

1. **Back up the local site first.** Keep its source, uploads, config and a
   consistent SQLite backup privately. For a managed project, inspect the database
   DB_PATH in the private `projects/<slug>/wp-config.php`; do not assume a filename. Stop
   the local preview and other writers before taking a backup, then restart it for
   export. Use a SQLite-aware backup method, not a copy of only a live database file.
   Record important page, trek, destination, menu and section settings with their
   selected records so they can be checked or rebuilt.
2. **Export the content locally.** Sign in and open **Tools → Export → All content
   → Download Export File**. Save the XML privately. WordPress exports supported
   posts/pages/custom posts, terms, custom fields and menus; this is not a backup
   of all options, users/passwords, media binaries or arbitrary plugin tables.
   See [the official export guide](https://wordpress.org/documentation/article/tools-export-screen/).
3. **Prepare a separate MySQL target.** In cPanel/Plesk create a new dedicated
   MySQL/MariaDB database and user and grant access. Deploy your tested client
   repository's **main** runtime code using [LAUNCH.md](docs/LAUNCH.md). Configure
   `wp-config.php` privately with those credentials and install fresh WordPress on
   a private test location first. This route creates a new database; it does not
   restore the original table IDs. Choose its table prefix deliberately.
4. **Use the MySQL runtime.** Exclude the local SQLite integration plugin,
   `wp-content/db.php` SQLite drop-in, local SQLite path constants and
   `trekpress-local-mail.php`. Inspect an existing target's drop-ins before changing
   anything; never delete an unrelated host-owned file. Activate TrekPress Core,
   the actual client theme and required plugins before importing, so custom types
   and fields exist. Do not replace your working local SQLite configuration.
5. **Import into the new target.** Open **Tools → Import → WordPress**, install
   the official importer if prompted, select the XML and map authors. Import once
   into this fresh target and inspect errors before retrying; repeated imports
   are not a reliable synchronization system. Follow
   [WordPress's import/export tutorial](https://learn.wordpress.org/lesson/tools-export-and-import/).
6. **Transfer uploaded media separately.** Copy the local
   `projects/<slug>/wp-content/uploads/` tree to the new target's uploads directory,
   preserving relative paths. Attachment metadata normally travels with the XML;
   verify the Media Library and generated image sizes. The importer's download
   attachments option cannot fetch images from your computer's localhost address.
   Copying files alone does not create missing attachment records.
7. **Reconnect settings and relationships.** Set the homepage/posts page in
   **Settings → Reading**, save permalinks, assign navigation locations and page
   templates, and restore actual company/header/footer/theme/plugin settings.
   Re-select ordered trek/blog/destination cards and verify destination/departure
   and other relationships. Imported IDs can differ; custom metadata holding IDs
   may require a tested mapping to new records. Never assume all relationships
   remap automatically. Set production administrator credentials and mail settings.
8. **Replace local URLs safely.** Use a WordPress-aware replacement that handles
   serialized values, after a target backup. If your host provides WP-CLI, run
   the example below from the target WordPress root, replacing both example URLs.
   Review the dry run before the write command. Do not edit serialized SQL with
   a text editor or replace every number to fix changed IDs.

   ```sh
   wp search-replace 'http://127.0.0.1:8090' 'https://your-domain.example' --all-tables-with-prefix --skip-columns=guid --dry-run
   # After reviewing the report and confirming the target backup:
   wp search-replace 'http://127.0.0.1:8090' 'https://your-domain.example' --all-tables-with-prefix --skip-columns=guid
   ```

   Without terminal access, ask your host for a supported serialization-aware
   method. See [WP-CLI search-replace](https://developer.wordpress.org/cli/commands/search-replace/).
   Do not use `wp db export` on SQLite as a converter; its documented operation
   uses a [MySQL dump client](https://developer.wordpress.org/cli/commands/db/export/).
9. **Verify before making the site public.** Compare source and target content,
   cards/order, menus, templates, images, company details and admin edits. Test
   cleared-content hiding, booking storage, permissions, forms and real mail
   delivery, plus HTTPS and public links. Account for omitted plugin/custom-table
   data before declaring the migration complete. Keep the original private backup.

For an already live website accepting bookings or edits, do not import an old
local snapshot over its current database. Plan a separate controlled migration
that preserves new live data. Future Git updates normally change code only.

### Ask your AI to prepare a complete migration

```text
Prepare my existing local SQLite WordPress site for initial MySQL/MariaDB hosting.
Read README.md's SQLite migration section and docs/LAUNCH.md. Preserve my working
site. Inventory its actual database path/prefix, tables, plugin data, options,
IDs/relationships, users, media and local-only components. Make private backups.

Use docs/SQLITE-MYSQL.md and the built-in db:convert/db:verify tools when the source
schema is supported. Stop and report unsupported objects instead of omitting them.
Do not assume a generic plugin, XML export or raw SQLite dump is a full conversion.
Test the full migration on a separate authorized local MySQL database first.
Verify data/IDs/relationships, settings, ordered cards, media, admin changes,
booking data, schema/indexes and actual runtime behavior. Do not silently omit
unsupported tables or claim success before testing. Ask only for missing access.

Provide the tested private MySQL artifact or exact transfer procedure, separate
uploads instructions, actual table prefix, private config requirements, safe URL
replacement, acceptance results and rollback steps. Keep data/credentials out of
GitHub. I will connect hosting and perform the live import manually. Do not change
my current engine, deploy to hosting or overwrite an existing live database.
```

## Why build with this repo?

- **Reuse the trekking system.** Each project starts with content management and
  booking requests instead of rebuilding those features.
- **Choose your design.** Keep the framework and change the theme, or integrate
  an existing design with the help of your agent.
- **Give the agent project context.** `AGENTS.md`, eleven local skills and pinned
  references explain the architecture and working interfaces.
- **Keep projects repeatable.** Automated setup, builds and checks travel with
  the code. Local credentials, databases and uploads stay outside Git.
- **Keep content when the design changes.** Persistent trekking functionality
  belongs to the plugin; presentation belongs to the theme.

## Delivery: AI pushes the project; you connect hosting

**AI builds/tests → pushes to your GitHub repo → you connect cPanel/Plesk/your host.**

Development does not require your hosting login, a domain setup or a staging server.
The AI delivers the tested WordPress project source, active theme/plugins, compiled
production assets and manual hosting instructions. It reports any unfinished or
unverified requirements rather than calling every pushed checkpoint production-ready.

Give the agent your client repository URL:

```text
This is the project destination: git@github.com:MY-ACCOUNT/MY-PROJECT.git
Commit and push each completed section and verified bug/error fix here.
If access fails, tell me the exact problem and ask for the missing access.
Deliver the final tested project and manual hosting instructions.
I will connect and deploy it through my hosting panel myself.
```

Providing the project destination URL already authorizes normal commits/pushes
unless you explicitly choose local-only/no-push work. This also applies to private
repositories. The agent must test access, push every completed section/fix, verify
its result and report **commit + branch + pushed/blocked status**. It must not wait
for you to say “push” repeatedly or silently leave the completed project local.
A private URL still needs working authenticated access; the agent asks if it fails.

### Manually connect cPanel

1. Choose the WordPress site root on hosting; back up any existing site. The
   client repo already includes core, theme/plugins and built assets.
2. In cPanel → Files → Git Version Control, clone your client repo into a private
   directory outside the public WordPress root. For a private repo, configure the
   hosting SSH public key as a repository deploy key first.
3. Open Manage → Pull or Deploy → Update from Remote for the delivered branch.
4. Use a reviewed .cpanel.yml mapping and Deploy HEAD Commit, or the hosting file
   tools, to deploy the runtime files into the intended WordPress site root.
5. Activate the actual theme/plugins, complete private database/uploads migration,
   then configure your domain/HTTPS and verify the site.

### Manually connect Plesk or another host

In Plesk open Websites & Domains → Git → Add Repository, connect your client repo
and private-repo key, and select a manual/non-public deployment setup. Pull Updates,
then copy/deploy the WordPress runtime into the intended site root. Avoid
a whole-project copy into the public site. Other panels follow the same principle;
use their supported Git/file controls.

[The full manual hosting guide](docs/LAUNCH.md) includes path mapping, an initial
cPanel YAML example, private repo access, Plesk instructions, content/media migration
and later updates. The agent fills project-specific slugs/paths and steps in the
handover; unknown hosting paths remain clearly explained placeholders.

**Git does not carry the database or uploads.** Deploy the supplied WordPress
runtime, configure host database credentials privately and migrate initial data
through the supplied private procedure. Local SQLite requires a
compatible migration if hosting uses MySQL/MariaDB. Do not copy local credentials,
SQLite drop-ins or the local email blocker into production. Verify real email,
admin edits, pages and booking requests after installation.

The included GitHub Actions workflow runs checks, not deployment. Keep hosting
pull/deployment manual so a development checkpoint does not unexpectedly go live.
Future code updates preserve the live database/uploads. The AI does not need to
configure your hosting unless you separately request that work.

Booking currently saves **pending requests with USD estimates**. Payments and
inventory-backed reservations require additional integration. Custom-code licensing
and inherited demo-image rights must be confirmed before public redistribution.

## Documentation

- [Independent WordPress project folder and publication](docs/PROJECT-WORKSPACE.md)
- [AI workflow and automated setup](docs/AI-WORKFLOW.md)
- [Coding agent compatibility and verification](docs/AGENT-COMPATIBILITY.md)
- [Integrate a supplied design or theme](docs/DESIGN-INTEGRATION.md)
- [Performance, fonts and generated CSS](docs/PERFORMANCE.md)
- [Section progress and review record](PROJECT-PROGRESS.md)
- [Git setup, exclusions and publication](docs/GIT-WORKFLOW.md)
- [Manual cPanel/Plesk/other hosting after GitHub delivery](docs/LAUNCH.md)
- [Architecture and template contracts](docs/ARCHITECTURE.md)
- [Content model and available helpers](docs/CONTENT-MODEL.md)
- [Customization](docs/CUSTOMIZATION.md) · [QA checklist](docs/QA-CHECKLIST.md)
- [Manual/existing-site setup](docs/QUICKSTART.md)
- [Developer references](dev-references/README.md)
- [Booking scope](docs/BOOKING.md) · [Source and notices](THIRD-PARTY-NOTICES.md)
