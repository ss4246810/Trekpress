#!/usr/bin/env python3
"""Build WordPress-uploadable archives from explicit source directories only."""
from pathlib import Path
import hashlib
import json
import subprocess
import sys
import zipfile

ROOT = Path(__file__).resolve().parents[1]


def main():
    subprocess.run([sys.executable, str(ROOT / 'scripts/check.py')], check=True)
    out = ROOT / 'dist'
    out.mkdir(exist_ok=True)
    artifacts = {}
    for kind, slug in (('plugins', 'trekking-platform-core'), ('themes', 'trekking-platform-theme')):
        source = ROOT / 'wp-content' / kind / slug
        archive = out / (slug + '.zip')
        with zipfile.ZipFile(archive, 'w', zipfile.ZIP_DEFLATED) as bundle:
            for path in sorted(source.rglob('*')):
                if path.is_file() and path.name != '.DS_Store' and not path.is_symlink():
                    bundle.write(path, path.relative_to(source.parent))
        artifacts[archive.name] = hashlib.sha256(archive.read_bytes()).hexdigest()
        print(archive.relative_to(ROOT))
    (out / 'checksums.json').write_text(json.dumps(artifacts, indent=2) + '\n')


if __name__ == '__main__':
    main()
