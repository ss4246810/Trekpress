#!/usr/bin/env python3
"""Build, validate and publish only an independent projects/<slug> WordPress site."""
import argparse
import json
from pathlib import Path
import re
import shutil
import subprocess
import sys
from urllib.parse import urlsplit
from setup import project_paths

ROOT = Path(__file__).resolve().parents[1]
IGNORES = '''# Private/local state never belongs in the client source repository.
/wp-config.php
/wp-config-local.php
/.maintenance
/wp-content/uploads/
/wp-content/cache/
/wp-content/upgrade/
/wp-content/upgrade-temp-backup/
/wp-content/debug.log
/wp-content/db.php
/wp-content/database/
/wp-content/plugins/sqlite-database-integration/
/wp-content/mu-plugins/trekpress-local-mail.php
node_modules/
.cache/
.env
.env.*
*.log
.DS_Store
'''
SOURCE_PACKAGE_IGNORES = '''# Source-packages delivery tracks only custom theme/plugin source, not WordPress core.
/wp-admin/
/wp-includes/
/index.php
/license.txt
/readme.html
/wp-activate.php
/wp-blog-header.php
/wp-comments-post.php
/wp-config-sample.php
/wp-cron.php
/wp-links-opml.php
/wp-load.php
/wp-login.php
/wp-mail.php
/wp-settings.php
/wp-signup.php
/wp-trackback.php
/xmlrpc.php
'''
ROOT_FILES = {
    '.gitignore', '.gitattributes', '.htaccess', '.cpanel.yml', 'README.md', 'license.txt', 'readme.html',
    'index.php', 'wp-activate.php', 'wp-blog-header.php', 'wp-comments-post.php', 'wp-config-sample.php',
    'wp-cron.php', 'wp-links-opml.php', 'wp-load.php', 'wp-login.php', 'wp-mail.php', 'wp-settings.php',
    'wp-signup.php', 'wp-trackback.php', 'xmlrpc.php',
}
CONTENT_DIRS = {'themes', 'plugins', 'mu-plugins', 'languages'}
PRIVATE_NAMES = {'wp-config.php', 'wp-config-local.php', 'site.json', 'debug.log', 'trekpress-local-mail.php'}
DEV_NAMES = {'.agents', '.agent', '.github', '.cursor', '.windsurf', 'dev-references', 'design-reference',
             'AGENTS.md', 'CLAUDE.md', 'GEMINI.md', 'PROJECT-BRIEF.md', 'PROJECT-PROGRESS.md', 'SESSION-HANDOFF.md'}


def git(site, *arguments, check=True):
    result = subprocess.run(['git', '-C', str(site), *arguments], capture_output=True, text=True)
    if check and result.returncode:
        # Remote URLs are validated without embedded credentials. Do not print file contents.
        raise RuntimeError('Git operation failed: ' + ' '.join(arguments[:2]) + '\n' + result.stderr.strip())
    return result


def validate_remote(remote):
    if re.fullmatch(r'git@[A-Za-z0-9.-]+:[A-Za-z0-9_./-]+', remote):
        return remote
    parsed = urlsplit(remote)
    if parsed.scheme not in ('https', 'ssh', 'file') or parsed.query or parsed.fragment or parsed.password:
        raise RuntimeError('Use a Git URL without embedded tokens/passwords or query parameters.')
    if parsed.scheme == 'https' and (parsed.username or not parsed.hostname):
        raise RuntimeError('Use an HTTPS URL without credentials; authenticate through your Git client.')
    if parsed.scheme == 'ssh' and not parsed.hostname:
        raise RuntimeError('SSH remote needs a hostname.')
    if not parsed.path or remote.startswith('-') or '\n' in remote:
        raise RuntimeError('Invalid repository URL.')
    return remote


def require_repository(site):
    if not (site / '.git').is_dir() or (site / '.git').is_symlink():
        raise RuntimeError('An independent project .git directory is required; refusing the parent framework repository.')
    top = Path(git(site, 'rev-parse', '--show-toplevel').stdout.strip()).resolve()
    if top != site.resolve():
        raise RuntimeError('Refusing to use the parent framework Git repository.')


def initialize(root, slug, state, remote=None, branch=None, delivery_format=None):
    site, _, _ = project_paths(root, slug)
    delivery_format = delivery_format or state.get('delivery_format') or 'wordpress-cpanel'
    if state.get('repository') and remote and remote != state['repository']:
        raise RuntimeError('Project destination differs from its saved repository; reconcile it explicitly.')
    if state.get('branch') and branch and branch != state['branch']:
        raise RuntimeError('Project branch differs from its saved branch; reconcile it explicitly.')
    remote = validate_remote(remote or state['repository']) if remote or state.get('repository') else None
    branch = branch or state.get('branch') or 'main'
    if branch != 'main':
        raise RuntimeError('Client delivery must use main. Preserve existing work and reconcile the repository and saved branch before continuing; never force-push.')
    if git(site, 'check-ref-format', '--branch', branch, check=False).returncode:
        raise RuntimeError('Invalid delivery branch.')
    if not (site / '.git').exists():
        git(site, 'init', '--initial-branch=' + branch)
    require_repository(site)
    if git(site, 'symbolic-ref', '--short', 'HEAD').stdout.strip() != branch:
        raise RuntimeError('Current project branch differs from the recorded delivery branch.')
    current = git(site, 'remote', 'get-url', 'origin', check=False)
    if current.returncode == 0:
        if not remote or git(site, 'remote', 'get-url', '--all', 'origin').stdout.splitlines() != [remote]:
            raise RuntimeError('Existing project origin differs from the recorded destination.')
        push_urls = git(site, 'remote', 'get-url', '--push', '--all', 'origin').stdout.splitlines()
        if push_urls != [remote]:
            raise RuntimeError('Project push URL differs from the recorded destination.')
    elif remote:
        git(site, 'remote', 'add', 'origin', remote)
    state['repository'] = remote
    state['branch'] = branch
    state['delivery_format'] = delivery_format
    if not (site / '.gitignore').exists():
        ignores = IGNORES + (SOURCE_PACKAGE_IGNORES if delivery_format == 'source-packages' else '')
        (site / '.gitignore').write_text(ignores)
    if not (site / 'README.md').exists():
        format_note = (
            'This repository contains theme and plugin source packages only (`source-packages` delivery format).\n'
            if delivery_format == 'source-packages'
            else 'This repository contains the WordPress website runtime: core, theme and required plugins.\n'
        )
        (site / 'README.md').write_text(
            '# ' + state['name'] + '\n\n'
            + format_note +
            'Framework AI instructions and development tooling remain in the outer TrekPress workspace.\n\n'
            '## Manual hosting\n\n'
            'Select the delivered release and connect this repository through cPanel/Plesk or your host.\n'
            'Clone privately; deploy the WordPress runtime files into the intended site root, excluding .git.\n'
            'Keep the host config, live database and uploaded media persistent during code updates.\n'
            'Create wp-config.php privately using wp-config-sample.php and your host database details.\n'
            'For the initial managed site, preserve the table prefix tp_ when importing its database.\n'
            'Initial site content requires a separate private database/media migration.\n'
            'Do not copy local SQLite integration or the local mail interceptor to a MySQL host.\n'
            'Verify HTTPS, pages, admin edits, forms and real mail delivery before declaring the site live.\n\n'
            'The agent must complete project-specific installation, migration, active theme/plugin and\n'
            'release/test details here before final delivery. A source checkpoint is not a verified launch.\n')


def ensure_initial_main_commit(site, state):
    """Commit initial WordPress runtime on main immediately when wordpress-cpanel is selected."""
    require_repository(site)
    if git(site, 'rev-parse', '--verify', 'HEAD', check=False).returncode == 0:
        return None
    validate(site, lint=False, delivery_format=state.get('delivery_format', 'wordpress-cpanel'))
    git(site, 'add', '--all')
    has_name = git(site, 'config', 'user.name', check=False).returncode == 0
    has_email = git(site, 'config', 'user.email', check=False).returncode == 0
    if has_name and has_email:
        git(site, 'commit', '-m', 'Initial WordPress runtime setup on main')
    else:
        git(site, '-c', 'user.name=TrekPress Setup', '-c', 'user.email=setup@trekpress.local',
            'commit', '-m', 'Initial WordPress runtime setup on main')
    return git(site, 'rev-parse', 'HEAD').stdout.strip()


def load_project(root, slug=None):
    from manifest import resolve_project_slug
    slug = resolve_project_slug(root, slug)
    site, local, path = project_paths(root, slug)
    if not path.is_file():
        raise RuntimeError('Run npm run setup -- --project ' + slug + ' first.')
    state = json.loads(path.read_text())
    if state.get('managed_by') != 'trekpress-local-v1' or state.get('project') != slug:
        raise RuntimeError('Project ownership record does not match.')
    return site, local, state


def candidate_files(site):
    require_repository(site)
    result = git(site, 'ls-files', '--cached', '--others', '--exclude-standard', '-z')
    return sorted(set(item for item in result.stdout.split('\0') if item))


def validate(site, lint=False, delivery_format='wordpress-cpanel'):
    if delivery_format == 'source-packages':
        required = ('.gitignore', 'wp-content/plugins/trekking-platform-core/trekking-platform-core.php')
    else:
        required = ('index.php', 'wp-load.php', 'wp-settings.php', 'wp-admin/index.php',
                    'wp-includes/version.php', '.gitignore', 'wp-content/plugins/trekking-platform-core/trekking-platform-core.php')
    for name in required:
        if not (site / name).is_file():
            raise RuntimeError('Missing WordPress runtime file: ' + name)
    files = candidate_files(site)
    for name in required:
        if name not in files:
            raise RuntimeError('Required runtime file is excluded from Git delivery: ' + name)
    for name in files:
        relative = Path(name)
        parts = relative.parts
        if relative.is_absolute() or '..' in parts:
            raise RuntimeError('Invalid project file path.')
        if any(part in PRIVATE_NAMES or part in DEV_NAMES or part.startswith('.env') or part in ('node_modules', '.cache', '.git', 'sqlite-database-integration') for part in parts):
            raise RuntimeError('Private/development file must not be published: ' + name)
        if delivery_format == 'source-packages':
            allowed = (len(parts) == 1 and name in ('.gitignore', '.gitattributes', 'README.md')) or (
                parts[0] == 'wp-content' and len(parts) > 2 and parts[1] in CONTENT_DIRS
            )
        else:
            allowed = (len(parts) == 1 and name in ROOT_FILES) or parts[0] in ('wp-admin', 'wp-includes')
            if parts[0] == 'wp-content':
                allowed = name == 'wp-content/index.php' or (len(parts) > 2 and parts[1] in CONTENT_DIRS)
        if not allowed:
            raise RuntimeError('File is outside the WordPress runtime delivery scope: ' + name)
        path = site
        for part in parts:
            path = path / part
            if path.is_symlink():
                raise RuntimeError('Runtime source must be real project files, not symlinks: ' + name)
        if lint and path.is_file() and path.suffix == '.php' and parts[:2] in (('wp-content', 'themes'), ('wp-content', 'plugins'), ('wp-content', 'mu-plugins')):
            result = subprocess.run(['php', '-l', str(path)], capture_output=True, text=True)
            if result.returncode:
                raise RuntimeError('PHP syntax failed: ' + name)
    return files


def build(root, site, watch=False):
    cli = root / 'node_modules/@tailwindcss/cli/dist/index.mjs'
    if not cli.is_file():
        raise RuntimeError('Run npm ci in the outer TrekPress workspace first.')
    sources = sorted((site / 'wp-content/themes').glob('*/assets/src/app.css'))
    if not sources:
        raise RuntimeError('No Tailwind theme source found. Inspect and run the active theme build explicitly.')
    if watch and len(sources) != 1:
        raise RuntimeError('Watch requires one Tailwind theme; use the actual theme build command for multiple themes.')
    for source in sources:
        output = source.parents[1] / 'css/app.css'
        output.parent.mkdir(parents=True, exist_ok=True)
        command = ['node', str(cli), '-i', str(source), '-o', str(output), '--minify']
        if watch:
            command.append('--watch')
        subprocess.run(command, cwd=site, check=True)


def format_delivery_status(manifest):
    status = (manifest or {}).get('delivery_status') or {}
    code = status.get('code_pushed') or {}
    db = status.get('database_backed_up') or {}
    media = status.get('media_backed_up') or {}
    preview = status.get('preview_verified') or {}
    migration = status.get('hosting_migration') or {}
    lines = [
        'Delivery status (code and content are separate):',
        f"  - Code pushed: {code.get('status', 'no')}" + (f" ({code.get('commit')} on {code.get('branch')})" if code.get('commit') else ''),
        f"  - Database backed up: {db.get('status', 'no')}" + (f" ({db.get('path')})" if db.get('path') else ''),
        f"  - Media backed up: {media.get('status', 'no')}" + (f" ({media.get('path')}, {media.get('file_count', 0)} files)" if media.get('path') else ''),
        f"  - Preview verified: {preview.get('status', 'no')}" + (f" ({preview.get('url')})" if preview.get('url') else ''),
        f"  - Hosting migration: {migration.get('status', 'pending')}",
        '  Note: A Git push delivers code only; database and media require separate migration.',
    ]
    return '\n'.join(lines)


def backup_project(root, site, local, state):
    """Create consistent private backups of the project database and uploaded media."""
    from datetime import datetime, timezone
    import sqlite3
    import tarfile
    from manifest import update_delivery_status

    backups_dir = local / 'backups'
    backups_dir.mkdir(mode=0o700, parents=True, exist_ok=True)
    backups_dir.chmod(0o700)
    stamp = datetime.now(timezone.utc).strftime('%Y%m%d-%H%M%S')
    db = state.get('database') or {'engine': 'sqlite'}
    engine = db.get('engine', 'sqlite')

    if engine == 'sqlite':
        source_db = local / 'database/site.sqlite'
        if not source_db.is_file():
            raise RuntimeError(f'SQLite database not found at {source_db}.')
        from contextlib import closing
        dest_db = backups_dir / f'site-{stamp}.sqlite'
        with closing(sqlite3.connect(str(source_db))) as src, closing(sqlite3.connect(str(dest_db))) as dst:
            src.backup(dst)
        dest_db.chmod(0o600)
        with closing(sqlite3.connect(str(dest_db))) as check_conn:
            row = check_conn.execute('PRAGMA integrity_check;').fetchone()
            if not row or row[0].lower() != 'ok':
                raise RuntimeError('SQLite backup integrity check failed.')
        db_rel = str(dest_db.relative_to(root)) if dest_db.is_relative_to(root) else str(dest_db)
        update_delivery_status(root, 'database_backed_up', {
            'status': 'yes', 'path': db_rel, 'engine': 'sqlite', 'verified': True,
        })
    else:
        cli = local / 'tools/wp-cli.phar'
        dest_sql = backups_dir / f'db-{stamp}.sql'
        if cli.is_file():
            result = subprocess.run(
                ['php', '-d', 'error_reporting=8191', str(cli), '--path=' + str(site), 'db', 'export', str(dest_sql)],
                cwd=root, capture_output=True, text=True,
            )
            if result.returncode != 0 or not dest_sql.is_file():
                raise RuntimeError('MySQL backup via WP-CLI failed: ' + (result.stderr.strip() or result.stdout.strip()))
        else:
            raise RuntimeError('MySQL backup requires wp-cli.phar in ' + str(local / 'tools'))
        dest_sql.chmod(0o600)
        db_rel = str(dest_sql.relative_to(root)) if dest_sql.is_relative_to(root) else str(dest_sql)
        update_delivery_status(root, 'database_backed_up', {
            'status': 'yes', 'path': db_rel, 'engine': 'mysql', 'verified': dest_sql.stat().st_size > 0,
        })

    uploads_dir = site / 'wp-content/uploads'
    media_archive = backups_dir / f'uploads-{stamp}.tar.gz'
    file_count = 0
    if uploads_dir.is_dir():
        files = [p for p in uploads_dir.rglob('*') if p.is_file()]
        file_count = len(files)
        with tarfile.open(media_archive, 'w:gz') as tar:
            tar.add(uploads_dir, arcname='uploads')
    else:
        with tarfile.open(media_archive, 'w:gz') as tar:
            pass
    media_archive.chmod(0o600)
    media_rel = str(media_archive.relative_to(root)) if media_archive.is_relative_to(root) else str(media_archive)
    manifest = update_delivery_status(root, 'media_backed_up', {
        'status': 'yes', 'path': media_rel, 'file_count': file_count,
    })
    print(f'Database backup: {db_rel} (verified)')
    print(f'Media backup: {media_rel} ({file_count} files)')
    if manifest:
        print(format_delivery_status(manifest))


def publish(site, state, message, root=ROOT):
    from manifest import load_manifest, update_delivery_status
    if state.get('branch') != 'main':
        raise RuntimeError('Client delivery must use main. Migrate the existing checkpoint to main and update its saved branch first; never force-push.')
    if not state.get('repository'):
        raise RuntimeError('No client destination recorded. Ask for its URL or retain explicit local-only work.')
    remote = validate_remote(state['repository'])
    require_repository(site)
    if git(site, 'remote', 'get-url', '--push', '--all', 'origin').stdout.splitlines() != [remote] or git(site, 'remote', 'get-url', '--all', 'origin').stdout.splitlines() != [remote]:
        raise RuntimeError('Project remote no longer matches the recorded client destination.')
    branch = git(site, 'symbolic-ref', '--short', 'HEAD').stdout.strip()
    if branch != state['branch']:
        raise RuntimeError('Project branch no longer matches the recorded delivery branch.')
    manifest = load_manifest(root)
    delivery_format = state.get('delivery_format') or (manifest or {}).get('delivery_format') or 'wordpress-cpanel'
    files = validate(site, lint=True, delivery_format=delivery_format)
    # The agent reviews this scope/diff first. Structural validation is not a secret/content audit.
    git(site, 'add', '--all')
    changed = git(site, 'diff', '--cached', '--quiet', check=False)
    if changed.returncode == 1:
        git(site, 'commit', '-m', message)
    elif changed.returncode != 0:
        raise RuntimeError('Could not inspect staged changes.')
    commit = git(site, 'rev-parse', 'HEAD').stdout.strip()
    result = git(site, 'push', 'origin', 'HEAD:refs/heads/' + branch, check=False)
    if result.returncode:
        raise RuntimeError('Push blocked. Commit ' + commit + ' remains local. Resolve the reported access/history/branch issue; no force push was attempted.\n' + result.stderr.strip())
    git(site, 'fetch', '--no-tags', 'origin', 'refs/heads/' + branch)
    if git(site, 'merge-base', '--is-ancestor', commit, 'FETCH_HEAD', check=False).returncode:
        raise RuntimeError('Push returned success but the checkpoint was not verified in the remote branch.')
    updated = update_delivery_status(root, 'code_pushed', {
        'status': 'yes', 'commit': commit, 'branch': branch, 'remote': remote,
    })
    print('Verified project push: commit=' + commit + ' branch=' + branch + ' runtime_files=' + str(len(files)))
    if updated:
        print(format_delivery_status(updated))


def clean_project(root, slug, force=False):
    from manifest import load_manifest, save_manifest
    site, local, _ = project_paths(root, slug)
    if not site.exists() and not local.exists():
        raise RuntimeError(f'Project "{slug}" does not exist in projects/ or .cache/projects/.')
    if (site / '.git').is_dir() and not force:
        remote = git(site, 'remote', 'get-url', 'origin', check=False)
        if remote.returncode == 0 and remote.stdout.strip():
            raise RuntimeError(
                f'Project "{slug}" has a configured Git remote ({remote.stdout.strip()}). '
                'Pass --force to confirm deleting its local directory and cache.'
            )
    if site.exists():
        shutil.rmtree(site)
    if local.exists():
        shutil.rmtree(local)
    manifest = load_manifest(root)
    if manifest:
        if manifest.get('project') == slug:
            manifest_path = root / 'trekpress-project.json'
            if manifest_path.exists():
                manifest_path.unlink()
        elif isinstance(manifest.get('runtimes'), dict) and slug in manifest['runtimes']:
            del manifest['runtimes'][slug]
            save_manifest(root, manifest)
    print(f'Cleaned local project "{slug}".')


def main(argv=None):
    from manifest import load_manifest, resolve_project_slug, update_delivery_status
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=('build', 'check', 'publish', 'backup', 'status', 'clean'))
    parser.add_argument('--project', help='Project slug (defaults to canonical project in trekpress-project.json)')
    parser.add_argument('--message', help='Reviewed checkpoint description for publish')
    parser.add_argument('--lint', action='store_true', help='Lint project theme/plugin PHP during check')
    parser.add_argument('--watch', action='store_true')
    parser.add_argument('--force', action='store_true', help='Confirm deleting a project that has a configured Git remote')
    parser.add_argument('--hosting-migrated', choices=('pending', 'completed'), help='Update hosting migration status')
    args = parser.parse_args(argv)
    try:
        slug = resolve_project_slug(ROOT, args.project)
        if args.action == 'clean':
            clean_project(ROOT, slug, force=args.force)
            return 0
        site, local, state = load_project(ROOT, slug)
        manifest = load_manifest(ROOT)
        delivery_format = state.get('delivery_format') or (manifest or {}).get('delivery_format') or 'wordpress-cpanel'
        if args.action == 'build':
            build(ROOT, site, args.watch)
        elif args.action == 'check':
            files = validate(site, args.lint, delivery_format=delivery_format)
            print(f'Independent WordPress ({delivery_format}) delivery scope passed: {len(files)} files.\nReview with git -C projects/{slug} status and diff before publishing.')
        elif args.action == 'backup':
            backup_project(ROOT, site, local, state)
        elif args.action == 'status':
            if args.hosting_migrated:
                manifest = update_delivery_status(ROOT, 'hosting_migration', {'status': args.hosting_migrated})
            print(format_delivery_status(manifest))
        else:
            if not args.message or not args.message.strip():
                raise RuntimeError('Publish requires a descriptive --message after reviewing source and tests.')
            publish(site, state, args.message, root=ROOT)
        return 0
    except (RuntimeError, OSError, ValueError, subprocess.CalledProcessError) as error:
        print(str(error), file=sys.stderr)
        return 1


if __name__ == '__main__':
    sys.exit(main())
