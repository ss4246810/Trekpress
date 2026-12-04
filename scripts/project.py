#!/usr/bin/env python3
"""Build, validate and publish only an independent projects/<slug> WordPress site."""
import argparse
import json
from pathlib import Path
import re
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


def initialize(root, slug, state, remote=None, branch=None):
    site, _, _ = project_paths(root, slug)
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
    if not (site / '.gitignore').exists():
        (site / '.gitignore').write_text(IGNORES)
    if not (site / 'README.md').exists():
        (site / 'README.md').write_text(
            '# ' + state['name'] + '\n\n'
            'This repository contains the WordPress website runtime: core, theme and required plugins.\n'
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


def load_project(root, slug):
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


def validate(site, lint=False):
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


def publish(site, state, message):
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
    files = validate(site, lint=True)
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
    print('Verified project push: commit=' + commit + ' branch=' + branch + ' runtime_files=' + str(len(files)))


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=('build', 'check', 'publish'))
    parser.add_argument('--project', required=True)
    parser.add_argument('--message', help='Reviewed checkpoint description for publish')
    parser.add_argument('--lint', action='store_true', help='Lint project theme/plugin PHP during check')
    parser.add_argument('--watch', action='store_true')
    args = parser.parse_args(argv)
    try:
        site, _, state = load_project(ROOT, args.project)
        if args.action == 'build':
            build(ROOT, site, args.watch)
        elif args.action == 'check':
            files = validate(site, args.lint)
            print('Independent WordPress runtime delivery scope passed: ' + str(len(files)) + ' files.\nReview with git -C projects/' + args.project + ' status and diff before publishing.')
        else:
            if not args.message or not args.message.strip():
                raise RuntimeError('Publish requires a descriptive --message after reviewing source and tests.')
            publish(site, state, args.message)
        return 0
    except (RuntimeError, OSError, ValueError, subprocess.CalledProcessError) as error:
        print(str(error), file=sys.stderr)
        return 1


if __name__ == '__main__':
    sys.exit(main())
