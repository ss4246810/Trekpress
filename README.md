# TrekPress

**Clone the repo. Describe your trekking website. Let your AI agent build it.**

TrekPress gives an AI coding agent a working WordPress trekking framework, project
instructions, skills, developer references and automated local setup. The agent
uses these to build your website—or connect your own design to the same system.

You bring the company idea, content and design preferences. TrekPress supplies the
reusable foundation: treks, destinations, itineraries, departures, price estimates,
FAQs, testimonials and booking requests.

## Start here

### 1. Clone TrekPress

```sh
git clone https://github.com/ss4246810/Trekpress.git my-trekking-site
cd my-trekking-site
```

### 2. Open the folder in your AI coding agent

Codex, Google Antigravity and the other coding agents listed below have repository
entry files included. Open the cloned repository root as the workspace.

Use an agent that can read the project files, edit code and run terminal commands.
The development machine needs **Git, Node 20+ with npm, Python 3.9+, and PHP 8+
with the extension for the selected database**. The agent checks available
database services first. It uses MySQL/MariaDB when usable access is available,
or SQLite for a local preview without a database server. Docker is not required.

### 3. Tell the agent what to build

Copy this prompt and change the company details:

```text
Read AGENTS.md and .agents/skills/trekpress-project/SKILL.md.

Build a trekking website for [company name].
Style: [describe colors, layout and the feeling you want].
Pages: Home, Treks, Destinations, About, Contact and Booking.
Content/assets: [provide what you have, or ask for clearly labeled placeholders].

Write my requirements into PROJECT-BRIEF.md. Run the automated local setup,
implement the website with the existing TrekPress framework, configure its
pages and navigation, and test the result. Start the local preview and give
me the website URL and admin login location. Complete the implementation;
do not stop after giving me a plan or manual installation instructions.
```

The agent does the setup and development. You review the preview and ask for
changes in ordinary language: “make the homepage more minimal,” “change the brand
to blue,” or “use these supplied trek details.”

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
dedicated project database when available. If none is usable, it uses SQLite for
the local preview. Existing WordPress sites keep their configured database.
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
It also records whether you want local commits or authorized pushes, so you do not
have to write Git commands or keep repeating your preference.

Your cloned TrekPress remote is not automatically the destination for a client
website. Before committing/pushing, the agent reviews the file list, protects
private inputs, keeps required assets and verifies the destination. Once the
required project/history choice is recorded, work can continue while optional
publication/exclusion preferences are pending. See [the Git workflow](docs/GIT-WORKFLOW.md).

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
| Prepare staging and configure supported Git deployment | AI agent, with hosting access and agreed scope |
| Review the design and approve company facts/content | You |

The local setup is available directly too:

```sh
npm run setup -- --name "My Trekking Company"
npm run start
```

The default preview is `http://127.0.0.1:8090`. Local admin credentials are saved in
`.cache/local/site.json`. Add `--demo` to setup for one clearly labeled sample trek.
Setup reruns retain local content. See [the agent workflow](docs/AI-WORKFLOW.md)
for prerequisites, another port, existing-site integration and verification.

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

## Go live with AI and Git

Your project can use this release flow:

**Client Git repository → checks/build → WordPress hosting → your live domain.**

Git stores and delivers code. Hosting runs WordPress, its database and uploaded
media. GitHub Pages cannot run this WordPress backend; choose hosting that supports
WordPress. The local preview setup does not provision a public hosting account.

1. **Provide the target:** your client repository/branch, WordPress host and domain.
   The agent reuses details already recorded and requests only missing access
   through a private mechanism. You choose any paid hosting/domain purchase.
2. **Let the agent prepare deployment:** it inspects your host and connects the
   supported Git deployment method, or configures an appropriate transfer workflow.
   It builds and deploys the actual theme and required plugins to staging first.
3. **Move website data:** it backs up and migrates the pages, treks, menus, settings
   and uploads separately. Local SQLite needs a tested migration if the live host
   uses MySQL/MariaDB. A Git push alone does not move this content.
4. **Review the staging result:** the agent tests pages, admin edits, booking requests,
   real email delivery and the deployment process, then shows the release and results.
5. **Launch within your authorization:** the agent deploys the verified release,
   configures the domain/HTTPS when authorized, checks the live site and records
   the live URL, commit, backups and rollback steps.

Use this prompt when ready:

```text
Read AGENTS.md and docs/LAUNCH.md. Prepare this existing project for launch
with Git-based code deployment to my WordPress hosting.

Repository/branch: [use the recorded client repo, or provide it]
Hosting: [your WordPress host/server]
Domain: [your domain]
Staging: [existing staging URL, or inspect how the host can provide one]

Inspect my existing site and hosting first. Reuse access and decisions already
provided; ask only for missing information through a private mechanism.
Preserve my design, content and live customer data. Prepare backups, deploy
and test staging, and show the exact release and rollback plan. If production
launch is not already authorized, ask before the production cutover.

Configure supported Git deployment for future code updates where available.
Keep production database/uploads persistent; never replace them on every push.
After an authorized launch, verify the actual live domain and give me the
live URL, source commit, test results and any remaining issues.
```

The included GitHub Actions workflow currently runs **checks, not live deployment**.
Your host-specific deployment must be configured and tested. Credentials, database
dumps and private backups stay out of Git. Local email interception must not be
deployed; live booking email needs a real delivery test.

See [the complete launch workflow](docs/LAUNCH.md) for deployment, initial data
migration, future updates and rollback.

Booking currently saves **pending requests with USD estimates**. Payments and
inventory-backed reservations require additional integration. Custom-code licensing
and inherited demo-image rights must be confirmed before public redistribution.

## Documentation

- [AI workflow and automated setup](docs/AI-WORKFLOW.md)
- [Coding agent compatibility and verification](docs/AGENT-COMPATIBILITY.md)
- [Integrate a supplied design or theme](docs/DESIGN-INTEGRATION.md)
- [Performance, fonts and generated CSS](docs/PERFORMANCE.md)
- [Section progress and review record](PROJECT-PROGRESS.md)
- [Git setup, exclusions and publication](docs/GIT-WORKFLOW.md)
- [Go live with AI, Git and WordPress hosting](docs/LAUNCH.md)
- [Architecture and template contracts](docs/ARCHITECTURE.md)
- [Content model and available helpers](docs/CONTENT-MODEL.md)
- [Customization](docs/CUSTOMIZATION.md) · [QA checklist](docs/QA-CHECKLIST.md)
- [Manual/existing-site setup](docs/QUICKSTART.md)
- [Developer references](dev-references/README.md)
- [Booking scope](docs/BOOKING.md) · [Source and notices](THIRD-PARTY-NOTICES.md)
