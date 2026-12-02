#!/usr/bin/env python3
"""Copy or symlink custom packages into an existing disposable WordPress install."""
import argparse
from pathlib import Path
import shutil

ROOT = Path(__file__).resolve().parents[1]


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--path', required=True, type=Path, help='Existing WordPress root')
    parser.add_argument('--link', action='store_true', help='Symlink packages for local development')
    args = parser.parse_args()
    target = args.path.expanduser().resolve()
    if target == ROOT or not (target / 'wp-load.php').is_file():
        parser.error('--path must be a separate, installed WordPress root')
    packages = [Path('plugins/trekking-platform-core'), Path('themes/trekking-platform-theme')]
    for package in packages:
        destination = target / 'wp-content' / package
        if destination.exists() or destination.is_symlink():
            parser.error(f'Refusing to overwrite existing package: {destination}')
    for package in packages:
        source = ROOT / 'wp-content' / package
        destination = target / 'wp-content' / package
        destination.parent.mkdir(parents=True, exist_ok=True)
        if args.link:
            destination.symlink_to(source, target_is_directory=True)
        else:
            shutil.copytree(source, destination)
        print(f'Installed {package}')
    print('Activate TrekPress Core, then TrekPress in WordPress admin. See docs/QUICKSTART.md.')


if __name__ == '__main__':
    main()
