#!/usr/bin/env python3
"""Create/resume an isolated local TrekPress site; never target an existing website."""
import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import subprocess
import sys
import tempfile
from urllib.request import urlopen
import zipfile

ROOT = Path(__file__).resolve().parents[1]
LOCAL = ROOT / '.cache/local'
SITE = LOCAL / 'wordpress'
STATE = LOCAL / 'site.json'
WP_CLI_URL = 'https://raw.githubusercontent.com/wp-cli/builds/672245668a910934fede8276e53a45be43ffc99f/phar/wp-cli.phar'
WP_CLI_SHA512 = '1483f4d6e463633adf961044b8dee3d231e74a5b44351cc37705ae42d48314262bd8f026218347211fab8b515d270f678d9665b97359de90c050403c70b6b66d'
SQLITE_URL = 'https://downloads.wordpress.org/plugin/sqlite-database-integration.3.1.3.zip'
SQLITE_SHA256 = 'f6ce35e8419d0b9326221a907627d905e25c2a5ba2afc86492811f14c851efe0'
PACKAGES = ('plugins/trekking-platform-core', 'themes/trekking-platform-theme')


def project_paths(root, slug):
    if not re.fullmatch(r'[a-z0-9][a-z0-9-]{0,62}', slug):
        raise RuntimeError('Project slug must use lowercase letters, numbers and hyphens (1–63 characters).')
    site = root / 'projects' / slug
    local = root / '.cache/projects' / slug
    for path in (root / 'projects', site, root / '.cache', root / '.cache/projects', local):
        if path.is_symlink() or (path.exists() and not path.is_dir()):
            raise RuntimeError('Project paths must be real directories, not links or files.')
    return site, local, local / 'site.json'


def copy_package(source, destination):
    """Copy once; future edits belong to the project, not the starter."""
    if destination.is_symlink():
        raise RuntimeError('Project packages must be real files, not framework symlinks.')
    if destination.exists():
        if not destination.is_dir():
            raise RuntimeError('Package destination is not a directory.')
        return
    destination.parent.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(dir=destination.parent, prefix='.trekpress-copy-') as temporary:
        staged = Path(temporary) / 'package'
        shutil.copytree(source, staged)
        staged.rename(destination)


def download(url, target, digest, algorithm='sha256'):
    if target.exists() and hashlib.new(algorithm, target.read_bytes()).hexdigest() == digest:
        return
    target.parent.mkdir(parents=True, exist_ok=True)
    with tempfile.NamedTemporaryFile(dir=target.parent, delete=False) as output:
        temporary = Path(output.name)
        try:
            with urlopen(url, timeout=120) as response:
                shutil.copyfileobj(response, output)
            output.close()
            if hashlib.new(algorithm, temporary.read_bytes()).hexdigest() != digest:
                raise RuntimeError('Download checksum mismatch: ' + url)
            temporary.replace(target)
        finally:
            output.close()
            temporary.unlink(missing_ok=True)


def extract_plugin(archive, destination):
    with zipfile.ZipFile(archive) as bundle:
        for item in bundle.infolist():
            parts = Path(item.filename).parts
            if not parts or parts[0] != 'sqlite-database-integration' or '..' in parts or '\\' in item.filename:
                raise RuntimeError('Unexpected plugin archive path: ' + item.filename)
            if (item.external_attr >> 16) & 0o170000 == 0o120000:
                raise RuntimeError('Plugin archive must not contain symlinks.')
        bundle.extractall(destination)


def link_package(source, destination):
    if destination.is_symlink() and destination.resolve() == source.resolve():
        return
    if destination.exists() or destination.is_symlink():
        raise RuntimeError('Refusing to overwrite a different package: ' + str(destination))
    destination.parent.mkdir(parents=True, exist_ok=True)
    try:
        destination.symlink_to(source, target_is_directory=True)
    except OSError as error:
        raise RuntimeError('Local development needs directory symlinks. Enable symlink support (Windows: Developer Mode) and rerun setup.') from error


def require_tools(database='sqlite'):
    for tool in ('php', 'node', 'npm'):
        if not shutil.which(tool):
            raise RuntimeError(tool + ' is missing from PATH. Install PHP 8+, Node 20+ and npm first.')
    extensions = ['mbstring', 'openssl', 'Phar'] + (['mysqli'] if database == 'mysql' else ['pdo_sqlite', 'sqlite3'])
    expression = ' && '.join("extension_loaded('" + item + "')" for item in extensions)
    subprocess.run(['php', '-r', "$ok = PHP_VERSION_ID >= 80000 && " + expression + "; if (!$ok) { fwrite(STDERR, 'PHP 8+ with " + ', '.join(extensions) + " is required.' . PHP_EOL); exit(1); }"], check=True)
    subprocess.run(['node', '-e', "if (Number(process.versions.node.split('.')[0]) < 20) process.exit(1)"], check=True)


def load_state(port=None, name=None):
    if STATE.exists():
        state = json.loads(STATE.read_text())
        if state.get('managed_by') != 'trekpress-local-v1':
            raise RuntimeError('Unrecognized local site state; refusing to change it.')
    else:
        if SITE.exists() and any(SITE.iterdir()):
            raise RuntimeError('Local WordPress directory already has files but no TrekPress ownership record.')
        state = {'managed_by': 'trekpress-local-v1', 'port': 8090,
                 'name': 'TrekPress Local', 'admin_user': 'trekpress_admin',
                 'admin_password': secrets.token_urlsafe(24)}
    if port is not None:
        if not 1024 <= port <= 65535:
            raise RuntimeError('Choose a local port between 1024 and 65535.')
        state['port'] = port
    if name:
        state['name'] = name
    state['url'] = 'http://127.0.0.1:' + str(state['port'])
    return state


def save_state(state):
    LOCAL.mkdir(mode=0o700, parents=True, exist_ok=True)
    LOCAL.chmod(0o700)
    with tempfile.NamedTemporaryFile(mode='w', dir=LOCAL, delete=False) as output:
        temporary = Path(output.name)
        try:
            json.dump(state, output, indent=2)
            output.write('\n')
            output.close()
            temporary.chmod(0o600)
            temporary.replace(STATE)
        finally:
            output.close()
            temporary.unlink(missing_ok=True)


def php_string(value):
    return "'" + str(value).replace('\\', '\\\\').replace("'", "\\'") + "'"


def select_database(state, requested='auto'):
    """Use explicit project credentials, never guess credentials or switch a site."""
    keys = ('NAME', 'USER', 'PASSWORD', 'HOST')
    supplied = any('TREKPRESS_DB_' + key in os.environ for key in keys)
    previous = state.get('database')
    if previous is None and (SITE / 'wp-config.php').exists():
        previous = {'engine': 'sqlite'}  # Existing v1 bootstraps used SQLite only.
    if previous:
        if requested != 'auto' and requested != previous['engine']:
            raise RuntimeError('Database switching requires an explicit migration; existing local database retained.')
        if supplied:
            if previous['engine'] != 'mysql' or any(
                os.environ['TREKPRESS_DB_' + key] != previous[key.lower()]
                for key in ('NAME', 'HOST') if 'TREKPRESS_DB_' + key in os.environ
            ):
                raise RuntimeError('Database settings differ from the managed site; refusing to switch databases.')
            # Correct initial access failures before a config has been generated.
            for key in ('USER', 'PASSWORD'):
                if 'TREKPRESS_DB_' + key in os.environ:
                    if (SITE / 'wp-config.php').exists() and previous[key.lower()] != os.environ['TREKPRESS_DB_' + key]:
                        raise RuntimeError('Existing credentials changed; update managed config/state through an explicit credential rotation.')
                    previous[key.lower()] = os.environ['TREKPRESS_DB_' + key]
        state['database'] = previous
        return previous
    engine = ('mysql' if supplied else 'sqlite') if requested == 'auto' else requested
    if engine == 'sqlite':
        if supplied:
            raise RuntimeError('MySQL settings were supplied with SQLite selected; choose the intended database explicitly.')
        database = {'engine': 'sqlite'}
    else:
        if not all(os.environ.get('TREKPRESS_DB_' + key) for key in ('NAME', 'USER')) or 'TREKPRESS_DB_PASSWORD' not in os.environ:
            raise RuntimeError('MySQL needs TREKPRESS_DB_NAME, TREKPRESS_DB_USER and TREKPRESS_DB_PASSWORD (empty only if intentionally configured).')
        database = {'engine': 'mysql', 'name': os.environ['TREKPRESS_DB_NAME'],
                    'user': os.environ['TREKPRESS_DB_USER'], 'password': os.environ['TREKPRESS_DB_PASSWORD'],
                    'host': os.environ.get('TREKPRESS_DB_HOST', 'localhost'),
                    'owner': secrets.token_urlsafe(32)}
    state['database'] = database
    return database


def prepare_mysql(database, create=False):
    result = subprocess.run(['php', str(ROOT / 'scripts/setup-mysql.php')],
                            input=json.dumps(dict(database, create_database=create)), text=True, capture_output=True)
    if result.returncode:
        detail = result.stderr.strip() or 'MySQL preflight failed.'
        raise RuntimeError(
            f'{detail}\n'
            'Hint: Check TREKPRESS_DB_NAME / TREKPRESS_DB_USER / TREKPRESS_DB_PASSWORD / TREKPRESS_DB_HOST, '
            'pass --create-database if permitted, or rerun with --database sqlite for local SQLite.'
        )


def configure_wordpress(database=None):
    database = database or {'engine': 'sqlite'}
    config = SITE / 'wp-config.php'
    if config.exists():
        return
    constants = {'DB_NAME': 'trekpress_local', 'DB_USER': 'unused', 'DB_PASSWORD': 'unused',
                 'DB_HOST': 'localhost', 'DB_CHARSET': 'utf8', 'DB_COLLATE': '',
                 'WP_ENVIRONMENT_TYPE': 'local', 'DB_PATH': str(LOCAL / 'database/site.sqlite')}
    if database['engine'] == 'mysql':
        constants.update({key: database[name] for key, name in
                          (('DB_NAME', 'name'), ('DB_USER', 'user'), ('DB_PASSWORD', 'password'), ('DB_HOST', 'host'))})
        constants['DB_CHARSET'] = 'utf8mb4'
        del constants['DB_PATH']
    else:
        (LOCAL / 'database').mkdir(exist_ok=True)
    text = '<?php\n// Generated only for this ignored local preview.\n'
    for key, value in constants.items():
        text += 'define(' + php_string(key) + ', ' + php_string(value) + ');\n'
    for key in ('AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT'):
        text += 'define(' + php_string(key) + ', ' + php_string(secrets.token_hex(32)) + ');\n'
    text += "define('WP_DEBUG', true);\ndefine('WP_DEBUG_LOG', true);\ndefine('WP_DEBUG_DISPLAY', false);\n"
    text += "$table_prefix = 'tp_';\nif (!defined('ABSPATH')) { define('ABSPATH', __DIR__ . '/'); }\nrequire_once ABSPATH . 'wp-settings.php';\n"
    config.write_text(text)
    config.chmod(0o600)


def existing_projects(root):
    projects_dir = root / 'projects'
    if not projects_dir.is_dir():
        return []
    return sorted(
        entry.name for entry in projects_dir.iterdir()
        if entry.is_dir() and not entry.is_symlink() and any(entry.iterdir())
    )


def init_project_docs(root, local):
    """Initialize per-project doc copies in .cache/projects/<slug>/docs/ without dirtying the framework repo."""
    docs_dir = local / 'docs'
    docs_dir.mkdir(mode=0o700, parents=True, exist_ok=True)
    for name in ('PROJECT-BRIEF.md', 'PROJECT-PROGRESS.md', 'SESSION-HANDOFF.md', 'ADMIN-GUIDE.md'):
        src = root / name
        dst = docs_dir / name
        if src.is_file() and not dst.exists():
            dst.write_text(src.read_text())
    return docs_dir


def resolve_project_target(root, requested_project, purpose=None):
    from manifest import load_manifest
    manifest = load_manifest(root)
    canonical = manifest.get('project') if manifest else None
    found = existing_projects(root)

    if not requested_project:
        if canonical:
            return canonical, False, manifest
        if len(found) == 1:
            return found[0], False, manifest
        if len(found) > 1:
            raise RuntimeError(
                'Multiple project directories exist (' + ', '.join(found) + ') without trekpress-project.json. '
                'Pass --project <slug> to resume the intended project.'
            )
        return None, False, manifest

    if canonical and requested_project != canonical:
        is_known_runtime = manifest and requested_project in (manifest.get('runtimes') or {})
        if not purpose and not is_known_runtime:
            raise RuntimeError(
                f'Existing project "{canonical}" detected at projects/{canonical}. '
                'Run setup without --project (or with --project ' + canonical + ') to resume it. '
                'Creating another runtime requires --purpose "<reason>" (for example, --purpose "isolated testing").'
            )
        return requested_project, True, manifest

    if not canonical and found and requested_project not in found and not purpose:
        raise RuntimeError(
            f'Existing project directory detected ({", ".join(found)}). '
            'Resume the existing project or pass --purpose "<reason>" to create an isolated runtime.'
        )
    return requested_project, False, manifest


def main(argv=None):
    global SITE, LOCAL, STATE
    from manifest import DELIVERY_FORMATS, REVIEW_MODES, build_manifest, save_manifest

    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--name', help='Local site name; retained on later runs')
    parser.add_argument('--port', type=int, help='Local preview port (default 8090)')
    parser.add_argument('--demo', action='store_true', help='Add one clearly labeled synthetic trek')
    parser.add_argument('--skip-build', action='store_true', help='Use existing compiled CSS instead of npm ci/build')
    parser.add_argument('--database', choices=('auto', 'mysql', 'sqlite'), default='auto',
                        help='Preserve existing choice; new project auto requires MySQL settings, or explicitly select sqlite. Legacy mode may default to SQLite.')
    parser.add_argument('--project', help='Create/resume an independent WordPress project in projects/<slug>')
    parser.add_argument('--repo', help='Client destination URL for the independent project Git repository')
    parser.add_argument('--branch', default=None, choices=('main',), help='Client delivery branch: main')
    parser.add_argument('--delivery-format', choices=DELIVERY_FORMATS, default=None,
                        help='Delivery format: wordpress-cpanel (WordPress files for cPanel on main) or source-packages (theme/plugin source packages)')
    parser.add_argument('--review-mode', choices=REVIEW_MODES, default=None,
                        help='Client review preference: section-by-section or uninterrupted')
    parser.add_argument('--purpose', help='Explicit purpose required when creating a secondary isolated runtime alongside an existing project')
    parser.add_argument('--create-database', action='store_true', help='Create the named missing MySQL database if this account is permitted')
    args = parser.parse_args(argv)
    try:
        resolved_project, is_secondary_runtime, existing_manifest = resolve_project_target(ROOT, args.project, args.purpose)
        args.project = resolved_project
        if args.project:
            SITE, LOCAL, STATE = project_paths(ROOT, args.project)
            if not shutil.which('git'):
                raise RuntimeError('Git is required for the independent client repository.')
        elif args.repo or args.branch or args.delivery_format or args.review_mode or args.purpose:
            raise RuntimeError('--repo/--branch/--delivery-format/--review-mode/--purpose require --project; never reconfigure the framework remote.')
        state = load_state(args.port, args.name)
        if args.project:
            if state.get('project') not in (None, args.project):
                raise RuntimeError('Project state belongs to another project.')
            state['project'] = args.project
            delivery_format = args.delivery_format or state.get('delivery_format') or (existing_manifest or {}).get('delivery_format') or 'wordpress-cpanel'
            review_mode = args.review_mode or state.get('review_mode') or (existing_manifest or {}).get('review_mode') or 'section-by-section'
            state['delivery_format'] = delivery_format
            state['review_mode'] = review_mode
            if args.database == 'auto' and 'database' not in state and not (SITE / 'wp-config.php').exists() and not any(key.startswith('TREKPRESS_DB_') for key in os.environ):
                raise RuntimeError(
                    'Database settings required for new project:\n'
                    '  - For MySQL/MariaDB: export TREKPRESS_DB_NAME, TREKPRESS_DB_USER, TREKPRESS_DB_PASSWORD (and optional TREKPRESS_DB_HOST)\n'
                    '  - For local SQLite: pass --database sqlite explicitly (e.g. npm run setup -- --project ' + args.project + ' --database sqlite)'
                )
        else:
            delivery_format = None
            review_mode = None
        database = select_database(state, args.database)
        if args.create_database and database['engine'] != 'mysql':
            raise RuntimeError('--create-database is only for MySQL/MariaDB.')
        require_tools(database['engine'])
        save_state(state)
        if database['engine'] == 'mysql':
            prepare_mysql(database, args.create_database)
        print('Local database: ' + database['engine'], flush=True)
        tools = LOCAL / 'tools'
        tools.mkdir(exist_ok=True)
        cli = tools / 'wp-cli.phar'
        print('Preparing local WordPress tools...', flush=True)
        download(WP_CLI_URL, cli, WP_CLI_SHA512, 'sha512')
        env = os.environ.copy()
        env['WP_CLI_CACHE_DIR'] = str(tools / 'cache')
        env['TREKPRESS_SETUP_LOCAL'] = '1'
        env['TREKPRESS_DEMO'] = '1' if args.demo else '0'

        def wp(*arguments, input_text=None, check=True):
            result = subprocess.run(['php', '-d', 'error_reporting=8191', str(cli),
                                     '--path=' + str(SITE), *arguments], cwd=ROOT, env=env,
                                    input=input_text, text=True, capture_output=True)
            # WP-CLI can echo resolved prompt arguments, including the password.
            for output, stream in ((result.stdout, sys.stdout), (result.stderr, sys.stderr)):
                if output:
                    output = output.replace(state['admin_password'], '[local password hidden]')
                    if database.get('password'):
                        output = output.replace(database['password'], '[database password hidden]')
                    print(output, end='', file=stream)
            if check and result.returncode:
                raise RuntimeError('WordPress command failed: ' + ' '.join(arguments[:2]))
            return result

        SITE.mkdir(parents=True, exist_ok=True)
        if not (SITE / 'wp-load.php').exists():
            wp('core', 'download', *(['--skip-content'] if args.project else []))
        plugin_dir = SITE / 'wp-content/plugins'
        plugin_dir.mkdir(parents=True, exist_ok=True)
        integration = plugin_dir / 'sqlite-database-integration'
        if database['engine'] == 'sqlite' and not (integration / 'load.php').exists():
            archive = tools / 'sqlite-3.1.3.zip'
            download(SQLITE_URL, archive, SQLITE_SHA256)
            extract_plugin(archive, plugin_dir)
        dropin = SITE / 'wp-content/db.php'
        if database['engine'] == 'mysql' and dropin.exists():
            raise RuntimeError('MySQL setup found a database drop-in; refusing to overwrite it or switch engines.')
        if database['engine'] == 'sqlite' and not dropin.exists():
            dropin.write_text((integration / 'db.copy').read_text()
                             .replace('{SQLITE_PLUGIN}', 'sqlite-database-integration/load.php'))
        mu = SITE / 'wp-content/mu-plugins'
        mu.mkdir(exist_ok=True)
        (mu / 'trekpress-local-mail.php').write_text("<?php\n// Local preview only: never deliver real booking emails.\nadd_filter('pre_wp_mail', '__return_true');\n")
        configure_wordpress(database)
        if wp('core', 'is-installed', check=False).returncode:
            wp('core', 'install', '--url=' + state['url'], '--title=' + state['name'],
               '--admin_user=' + state['admin_user'], '--admin_email=admin@example.test',
               '--skip-email', '--prompt=admin_password', input_text=state['admin_password'] + '\n')
        for package in PACKAGES:
            installer = copy_package if args.project else link_package
            installer(ROOT / 'wp-content' / package, SITE / 'wp-content' / package)
        wp('plugin', 'activate', 'trekking-platform-core')
        if not state.get('configured'):
            wp('theme', 'activate', 'trekking-platform-theme')
        wp('option', 'update', 'home', state['url'])
        wp('option', 'update', 'siteurl', state['url'])
        if args.name:
            wp('option', 'update', 'blogname', state['name'])
        wp('eval-file', str(ROOT / 'scripts/setup-local.php'))
        if args.project:
            # Kept outside the site Git history: only runtime files are delivered.
            from project import ensure_initial_main_commit, initialize
            initialize(ROOT, args.project, state, args.repo, args.branch, delivery_format=delivery_format)
            save_state(state)
        if not args.skip_build:
            subprocess.run(['npm', 'ci'], cwd=ROOT, check=True)
            build = ['python3', str(ROOT / 'scripts/project.py'), 'build', '--project', args.project] if args.project else ['npm', 'run', 'build']
            subprocess.run(build, cwd=ROOT, check=True)
        if args.project:
            init_project_docs(ROOT, LOCAL)
            if delivery_format == 'wordpress-cpanel':
                ensure_initial_main_commit(SITE, state)
            stylesheet_res = wp('option', 'get', 'stylesheet', check=False)
            active_theme = (
                f'projects/{args.project}/wp-content/themes/' + stylesheet_res.stdout.strip()
                if stylesheet_res.returncode == 0 and stylesheet_res.stdout.strip()
                else f'projects/{args.project}/wp-content/themes/trekking-platform-theme'
            )
            plugins_res = wp('plugin', 'list', '--status=active', '--field=name', check=False)
            active_plugins = [
                f'projects/{args.project}/wp-content/plugins/' + item.strip()
                for item in plugins_res.stdout.splitlines() if item.strip()
            ] if plugins_res.returncode == 0 else [f'projects/{args.project}/wp-content/plugins/trekking-platform-core']
            if is_secondary_runtime and existing_manifest:
                runtimes = dict(existing_manifest.get('runtimes') or {})
                runtimes[args.project] = {
                    'purpose': args.purpose or runtimes.get(args.project, {}).get('purpose', 'isolated runtime'),
                    'folder': f'projects/{args.project}',
                    'preview_url': state['url'],
                    'database': {
                        'engine': database['engine'],
                        'location': (f'mysql://{database.get("host", "localhost")}/{database.get("name", "")}'
                                     if database['engine'] == 'mysql'
                                     else f'.cache/projects/{args.project}/database/site.sqlite'),
                    },
                    'delivery_format': delivery_format,
                }
                existing_manifest['runtimes'] = runtimes
                save_manifest(ROOT, existing_manifest)
            else:
                manifest_data = build_manifest(
                    ROOT, args.project, state,
                    delivery_format=delivery_format,
                    review_mode=review_mode,
                    active_theme=active_theme,
                    active_plugins=active_plugins,
                    existing=existing_manifest,
                )
                save_manifest(ROOT, manifest_data)
        state['configured'] = True
        save_state(state)
        print('\nLocal setup complete: ' + state['url'])
        print('Start the preview: npm run start' + (' -- --project ' + args.project if args.project else ''))
        print('Admin login details: ' + str(STATE.relative_to(ROOT)) + ' (private; excluded from Git)')
        if args.project:
            print('Project manifest: trekpress-project.json')
            print('Delivery format: ' + delivery_format + ' | Review mode: ' + review_mode)
            print('Edit and publish only this WordPress project: ' + str(SITE.relative_to(ROOT)))
        return 0
    except (RuntimeError, OSError, ValueError, subprocess.CalledProcessError) as error:
        print('Setup stopped: ' + str(error), file=sys.stderr)
        print('Fix the reported prerequisite/network issue and rerun the same command; existing local content is retained.', file=sys.stderr)
        return 1


if __name__ == '__main__':
    sys.exit(main())
