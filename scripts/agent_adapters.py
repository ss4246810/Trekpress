#!/usr/bin/env python3
"""Generate/check thin agent entry files; project rules remain in AGENTS.md."""
import argparse
import os
from pathlib import Path
import sys

ROOT = Path(__file__).resolve().parents[1]
MARKER = '<!-- Managed by scripts/agent_adapters.py. Edit shared rules in AGENTS.md. -->'
SOURCES = ('AGENTS.md', '.agents/skills/trekpress-project/SKILL.md', 'docs/AI-WORKFLOW.md')
ADAPTERS = {
    'CLAUDE.md': ('', '@AGENTS.md\n\n'),
    'GEMINI.md': ('', '@./AGENTS.md\n\n'),
    '.agents/rules/trekpress.md': ('---\ntrigger: always_on\ndescription: TrekPress shared project workflow and implementation rules.\n---\n\n', ''),
    '.agent/rules/trekpress.md': ('---\ntrigger: always_on\ndescription: TrekPress shared project workflow and implementation rules.\n---\n\n', ''),
    '.cursor/rules/trekpress.mdc': ('---\ndescription: TrekPress shared project workflow and implementation rules.\nalwaysApply: true\n---\n\n', ''),
    '.github/copilot-instructions.md': ('', ''),
    '.windsurf/rules/trekpress.md': ('---\ntrigger: always_on\ndescription: TrekPress shared project workflow and implementation rules.\n---\n\n', ''),
}


def render(entry, root=ROOT):
    frontmatter, imports = ADAPTERS[entry]

    def link(source):
        relative = os.path.relpath(root / source, (root / entry).parent).replace(os.sep, '/')
        return '[' + source + '](' + relative + ')'

    return frontmatter + MARKER + '\n\n# TrekPress agent entrypoint\n\n' + imports + (
        'Read ' + link(SOURCES[0]) + ' before project work unless it is already loaded.\n'
        'For website builds or supplied-design integration, read ' + link(SOURCES[1]) + '\n'
        'and ' + link(SOURCES[2]) + ', then carry out the requested implementation.\n'
        'The shared rules cover setup, performance, design review, Git choices and verification.\n'
        'Read relevant SKILL.md files directly when native skill discovery is unavailable.\n'
        'Use your own file, terminal and browser tools; respect their permissions and report\n'
        'missing capabilities. This entrypoint does not grant access or change global settings.\n'
        'Keep project rules in the shared sources; do not maintain a separate workflow here.\n'
    )


def check(root=ROOT):
    issues = []
    for source in SOURCES:
        if not (root / source).is_file():
            issues.append('Missing shared instruction source: ' + source)
    for entry in ADAPTERS:
        path = root / entry
        if not path.is_file():
            issues.append('Missing agent entrypoint: ' + entry)
        elif path.read_text(encoding='utf-8') != render(entry, root):
            issues.append('Agent entrypoint differs from its generated definition: ' + entry)
    return issues


def sync(root=ROOT):
    # Preflight every target before writing any file; preserve user-owned settings.
    for source in SOURCES:
        if not (root / source).is_file():
            raise RuntimeError('Missing shared instruction source: ' + source)
    for entry in ADAPTERS:
        path = root / entry
        parent = root
        for part in Path(entry).parts[:-1]:
            parent = parent / part
            if parent.is_symlink() or (parent.exists() and not parent.is_dir()):
                raise RuntimeError('Refusing to write through a linked or non-directory agent folder: ' + str(parent))
        if path.is_symlink() or (path.exists() and (not path.is_file() or MARKER not in path.read_text(encoding='utf-8'))):
            raise RuntimeError('Refusing to overwrite a user-owned agent file: ' + entry)
    for entry in ADAPTERS:
        path = root / entry
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text(render(entry, root), encoding='utf-8')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--check', action='store_true', help='Verify entry files without modifying them')
    args = parser.parse_args()
    try:
        if not args.check:
            sync()
        issues = check()
        if issues:
            print('\n'.join(issues), file=sys.stderr)
            return 1
        print('Agent entrypoint files and shared instruction sources are consistent. This is a configuration check, not an agent runtime certification.')
        return 0
    except (RuntimeError, OSError, UnicodeError) as error:
        print(str(error), file=sys.stderr)
        return 1


if __name__ == '__main__':
    sys.exit(main())
