#!/usr/bin/env python3
"""Verify that the running preview, source, database, Git remote/branch and docs match trekpress-project.json."""
import argparse
import json
from pathlib import Path
import re
import sqlite3
import subprocess
import sys
from urllib.error import URLError
from urllib.request import Request, urlopen

from manifest import load_manifest, update_delivery_status
from project import git, require_repository
from setup import project_paths

ROOT = Path(__file__).resolve().parents[1]


def parse_wp_config_constant(config_text, name):
    pattern = r"define\(\s*['\"]" + re.escape(name) + r"['\"]\s*,\s*['\"]([^'\"]*)['\"]\s*\)"
    match = re.search(pattern, config_text)
    return match.group(1) if match else None


def check_preview_http(url):
    req = Request(url, headers={'User-Agent': 'TrekPress-Doctor/1.0'})
    try:
        with urlopen(req, timeout=5) as resp:
            return True, resp.status, None
    except URLError as error:
        return False, None, str(error.reason)
    except Exception as error:
        return False, None, str(error)


def run_doctor(root=ROOT, require_running=False):
    findings = []  # list of (level, area, message) where level in ('OK', 'WARN', 'MISMATCH')

    def add(level, area, message):
        findings.append((level, area, message))

    manifest = load_manifest(root)
    if not manifest:
        add('MISMATCH', 'manifest', 'Missing trekpress-project.json. Run npm run setup -- --project <slug> first.')
        return findings

    required_keys = ('project', 'canonical_folder', 'branch', 'preview_url', 'database',
                     'active_theme', 'active_plugins', 'delivery_format', 'review_mode')
    missing_keys = [k for k in required_keys if k not in manifest]
    if missing_keys:
        add('MISMATCH', 'manifest', 'Manifest missing required fields: ' + ', '.join(missing_keys))
        return findings

    slug = manifest['project']
    add('OK', 'manifest', f'Project "{slug}" ({manifest["delivery_format"]}, review={manifest["review_mode"]})')

    try:
        site, local, state_path = project_paths(root, slug)
    except RuntimeError as error:
        add('MISMATCH', 'source', str(error))
        return findings

    expected_folder = (root / manifest['canonical_folder']).resolve()
    if not site.is_dir() or site.resolve() != expected_folder:
        add('MISMATCH', 'source', f'Canonical folder missing or differs: {manifest["canonical_folder"]}')
    else:
        add('OK', 'source', f'Canonical folder verified: {manifest["canonical_folder"]}')

    if not state_path.is_file():
        add('MISMATCH', 'state', f'Missing private state file: {state_path.relative_to(root)}')
        state = {}
    else:
        state = json.loads(state_path.read_text())
        if state.get('project') != slug:
            add('MISMATCH', 'state', f'Private state project "{state.get("project")}" != manifest "{slug}"')

    # Theme & plugins path checks
    theme_path = root / manifest['active_theme']
    if not theme_path.is_dir() or theme_path.is_symlink():
        add('MISMATCH', 'theme', f'Active theme path missing or symlinked: {manifest["active_theme"]}')
    else:
        add('OK', 'theme', f'Active theme directory: {manifest["active_theme"]}')

    for plugin_rel in manifest.get('active_plugins', []):
        plugin_path = root / plugin_rel
        if not plugin_path.is_dir() or plugin_path.is_symlink():
            add('MISMATCH', 'plugins', f'Active plugin path missing or symlinked: {plugin_rel}')
        else:
            add('OK', 'plugins', f'Active plugin directory: {plugin_rel}')

    # Database checks
    db = manifest['database']
    engine = db.get('engine')
    config_file = site / 'wp-config.php'
    dropin = site / 'wp-content/db.php'
    if not config_file.is_file():
        add('MISMATCH', 'database', 'Missing wp-config.php in canonical folder.')
    else:
        config_text = config_file.read_text()
        if engine == 'sqlite':
            expected_db_path = (root / db['location']).resolve()
            configured_db_path = parse_wp_config_constant(config_text, 'DB_PATH')
            if not configured_db_path or Path(configured_db_path).resolve() != expected_db_path:
                add('MISMATCH', 'database', f'wp-config.php DB_PATH ({configured_db_path}) != manifest ({expected_db_path})')
            elif not dropin.is_file():
                add('MISMATCH', 'database', 'SQLite engine configured but wp-content/db.php drop-in is missing.')
            elif not expected_db_path.is_file():
                add('MISMATCH', 'database', f'SQLite database file missing: {db["location"]}')
            else:
                try:
                    from contextlib import closing
                    with closing(sqlite3.connect(str(expected_db_path))) as conn:
                        row = conn.execute('PRAGMA integrity_check;').fetchone()
                    if row and row[0].lower() == 'ok':
                        add('OK', 'database', f'SQLite verified: {db["location"]}')
                    else:
                        add('MISMATCH', 'database', f'SQLite integrity check failed: {row}')
                except sqlite3.Error as error:
                    add('MISMATCH', 'database', f'SQLite error: {error}')
        elif engine == 'mysql':
            if dropin.exists():
                add('MISMATCH', 'database', 'MySQL engine configured but SQLite wp-content/db.php drop-in exists.')
            else:
                cfg_name = parse_wp_config_constant(config_text, 'DB_NAME')
                cfg_host = parse_wp_config_constant(config_text, 'DB_HOST')
                expected_loc = f'mysql://{cfg_host}/{cfg_name}'
                if expected_loc != db.get('location'):
                    add('MISMATCH', 'database', f'wp-config.php MySQL ({expected_loc}) != manifest ({db.get("location")})')
                else:
                    add('OK', 'database', f'MySQL configuration matches manifest: {expected_loc}')
        else:
            add('MISMATCH', 'database', f'Unsupported database engine in manifest: {engine}')

    # WP-CLI runtime option verification when available
    cli = local / 'tools/wp-cli.phar'
    if cli.is_file() and (site / 'wp-load.php').is_file() and config_file.is_file():
        def wp_get(*args):
            return subprocess.run(
                ['php', '-d', 'error_reporting=8191', str(cli), '--path=' + str(site), *args],
                cwd=root, capture_output=True, text=True,
            )

        res_home = wp_get('option', 'get', 'home')
        if res_home.returncode == 0 and res_home.stdout.strip().rstrip('/') != manifest['preview_url'].rstrip('/'):
            add('MISMATCH', 'wordpress', f'WordPress home ({res_home.stdout.strip()}) != manifest preview_url ({manifest["preview_url"]})')
        res_theme = wp_get('option', 'get', 'stylesheet')
        expected_theme_slug = Path(manifest['active_theme']).name
        if res_theme.returncode == 0 and res_theme.stdout.strip() != expected_theme_slug:
            add('MISMATCH', 'wordpress', f'WordPress active theme ({res_theme.stdout.strip()}) != manifest ({expected_theme_slug})')

    # Git repository & branch checks
    try:
        require_repository(site)
        actual_branch = git(site, 'symbolic-ref', '--short', 'HEAD').stdout.strip()
        if actual_branch != manifest['branch']:
            add('MISMATCH', 'git', f'Git branch "{actual_branch}" != manifest branch "{manifest["branch"]}"')
        else:
            add('OK', 'git', f'Git branch verified: {actual_branch}')

        expected_repo = manifest.get('repository')
        remote_res = git(site, 'remote', 'get-url', 'origin', check=False)
        if expected_repo:
            if remote_res.returncode != 0:
                add('MISMATCH', 'git', f'Git origin missing; expected {expected_repo}')
            else:
                fetch_urls = git(site, 'remote', 'get-url', '--all', 'origin').stdout.splitlines()
                push_urls = git(site, 'remote', 'get-url', '--push', '--all', 'origin').stdout.splitlines()
                if fetch_urls != [expected_repo] or push_urls != [expected_repo]:
                    add('MISMATCH', 'git', f'Git origin ({fetch_urls}) != manifest repository ({expected_repo})')
                else:
                    add('OK', 'git', f'Git origin verified: {expected_repo}')
        elif remote_res.returncode == 0:
            add('MISMATCH', 'git', f'Git origin is set ({remote_res.stdout.strip()}) but manifest repository is null')
        else:
            add('OK', 'git', 'Local-only repository (no remote configured)')
    except RuntimeError as error:
        add('MISMATCH', 'git', str(error))

    # Running preview check
    ok, status_code, err = check_preview_http(manifest['preview_url'])
    if ok and status_code and status_code < 500:
        add('OK', 'preview', f'Preview responding at {manifest["preview_url"]} (HTTP {status_code})')
        update_delivery_status(root, 'preview_verified', {'status': 'yes', 'url': manifest['preview_url']})
    else:
        level = 'MISMATCH' if require_running else 'WARN'
        add(level, 'preview', f'Preview not responding at {manifest["preview_url"]} ({err or status_code}). Start with: npm run start')

    # Documented handoff consistency check (prefer per-project docs under .cache/projects/<slug>/docs/)
    handoff_file = local / 'docs' / 'SESSION-HANDOFF.md'
    if not handoff_file.is_file():
        handoff_file = root / 'SESSION-HANDOFF.md'
    if handoff_file.is_file():
        text = handoff_file.read_text()
        branch_match = re.search(r'^\s*-\s*\*\*Branch\*\*:\s*`([^`]+)`', text, re.MULTILINE)
        if branch_match and branch_match.group(1) != manifest['branch']:
            add('MISMATCH', 'docs', f'SESSION-HANDOFF.md branch ({branch_match.group(1)}) != manifest ({manifest["branch"]})')
        url_match = re.search(r'^\s*-\s*\*\*Preview URL\*\*:\s*(\S+)', text, re.MULTILINE)
        if url_match and url_match.group(1).rstrip('/') != manifest['preview_url'].rstrip('/'):
            add('MISMATCH', 'docs', f'SESSION-HANDOFF.md preview URL ({url_match.group(1)}) != manifest ({manifest["preview_url"]})')

    return findings


def fix_doctor(root=ROOT):
    """Auto-fix safe, deterministic mismatches (such as stale handoff docs)."""
    from handoff import generate_handoff
    findings = run_doctor(root, require_running=False)
    manifest = load_manifest(root)
    if not manifest:
        return findings, []
    slug = manifest['project']
    _, local, _ = project_paths(root, slug)
    handoff_file = local / 'docs' / 'SESSION-HANDOFF.md'
    has_doc_mismatch = any(level == 'MISMATCH' and area == 'docs' for level, area, _ in findings)
    fixed = []
    if has_doc_mismatch or not handoff_file.is_file():
        out = generate_handoff(root)
        fixed.append(f'Regenerated {out.relative_to(root)}')
    return run_doctor(root, require_running=False), fixed


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--require-running', action='store_true', help='Fail if the local preview server is not currently running')
    parser.add_argument('--fix', action='store_true', help='Auto-fix safe mismatches (such as stale SESSION-HANDOFF.md)')
    args = parser.parse_args(argv)
    if args.fix:
        findings, fixed = fix_doctor(ROOT)
        for item in fixed:
            print(f'[FIXED] {item}')
    else:
        findings = run_doctor(ROOT, require_running=args.require_running)
    if args.fix and args.require_running:
        findings = run_doctor(ROOT, require_running=True)
    mismatches = 0
    for level, area, message in findings:
        print(f'[{level}] {area}: {message}')
        if level == 'MISMATCH':
            mismatches += 1
    if mismatches:
        print(f'\nDoctor found {mismatches} mismatch(es). Resolve them before starting implementation.', file=sys.stderr)
        return 1
    print('\nDoctor checks passed.')
    return 0


if __name__ == '__main__':
    sys.exit(main())
