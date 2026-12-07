"""Tests for project manifest, doctor, delivery formats, duplicate prevention, handoff, backups and review mode."""
import json
from pathlib import Path
import shutil
import sqlite3
import subprocess
import sys
import tempfile
import unittest

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'scripts'))
import doctor
import handoff
import manifest as manifest_mod
import project
import setup as bootstrap
sys.path.pop(0)


class WorkflowImprovementsTests(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        self.root = Path(self.temporary.name)
        self.slug = 'alpha-trek'
        self.site, self.local, self.state_path = bootstrap.project_paths(self.root, self.slug)
        self.site.mkdir(parents=True)
        self.local.mkdir(parents=True)
        (self.local / 'database').mkdir(parents=True)
        self.db_file = self.local / 'database/site.sqlite'
        from contextlib import closing
        with closing(sqlite3.connect(str(self.db_file))) as conn:
            conn.execute('CREATE TABLE tp_test (id INTEGER PRIMARY KEY, name TEXT);')
            conn.execute("INSERT INTO tp_test (name) VALUES ('ok');")
            conn.commit()

        for name in (
            'index.php', 'wp-load.php', 'wp-settings.php', 'wp-admin/index.php',
            'wp-includes/version.php', 'wp-content/db.php',
            'wp-content/plugins/trekking-platform-core/trekking-platform-core.php',
            'wp-content/themes/trekking-platform-theme/style.css',
        ):
            path = self.site / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text('<?php // fixture\n')
        (self.site / 'wp-content/uploads').mkdir(parents=True)
        (self.site / 'wp-content/uploads/hero.jpg').write_bytes(b'img')
        (self.site / 'wp-config.php').write_text(
            "<?php\ndefine('DB_PATH', " + bootstrap.php_string(str(self.db_file)) + ");\n"
        )

        self.state = {
            'managed_by': 'trekpress-local-v1',
            'project': self.slug,
            'name': 'Alpha Trek',
            'port': 8095,
            'url': 'http://127.0.0.1:8095',
            'admin_user': 'trekpress_admin',
            'admin_password': 'secret-password-never-in-manifest',
            'database': {'engine': 'sqlite'},
            'delivery_format': 'wordpress-cpanel',
            'review_mode': 'uninterrupted',
        }
        self.state_path.write_text(json.dumps(self.state, indent=2))
        project.initialize(self.root, self.slug, self.state, delivery_format='wordpress-cpanel')
        for key, value in (('user.name', 'Test'), ('user.email', 'test@example.test'), ('commit.gpgsign', 'false')):
            project.git(self.site, 'config', key, value)
        project.ensure_initial_main_commit(self.site, self.state)

        data = manifest_mod.build_manifest(
            self.root, self.slug, self.state,
            delivery_format='wordpress-cpanel',
            review_mode='uninterrupted',
        )
        manifest_mod.save_manifest(self.root, data)

    def test_manifest_excludes_secrets_and_records_review_mode(self):
        loaded = manifest_mod.load_manifest(self.root)
        self.assertEqual(loaded['project'], self.slug)
        self.assertEqual(loaded['canonical_folder'], f'projects/{self.slug}')
        self.assertEqual(loaded['delivery_format'], 'wordpress-cpanel')
        self.assertEqual(loaded['review_mode'], 'uninterrupted')
        raw = (self.root / 'trekpress-project.json').read_text()
        self.assertNotIn('secret-password-never-in-manifest', raw)

    def test_wordpress_cpanel_commits_runtime_on_main_immediately(self):
        head = project.git(self.site, 'rev-parse', 'HEAD').stdout.strip()
        self.assertTrue(head)
        tracked = project.git(self.site, 'ls-files').stdout.splitlines()
        self.assertIn('wp-admin/index.php', tracked)
        self.assertIn('wp-includes/version.php', tracked)
        self.assertIn('wp-content/plugins/trekking-platform-core/trekking-platform-core.php', tracked)

    def test_source_packages_format_tracks_only_theme_and_plugin_source(self):
        pkg_slug = 'pkg-site'
        site, _, _ = bootstrap.project_paths(self.root, pkg_slug)
        site.mkdir(parents=True)
        for name in (
            'index.php', 'wp-admin/index.php', 'wp-includes/version.php',
            'wp-content/plugins/trekking-platform-core/trekking-platform-core.php',
            'wp-content/themes/trekking-platform-theme/style.css',
        ):
            p = site / name
            p.parent.mkdir(parents=True, exist_ok=True)
            p.write_text('<?php // fixture\n')
        st = {'name': 'Pkg Site', 'project': pkg_slug}
        project.initialize(self.root, pkg_slug, st, delivery_format='source-packages')
        files = project.validate(site, delivery_format='source-packages')
        self.assertIn('wp-content/plugins/trekking-platform-core/trekking-platform-core.php', files)
        self.assertNotIn('wp-admin/index.php', files)
        self.assertNotIn('wp-includes/version.php', files)

    def test_duplicate_project_prevented_unless_purpose_provided(self):
        resolved, is_secondary, _ = bootstrap.resolve_project_target(self.root, None)
        self.assertEqual(resolved, self.slug)
        self.assertFalse(is_secondary)

        with self.assertRaisesRegex(RuntimeError, '--purpose'):
            bootstrap.resolve_project_target(self.root, 'accidental-duplicate')

        resolved2, is_secondary2, _ = bootstrap.resolve_project_target(self.root, 'qa-clone', purpose='isolated testing')
        self.assertEqual(resolved2, 'qa-clone')
        self.assertTrue(is_secondary2)

    def test_doctor_passes_on_valid_project_and_detects_mismatches(self):
        findings = doctor.run_doctor(self.root, require_running=False)
        mismatches = [f for f in findings if f[0] == 'MISMATCH']
        self.assertEqual(mismatches, [])

        # Introduce a wrong branch and stale handoff doc
        project.git(self.site, 'checkout', '-b', 'wrong-branch')
        (self.root / 'SESSION-HANDOFF.md').write_text('- **Branch**: `legacy-branch`\n')
        findings_bad = doctor.run_doctor(self.root, require_running=False)
        areas = {f[1] for f in findings_bad if f[0] == 'MISMATCH'}
        self.assertIn('git', areas)
        self.assertIn('docs', areas)

    def test_backup_and_handoff_generation_with_legacy_archive(self):
        (self.root / 'SESSION-HANDOFF.md').write_text('# Old handoff\nStale port 8092\n')
        project.backup_project(self.root, self.site, self.local, self.state)
        loaded = manifest_mod.load_manifest(self.root)
        self.assertEqual(loaded['delivery_status']['database_backed_up']['status'], 'yes')
        self.assertEqual(loaded['delivery_status']['media_backed_up']['status'], 'yes')
        self.assertEqual(loaded['delivery_status']['media_backed_up']['file_count'], 1)

        out = handoff.generate_handoff(self.root, next_step='Review header section', decisions=['Use local MySQL'])
        self.assertEqual(out, self.local / 'docs' / 'SESSION-HANDOFF.md')
        self.assertFalse((self.root / 'SESSION-HANDOFF.md').read_text().startswith('<!-- trekpress-handoff-generated -->'))
        text = out.read_text()
        self.assertIn('http://127.0.0.1:8095', text)
        self.assertIn('`main`', text)
        self.assertIn('Review header section', text)
        self.assertIn('Use local MySQL', text)
        self.assertIn('Database backed up', text)
        self.assertIn('Hosting migration', text)
        archives = list((self.local / 'archive').glob('SESSION-HANDOFF-legacy-*.md'))
        self.assertEqual(len(archives), 1)
        # Re-running handoff preserves Decisions & Pending Work
        handoff.generate_handoff(self.root)
        self.assertIn('Use local MySQL', out.read_text())

    def test_clean_project_guards_remote_and_removes_local_site(self):
        project.git(self.site, 'remote', 'add', 'origin', 'https://example.com/client/repo.git')
        with self.assertRaises(RuntimeError):
            project.clean_project(self.root, 'alpha-trek', force=False)
        self.assertTrue(self.site.exists())

        project.clean_project(self.root, 'alpha-trek', force=True)
        self.assertFalse(self.site.exists())
        self.assertFalse(self.local.exists())
        self.assertIsNone(manifest_mod.load_manifest(self.root))

    def test_doctor_fix_regenerates_stale_handoff(self):
        docs_dir = self.local / 'docs'
        docs_dir.mkdir(parents=True, exist_ok=True)
        (docs_dir / 'SESSION-HANDOFF.md').write_text('- **Branch**: `wrong-branch`\n')
        findings_after, fixed = doctor.fix_doctor(self.root)
        self.assertTrue(any('SESSION-HANDOFF.md' in item for item in fixed))
        doc_mismatches = [f for f in findings_after if f[0] == 'MISMATCH' and f[1] == 'docs']
        self.assertEqual(doc_mismatches, [])


if __name__ == '__main__':
    unittest.main()
