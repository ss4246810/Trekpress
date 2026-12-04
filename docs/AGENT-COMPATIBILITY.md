# Coding agent compatibility

TrekPress uses normal files, PHP/Python scripts and npm commands. There is no
required model API, agent SDK or MCP server. The development machine still needs
the prerequisites in AI-WORKFLOW.md and an agent able to read/write files and run
commands. Browser screenshots require browser tools or a browser test runner.

## Included instruction entrypoints

| Coding agent | Repository entrypoint | How it reaches shared instructions |
| --- | --- | --- |
| Codex | `AGENTS.md` | Native repository instructions |
| Google Antigravity | `AGENTS.md`; `.agents/rules/trekpress.md` | Native rules plus a small always-on pointer |
| Older Antigravity workspace-rule layouts | `.agent/rules/trekpress.md` | Legacy always-on pointer; check support in the installed version |
| Claude Code | `CLAUDE.md` | Native `@AGENTS.md` import, then task-specific shared files |
| Gemini CLI | `GEMINI.md` | Native `@./AGENTS.md` import, then task-specific shared files |
| Cursor-compatible editor agents | `.cursor/rules/trekpress.mdc` | Always-applied project rule pointing to shared files |
| GitHub Copilot agent-capable clients | `.github/copilot-instructions.md` | Repository instructions pointing to shared files |
| Windsurf-compatible / Devin Local agents | `.windsurf/rules/trekpress.md`; `AGENTS.md` | Always-on legacy rule pointer and shared root instructions |

These files are committed: users do not need to create them after cloning. Open
the repository root as the workspace so discovery can find them. Enable project
instructions and the tools needed for the requested work in your chosen client.
Copilot instruction support depends on client/feature; autocomplete alone is not
an end-to-end website-building workflow. Legacy entry files do not guarantee every
historical release supports the current format.

The entry files are deliberately small. All substantive behavior stays in
AGENTS.md, the shared `.agents/skills/` files and docs. Agents with different skill
discovery can read SKILL.md as an ordinary file; we do not copy eleven skill trees
into each vendor directory. If multiple entrypoints load, read the shared rules
once and continue with the task. Do not recursively reload the same instructions.

## Same user workflow

Clone the repo, open its root in the coding agent and use either README prompt.
Setup, design matching, performance, Git choices and section review are the same.
The agent uses the tool names available in its own environment. No project rule
turns off an agent's sandbox, approvals, account limits or organization policies.

If a client does not discover any of these entrypoints, use this portable opener:

```text
Read AGENTS.md and .agents/skills/trekpress-project/SKILL.md from this
repository. Follow the shared workflow to build my trekking website:
[company details, supplied design and requirements].
Use your available tools and report any missing capability precisely.
```

An agent that cannot access the project files or execute commands cannot provision
this local site until those capabilities are available. Continue other useful work
where possible; do not silently report a plan as a running website.

## Verify compatibility in the chosen client

To check its actual loaded context without modifying the project, ask:

```text
Read only. Identify the TrekPress repository instruction entrypoint you used,
the project-build skill, the setup/start commands, the section-review and admin-editing
default and the Git destination rule. Do not edit files, run setup or show secrets.
```

Expected facts: AGENTS.md is the shared source; the project skill is
`.agents/skills/trekpress-project/SKILL.md`; commands are `npm run setup` and
`npm run start`; both build paths use section reviews unless autonomous delivery
was requested; an inherited framework remote is not an assumed client destination.
Before setup/implementation, a new project's name and existing/new repository or
explicit local-only choice must be recorded; missing answers require asking first.
Known project details are reused, and implementation tasks get progress records.
SESSION-HANDOFF.md and SESSION-CONTINUITY.md provide shared checkpoints for a new
chat/agent. It must verify actual saved state and resume the next step; Git alone
does not transfer the local database/uploads. Do not assume cross-agent chat memory.
This checks observed instruction use, not just whether a rule file exists.

For a real build evaluation, use a disposable clone with identical supplied inputs.
Record client/version, agent model, OS, enabled tools, context evidence, setup/test
results, section screenshots and actual review decisions in PROJECT-PROGRESS.md.
Exercise a supplied design and booking workflow. Report which agent-specific runs
were actually performed rather than declaring all agents certified from one test.

## Keep entrypoints consistent

```sh
npm run agents:check
# Maintainers: regenerate only the managed entry files after updating the generator.
npm run agents:sync
```

The first command is also part of `npm run check`. It checks entry files against
their definitions and shared sources; it does not run any LLM. Generation refuses
to overwrite unmarked user-owned files or write through linked config directories.
Keep client-specific instructions in the shared sources or separate appropriate
user-owned rule files. Do not put personal global settings or credentials here.

## Verification status and sources

Entry formats were checked against official documentation on 2026-12-02. Local
validation covers generated files, source references and overwrite guards. Existing
WordPress setup/tests were exercised in this Codex-driven workspace. Separate
end-to-end builds inside Antigravity, Claude, Gemini, Cursor, Copilot and Windsurf
have not been performed. Agent behavior also depends on version, model and enabled
tools; support here means documented entrypoints and a shared executable workflow.

Official sources: [Codex AGENTS.md](https://developers.openai.com/codex/guides/agents-md),
[Antigravity rules](https://antigravity.google/docs/rules),
[Claude project memory/imports](https://code.claude.com/docs/en/memory),
[Gemini CLI context](https://geminicli.com/docs/cli/gemini-md/),
[Cursor-compatible rules](https://cursor.com/docs/context/rules),
[Copilot instruction support](https://docs.github.com/en/copilot/reference/custom-instructions-support),
[Windsurf-compatible customization](https://docs.windsurf.com/windsurf/cascade/memories).

## Source delivery default

A repository URL provided as the client project's output destination authorizes
normal commits/pushes unless explicitly restricted. Each completed section or
verified fix is committed/pushed with actual status reported. An inaccessible
private repository requires a prompt access request and explicit blocked/unpushed
record, not silent local-only delivery. Default hosting connection/deployment is
manual by the user, following LAUNCH.md; development does not need hosting access.

## Independent runtime delivery

For new builds use PROJECT-WORKSPACE.md: projects/<slug>/ holds full WordPress and
its own client Git. AI instructions/history stay in the outer clone; private state
stays in .cache/projects/<slug>/. Build/check/publish that inner runtime, not the
framework. Existing old layouts require a verified migration; do not restart them.
