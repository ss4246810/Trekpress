#!/usr/bin/env python3
"""Serve the managed local preview on loopback; never serve a production site."""
import json
import argparse
import os
from pathlib import Path
import shutil
import socket
import subprocess
import sys
from setup import project_paths

ROOT = Path(__file__).resolve().parents[1]


def main():
    from manifest import load_manifest
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--project')
    args = parser.parse_args()
    project_slug = args.project
    if not project_slug:
        manifest = load_manifest(ROOT)
        if manifest and manifest.get('project'):
            project_slug = manifest['project']
    site = ROOT / '.cache/local/wordpress'
    state_path = ROOT / '.cache/local/site.json'
    if project_slug:
        try:
            site, _, state_path = project_paths(ROOT, project_slug)
        except RuntimeError as error:
            print(str(error), file=sys.stderr)
            return 1
    if not state_path.exists():
        print('Run npm run setup first.', file=sys.stderr)
        return 1
    state = json.loads(state_path.read_text())
    if state.get('managed_by') != 'trekpress-local-v1' or (project_slug and state.get('project') != project_slug) or not shutil.which('php'):
        print('A managed local setup and PHP on PATH are required.', file=sys.stderr)
        return 1
    port = int(state['port'])
    try:
        with socket.socket() as listener:
            listener.bind(('127.0.0.1', port))
    except OSError:
        print('Port is occupied. Rerun npm run setup -- --port <free-port>, then npm run start.', file=sys.stderr)
        return 1
    env = os.environ.copy()
    env['TREKPRESS_WORDPRESS_PATH'] = str(site)
    print('Preview: ' + state['url'] + '\nAdmin: ' + state['url'] + '/wp-admin/\nStop with Ctrl+C.', flush=True)
    try:
        return subprocess.call(['php', '-S', '127.0.0.1:' + str(port), '-t',
                                env['TREKPRESS_WORDPRESS_PATH'], str(ROOT / 'scripts/router.php')], env=env)
    except KeyboardInterrupt:
        return 0


if __name__ == '__main__':
    sys.exit(main())
