"""Local bootstrap safety and repeatability boundaries, without network or WordPress."""
import hashlib
import importlib.util
import json
import os
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch
import zipfile

MODULE = Path(__file__).resolve().parents[1] / 'scripts/setup.py'
spec = importlib.util.spec_from_file_location('trekpress_setup', MODULE)
setup = importlib.util.module_from_spec(spec)
spec.loader.exec_module(setup)


class SetupTests(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.local = Path(self.temp.name) / 'local'
        for name, value in {'LOCAL': self.local, 'SITE': self.local / 'wordpress', 'STATE': self.local / 'site.json'}.items():
            context = patch.object(setup, name, value)
            context.start()
            self.addCleanup(context.stop)

    def test_resume_keeps_credentials(self):
        state = setup.load_state(8170, 'Practice company')
        setup.save_state(state)
        resumed = setup.load_state()
        self.assertEqual(state, resumed)
        changed = setup.load_state(8171)
        self.assertEqual(changed['admin_password'], state['admin_password'])
        self.assertEqual(changed['url'], 'http://127.0.0.1:8171')

    def test_refuses_unowned_site_and_invalid_port(self):
        setup.SITE.mkdir(parents=True)
        (setup.SITE / 'wp-load.php').write_text('existing site')
        with self.assertRaises(RuntimeError):
            setup.load_state()
        (setup.SITE / 'wp-load.php').unlink()
        with self.assertRaises(RuntimeError):
            setup.load_state(80)

    def test_refuses_foreign_state(self):
        self.local.mkdir()
        setup.STATE.write_text(json.dumps({'managed_by': 'someone-else'}))
        with self.assertRaises(RuntimeError):
            setup.load_state()

    def test_configuration_rerun_preserves_existing_config(self):
        setup.SITE.mkdir(parents=True)
        setup.configure_wordpress()
        before = (setup.SITE / 'wp-config.php').read_text()
        self.assertIn(setup.php_string(self.local / 'database/site.sqlite'), before)
        setup.configure_wordpress()
        self.assertEqual(before, (setup.SITE / 'wp-config.php').read_text())

    def test_link_is_repeatable_and_never_overwrites(self):
        source = Path(self.temp.name) / 'source'
        source.mkdir()
        target = self.local / 'plugins/test'
        setup.link_package(source, target)
        setup.link_package(source, target)
        self.assertEqual(target.resolve(), source)
        foreign = self.local / 'plugins/foreign'
        foreign.mkdir()
        (foreign / 'keep.txt').write_text('keep me')
        with self.assertRaises(RuntimeError):
            setup.link_package(source, foreign)
        self.assertEqual((foreign / 'keep.txt').read_text(), 'keep me')

    def test_database_auto_uses_credentials_and_preserves_choice(self):
        credentials = {'TREKPRESS_DB_NAME': 'dedicated_preview', 'TREKPRESS_DB_USER': 'preview',
                       'TREKPRESS_DB_PASSWORD': "quote'and\\slash"}
        with patch.dict(os.environ, credentials, clear=True):
            state = setup.load_state()
            database = setup.select_database(state)
            self.assertEqual(database['engine'], 'mysql')
            setup.save_state(state)
        with patch.dict(os.environ, {}, clear=True):
            resumed = setup.select_database(setup.load_state())
            self.assertEqual(database, resumed)
            with self.assertRaises(RuntimeError):
                setup.select_database(state, 'sqlite')
        with patch.dict(os.environ, {'TREKPRESS_DB_PASSWORD': 'corrected-password'}, clear=True):
            corrected = setup.select_database(setup.load_state())
            self.assertEqual(corrected['owner'], database['owner'])
            self.assertEqual(corrected['password'], 'corrected-password')
        setup.SITE.mkdir(parents=True)
        setup.configure_wordpress(database)
        config = (setup.SITE / 'wp-config.php').read_text()
        self.assertIn(setup.php_string(credentials['TREKPRESS_DB_PASSWORD']), config)
        self.assertNotIn('DB_PATH', config)
        self.assertFalse((self.local / 'database').exists())

    def test_database_never_silently_falls_back_or_retargets(self):
        with patch.dict(os.environ, {}, clear=True):
            self.assertEqual(setup.select_database({})['engine'], 'sqlite')
            with self.assertRaises(RuntimeError):
                setup.select_database({}, 'mysql')
        with patch.dict(os.environ, {'TREKPRESS_DB_NAME': 'incomplete'}, clear=True):
            with self.assertRaises(RuntimeError):
                setup.select_database({})
            with self.assertRaises(RuntimeError):
                setup.select_database({}, 'sqlite')
        state = {'database': {'engine': 'mysql', 'name': 'original', 'user': 'u', 'password': '', 'host': 'localhost'}}
        with patch.dict(os.environ, {'TREKPRESS_DB_NAME': 'different'}, clear=True):
            with self.assertRaises(RuntimeError):
                setup.select_database(state)

    def test_old_sqlite_site_is_not_switched_by_new_credentials(self):
        setup.SITE.mkdir(parents=True)
        setup.configure_wordpress()
        with patch.dict(os.environ, {'TREKPRESS_DB_NAME': 'new'}, clear=True):
            with self.assertRaises(RuntimeError):
                setup.select_database({})
        with patch.dict(os.environ, {}, clear=True):
            self.assertEqual(setup.select_database({}), {'engine': 'sqlite'})

    def test_download_failure_preserves_previous_file(self):
        source = Path(self.temp.name) / 'download.bin'
        source.write_bytes(b'new download')
        target = Path(self.temp.name) / 'target.bin'
        target.write_bytes(b'existing file')
        with self.assertRaises(RuntimeError):
            setup.download(source.as_uri(), target, '0' * 64)
        self.assertEqual(target.read_bytes(), b'existing file')
        setup.download(source.as_uri(), target, hashlib.sha256(source.read_bytes()).hexdigest())
        self.assertEqual(target.read_bytes(), source.read_bytes())

    def test_archive_cannot_escape_plugin_directory(self):
        archive = Path(self.temp.name) / 'plugin.zip'
        with zipfile.ZipFile(archive, 'w') as bundle:
            bundle.writestr('sqlite-database-integration/../../escaped.php', 'bad')
        with self.assertRaises(RuntimeError):
            setup.extract_plugin(archive, self.local)
        self.assertFalse((Path(self.temp.name) / 'escaped.php').exists())


if __name__ == '__main__':
    unittest.main()
