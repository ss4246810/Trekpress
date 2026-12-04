"""Verify a disposable managed SQLite starter through MySQL and real WordPress APIs.

Requires an EMPTY dedicated *_migration_test target and TREKPRESS_MIGRATION_TESTS=1.
Never modifies the source database, uploads or config. Target is disposable only.
"""
import argparse
import importlib.util
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import sys
import tempfile

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / 'scripts'))
import migrate_sqlite as migration
from project import load_project
import setup
sys.path.pop(0)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--project', required=True, help='Disposable starter-theme SQLite project, not an in-progress client site')
    args = parser.parse_args()
    if os.environ.get('TREKPRESS_MIGRATION_TESTS') != '1':
        raise RuntimeError('Enable isolated migration tests explicitly.')
    name = os.environ['TREKPRESS_MIGRATION_DB_NAME']
    if not re.fullmatch(r'[a-z0-9_]+_migration_test', name):
        raise RuntimeError('A dedicated *_migration_test database is required.')
    source, local, state = load_project(ROOT, args.project)
    if state['database']['engine'] != 'sqlite':
        raise RuntimeError('Source must be the disposable SQLite fixture.')
    config = (source / 'wp-config.php').read_text()
    database = Path(re.search(r"define\('DB_PATH', '([^']+)'\)", config)[1])
    parent = ROOT / '.cache/migrations'
    parent.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(dir=parent, prefix='runtime-test-') as temporary:
        base = Path(temporary)
        bundle = base / 'bundle'
        migration.export(database, source / 'wp-content/plugins/sqlite-database-integration', bundle, 'tp_')
        result = subprocess.run(['php', str(ROOT / 'tests/migration-import-test.php')],
            input=json.dumps({'action': 'import', 'sql': str(bundle / 'site.mysql.sql')}), capture_output=True, text=True)
        if result.returncode:
            raise RuntimeError('Disposable MySQL import failed (or target is not empty).')
        migration.verify(bundle)
        site = base / 'workspace/.cache/local/wordpress'
        shutil.copytree(source, site, ignore=shutil.ignore_patterns('.git', 'wp-config.php', 'db.php', 'sqlite-database-integration', 'node_modules'))
        setup.SITE = site
        setup.LOCAL = site.parents[0]
        setup.configure_wordpress({'engine': 'mysql', 'name': name,
            'host': os.environ.get('TREKPRESS_MIGRATION_DB_HOST', 'localhost'),
            'user': os.environ['TREKPRESS_MIGRATION_DB_USER'], 'password': os.environ['TREKPRESS_MIGRATION_DB_PASSWORD']})
        env = dict(os.environ, TREKPRESS_TESTS='1')
        cli = ['php', str(local / 'tools/wp-cli.phar'), '--path=' + str(site)]
        def wp(*arguments):
            result = subprocess.run(cli + list(arguments), env=env, capture_output=True, text=True)
            if result.returncode:
                raise RuntimeError('WordPress runtime check failed: ' + ' '.join(arguments[:2]))
        wp('core', 'is-installed')
        wp('eval-file', str(ROOT / 'tests/wordpress.php'))
        wp('eval-file', str(ROOT / 'tests/admin-editing.php'))
        workspace = base / 'workspace'
        (workspace / 'scripts').mkdir()
        shutil.copy2(ROOT / 'scripts/router.php', workspace / 'scripts/router.php')
        checkpoint = workspace / '.cache/local/site.json'
        checkpoint.write_text(json.dumps(state))
        checkpoint.chmod(0o600)
        spec = importlib.util.spec_from_file_location('migration_preview', ROOT / 'tests/local_preview.py')
        preview = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(preview)
        preview.ROOT = workspace
        old_arguments = sys.argv
        try:
            sys.argv = ['local_preview.py', '--editing']
            if preview.main() != 0:
                raise RuntimeError('Migrated HTTP/admin preview failed.')
        finally:
            sys.argv = old_arguments
        # The private target has been edited by tests, so snapshot equality is no
        # longer claimed. Initial comparison evidence applies before runtime tests.
        print('PASS: full SQLite export/import comparison, MySQL WordPress content/booking/template checks and real HTTP/admin login/editing regressions.')
    return 0


if __name__ == '__main__':
    sys.exit(main())
