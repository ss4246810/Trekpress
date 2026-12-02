#!/usr/bin/env python3
"""Fetch optional reference sources at the revisions recorded in the manifest."""
import argparse
import json
from pathlib import Path
import subprocess
import tempfile

ROOT = Path(__file__).resolve().parents[1]


def git(*args):
    return subprocess.run(['git', *map(str, args)], check=True)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('names', nargs='*', help='Reference names; omit to fetch all')
    args = parser.parse_args()
    refs = json.loads((ROOT / 'dev-references/manifest.json').read_text())
    unknown = set(args.names) - {item['name'] for item in refs}
    if unknown:
        parser.error('Unknown references: ' + ', '.join(sorted(unknown)))
    for item in refs:
        if args.names and item['name'] not in args.names:
            continue
        target = ROOT / 'dev-references' / item['name']
        if target.exists():
            print(f'Skipping existing {target.name}; never overwrite local references.')
            continue
        # Failed downloads never leave an incomplete reference at the final path.
        with tempfile.TemporaryDirectory(prefix='.fetch-', dir=target.parent) as staging:
            checkout = Path(staging) / item['name']
            git('init', '-b', 'reference', checkout)
            git('-C', checkout, 'remote', 'add', 'origin', item['url'])
            git('-C', checkout, 'fetch', '--depth=1', 'origin', item['commit'])
            git('-C', checkout, 'checkout', '--detach', 'FETCH_HEAD')
            checkout.rename(target)


if __name__ == '__main__':
    main()
