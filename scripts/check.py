#!/usr/bin/env python3
"""Fail on syntax errors, missing distribution files, or accidental site files."""
from pathlib import Path
import ast
import json
import shutil
import subprocess
import sys
from agent_adapters import check as check_agent_adapters

ROOT = Path(__file__).resolve().parents[1]


def main():
    errors = check_agent_adapters(ROOT)
    for command in ('php', 'node'):
        if not shutil.which(command):
            errors.append(f'{command} is required on PATH')
    for name in ('wp-config.php', 'wp-admin', 'wp-includes', 'wp-content/uploads', 'wp-content/debug.log'):
        if (ROOT / name).exists():
            errors.append(f'Site-specific file must not be distributed: {name}')
    for name in ('AGENTS.md', 'package-lock.json', 'dev-references/manifest.json', 'wp-content/themes/trekking-platform-theme/assets/css/app.css'):
        if not (ROOT / name).is_file():
            errors.append(f'Missing required file: {name}')
    for path in list((ROOT / 'scripts').glob('*.py')) + list((ROOT / 'tests').glob('*.py')):
        try:
            ast.parse(path.read_text(), filename=str(path))
        except SyntaxError as error:
            errors.append(str(error))
    for path in ROOT.glob('.agents/skills/*/SKILL.md'):
        if not path.read_text().startswith('---\nname:'):
            errors.append(f'Invalid skill metadata: {path.relative_to(ROOT)}')
    for path in ROOT.rglob('*.json'):
        if any(part in ('node_modules', '.cache', 'projects', 'dev-references', '.git') for part in path.relative_to(ROOT).parts):
            continue
        try:
            json.loads(path.read_text())
        except (ValueError, UnicodeError) as error:
            errors.append(f'{path}: {error}')
    if shutil.which('php'):
        for path in sorted(list((ROOT / 'wp-content').rglob('*.php')) + list((ROOT / 'tests').glob('*.php')) + list((ROOT / 'scripts').glob('*.php'))):
            result = subprocess.run(['php', '-l', str(path)], capture_output=True, text=True)
            if result.returncode:
                errors.append(result.stdout + result.stderr)
    if shutil.which('node'):
        for path in (ROOT / 'wp-content').rglob('*.js'):
            result = subprocess.run(['node', '--check', str(path)], capture_output=True, text=True)
            if result.returncode:
                errors.append(result.stderr)
    if errors:
        print('\n'.join(errors), file=sys.stderr)
        return 1
    print('PHP, JavaScript, Python, JSON, skills, build assets and distribution boundaries passed.')
    return 0


if __name__ == '__main__':
    sys.exit(main())
