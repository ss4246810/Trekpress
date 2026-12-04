"""Independent runtime repository boundaries and actual Git checkpoint delivery."""
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
import unittest

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'scripts'))
import project
import setup as bootstrap
sys.path.pop(0)


class ProjectTests(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        self.root = Path(self.temporary.name)
        self.site, _, _ = bootstrap.project_paths(self.root, 'example')
        self.site.mkdir(parents=True)
        for name in ('index.php', 'wp-load.php', 'wp-settings.php', 'wp-admin/index.php',
                     'wp-includes/version.php', 'wp-content/plugins/trekking-platform-core/trekking-platform-core.php'):
            path = self.site / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text('<?php // synthetic runtime fixture\n')
        self.state = {'name': 'Example', 'project': 'example'}
        project.initialize(self.root, 'example', self.state)
        for key, value in (('user.name', 'Runtime fixture'), ('user.email', 'fixture@example.test'), ('commit.gpgsign', 'false')):
            project.git(self.site, 'config', key, value)

    def test_project_paths_refuse_traversal_and_linked_parent(self):
        for slug in ('../outside', 'a/b', '', '-option', 'Wrong Name'):
            with self.assertRaises(RuntimeError):
                bootstrap.project_paths(self.root, slug)
        target = self.root / 'elsewhere'
        target.mkdir()
        (self.root / 'linked').mkdir()
        (self.root / 'linked/projects').symlink_to(target, target_is_directory=True)
        with self.assertRaises(RuntimeError):
            bootstrap.project_paths(self.root / 'linked', 'example')

    def test_delivery_requires_main_even_for_saved_legacy_branches(self):
        self.assertEqual(self.state['branch'], 'main')
        with self.assertRaisesRegex(RuntimeError, 'must use main'):
            project.initialize(self.root, 'example', {}, branch='wordpress-site')
        legacy = dict(self.state, branch='wordpress-site')
        with self.assertRaisesRegex(RuntimeError, 'must use main'):
            project.initialize(self.root, 'example', legacy)
        with self.assertRaisesRegex(RuntimeError, 'must use main'):
            project.publish(self.site, legacy, 'Do not deliver on a legacy branch')

    def test_copy_is_real_repeatable_and_preserves_project_edits(self):
        source = self.root / 'source'
        source.mkdir()
        (source / 'file.php').write_text('starter')
        destination = self.site / 'wp-content/themes/example'
        bootstrap.copy_package(source, destination)
        (destination / 'file.php').write_text('client edits')
        bootstrap.copy_package(source, destination)
        self.assertFalse(destination.is_symlink())
        self.assertEqual((destination / 'file.php').read_text(), 'client edits')
        linked = self.site / 'wp-content/themes/linked'
        linked.symlink_to(source, target_is_directory=True)
        with self.assertRaises(RuntimeError):
            bootstrap.copy_package(source, linked)

    def test_parent_framework_git_is_never_used(self):
        project.git(self.site, 'init')
        shutil.rmtree(self.site / '.git')
        subprocess.run(['git', 'init', str(self.root)], capture_output=True, check=True)
        with self.assertRaises(RuntimeError):
            project.validate(self.site)

    def test_required_core_cannot_be_ignored_from_delivery(self):
        with (self.site / '.gitignore').open('a') as handle:
            handle.write('\n/wp-admin/\n')
        with self.assertRaisesRegex(RuntimeError, 'excluded from Git delivery'):
            project.validate(self.site)

    def test_forbidden_framework_source_and_forced_secret_are_refused(self):
        agent = self.site / 'AGENTS.md'
        agent.write_text('not runtime')
        with self.assertRaises(RuntimeError):
            project.validate(self.site)
        agent.unlink()
        nested = self.site / 'wp-content/themes/example/AGENTS.md'
        nested.parent.mkdir(parents=True)
        nested.write_text('agent instructions do not belong in runtime packages')
        with self.assertRaises(RuntimeError):
            project.validate(self.site)
        nested.unlink()
        config = self.site / 'wp-config.php'
        config.write_text('<?php // synthetic local configuration\n')
        self.assertNotIn('wp-config.php', project.validate(self.site))
        project.git(self.site, 'add', '-f', 'wp-config.php')
        with self.assertRaises(RuntimeError):
            project.validate(self.site)

    def test_source_symlink_and_remote_retarget_are_refused(self):
        theme = self.site / 'wp-content/themes/example'
        theme.mkdir(parents=True)
        (theme / 'external.php').symlink_to(self.root / 'outside.php')
        with self.assertRaises(RuntimeError):
            project.validate(self.site)
        with self.assertRaises(RuntimeError):
            project.validate_remote('https://user:secret@example.test/repo.git')
        with self.assertRaises(RuntimeError):
            project.validate_remote('https://example.test/repo.git?token=secret')
        self.state['repository'] = 'https://example.test/original.git'
        with self.assertRaises(RuntimeError):
            project.initialize(self.root, 'example', self.state, 'https://example.test/other.git')

    @unittest.skipUnless(shutil.which('php'), 'PHP needed for real publish lint')
    def test_two_checkpoint_pushes_deliver_only_runtime_and_do_not_force(self):
        remote = self.root / 'client.git'
        subprocess.run(['git', 'init', '--bare', str(remote)], capture_output=True, check=True)
        project.initialize(self.root, 'example', self.state, remote.as_uri())
        (self.site / 'wp-config.php').write_text('<?php // private local only\n')
        uploads = self.site / 'wp-content/uploads'
        uploads.mkdir()
        (uploads / 'private.txt').write_text('private fixture')
        project.publish(self.site, self.state, 'Complete first section')
        first = project.git(self.site, 'rev-parse', 'HEAD').stdout.strip()
        theme = self.site / 'wp-content/themes/example'
        theme.mkdir(parents=True)
        (theme / 'header.php').write_text('<?php // verified header correction\n')
        project.publish(self.site, self.state, 'Fix header behavior')
        second = project.git(self.site, 'rev-parse', 'HEAD').stdout.strip()
        self.assertNotEqual(first, second)
        tree = subprocess.run(['git', '--git-dir=' + str(remote), 'ls-tree', '-r', '--name-only', 'main'], capture_output=True, text=True, check=True).stdout
        self.assertIn('wp-admin/index.php', tree)
        self.assertIn('wp-content/themes/example/header.php', tree)
        self.assertNotIn('wp-config.php', tree)
        self.assertNotIn('uploads/', tree)
        self.assertNotIn('AGENTS.md', tree)
        other = self.root / 'other-editor'
        subprocess.run(['git', 'clone', '--branch', 'main', remote.as_uri(), str(other)], capture_output=True, check=True)
        for key, value in (('user.name', 'Other fixture'), ('user.email', 'other@example.test'), ('commit.gpgsign', 'false')):
            project.git(other, 'config', key, value)
        (other / 'README.md').write_text('An existing remote edit must survive.')
        project.git(other, 'add', 'README.md')
        project.git(other, 'commit', '-m', 'Remote work')
        project.git(other, 'push', 'origin', 'main')
        remote_head = project.git(other, 'rev-parse', 'HEAD').stdout.strip()
        (theme / 'footer.php').write_text('<?php // local change after remote advanced\n')
        with self.assertRaisesRegex(RuntimeError, 'Push blocked'):
            project.publish(self.site, self.state, 'Must not overwrite remote history')
        observed = project.git(self.site, 'ls-remote', 'origin', 'refs/heads/main').stdout.split()[0]
        self.assertEqual(remote_head, observed)
        project.git(self.site, 'remote', 'set-url', '--add', '--push', 'origin', remote.as_uri())
        project.git(self.site, 'remote', 'set-url', '--add', '--push', 'origin', (self.root / 'wrong.git').as_uri())
        with self.assertRaises(RuntimeError):
            project.publish(self.site, self.state, 'Must not publish to two destinations')
        project.git(self.site, 'config', '--unset-all', 'remote.origin.pushurl')
        project.git(self.site, 'remote', 'set-url', '--push', 'origin', (self.root / 'wrong.git').as_uri())
        with self.assertRaises(RuntimeError):
            project.publish(self.site, self.state, 'Must not retarget')


if __name__ == '__main__':
    unittest.main()
