"""Private exports, fidelity guards and optional real SQLite-driver/MySQL round trip."""
import json
from contextlib import contextmanager, redirect_stderr
import io
import os
from pathlib import Path
import sqlite3
import subprocess
import sys
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / 'scripts'))
import migrate_sqlite as migration
sys.path.pop(0)


@contextmanager
def database(path):
    connection = sqlite3.connect(path)
    try:
        with connection:
            yield connection
    finally:
        connection.close()


class MigrationUnits(unittest.TestCase):
    def test_binary_unicode_serialized_literals_are_not_sql_escaped_text(self):
        text = 'a:1:{s:5:"title";s:6:"Héllo";}' + "\n'\\\x00🏔"
        encoded = migration.literal(text)
        self.assertIn(text.encode().hex(), encoded)
        self.assertNotIn(text, encoded)
        self.assertEqual(migration.literal(b'\x00\xff'), "X'00ff'")
        self.assertEqual(migration.literal(None), 'NULL')
        self.assertEqual(migration.literal(0), '0')
        self.assertEqual(migration.quote('odd`name'), '`odd``name`')

    def test_hashes_preserve_duplicates_nulls_bytes_and_numeric_values(self):
        columns = [{'Type': 'text'}, {'Type': 'decimal(12,2)'}]
        first = [('abc', 12.5), (None, 0)]
        self.assertEqual(migration.digest_rows(first, columns), migration.digest_rows(list(reversed(first)), columns))
        self.assertNotEqual(migration.digest_rows(first, columns), migration.digest_rows(first + [first[0]], columns))
        self.assertEqual(migration.canonical('12.500', 'decimal'), migration.canonical(b'12.5', 'decimal'))
        self.assertEqual(migration.canonical('-0.0', 'double'), migration.canonical('0', 'double'))
        with self.assertRaises(RuntimeError):
            migration.canonical('NaN', 'decimal')
        with self.assertRaises(RuntimeError):
            migration.literal(float('inf'))

    def test_snapshot_includes_committed_wal_without_changing_source(self):
        with tempfile.TemporaryDirectory() as temporary:
            source = Path(temporary) / 'source.sqlite'
            copy = Path(temporary) / 'copy.sqlite'
            connection = sqlite3.connect(source)
            connection.execute('PRAGMA journal_mode=WAL')
            connection.execute('CREATE TABLE fixture(value TEXT)')
            connection.execute('INSERT INTO fixture VALUES (?)', ('Committed WAL content',))
            connection.commit()
            before = connection.total_changes
            migration.snapshot(source, copy)
            with migration.read_sqlite(copy) as saved:
                self.assertEqual(saved.execute('SELECT value FROM fixture').fetchone()[0], 'Committed WAL content')
            self.assertEqual(connection.total_changes, before)
            self.assertEqual(copy.stat().st_mode & 0o777, 0o600)
            connection.close()

    def test_arbitrary_sqlite_and_unsupported_objects_are_refused(self):
        with database(':memory:') as connection:
            connection.execute('CREATE TABLE example(id INTEGER)')
            with self.assertRaisesRegex(RuntimeError, 'metadata is required'):
                migration.inspect(connection)
            connection.execute('CREATE VIEW example_view AS SELECT * FROM example')
            with self.assertRaisesRegex(RuntimeError, 'Views/triggers'):
                migration.inspect(connection)

    def test_schema_comparison_detects_indexes_defaults_and_collations(self):
        column = {'Field': 'id', 'Type': 'bigint(20)', 'Null': 'NO', 'Default': '0', 'Extra': '', 'Collation': None}
        index = {'Key_name': 'PRIMARY', 'Non_unique': 0, 'Seq_in_index': 1, 'Column_name': 'id', 'Sub_part': None, 'Index_type': 'BTREE', 'Collation': 'A'}
        expected = {'columns': [column], 'indexes': [index]}
        actual = {'table': 'fixture', 'columns': [dict(column, Type='bigint')], 'indexes': [dict(index)]}
        migration.compare_schema(expected, actual)
        actual['indexes'][0]['Collation'] = 'D'
        with self.assertRaisesRegex(RuntimeError, 'index definitions differ'):
            migration.compare_schema(expected, actual)
        actual['indexes'] = [index]
        actual['columns'][0]['Default'] = None
        with self.assertRaisesRegex(RuntimeError, 'types/defaults differ'):
            migration.compare_schema(expected, actual)

    def test_cli_refuses_public_or_tracked_output_paths(self):
        with tempfile.TemporaryDirectory() as temporary:
            outside = Path(temporary) / 'must-not-create'
            with redirect_stderr(io.StringIO()):
                result = migration.main(['export', '--sqlite', 'unused.sqlite', '--driver', 'unused', '--prefix', 'wp_', '--output', str(outside)])
            self.assertEqual(result, 1)
            self.assertFalse(outside.exists())


@unittest.skipUnless(os.environ.get('TREKPRESS_SQLITE_DRIVER'), 'Set TREKPRESS_SQLITE_DRIVER for real-driver conversion tests')
class MigrationDriverTests(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        self.base = Path(self.temporary.name)
        self.source = self.base / 'source.sqlite'
        self.driver = Path(os.environ['TREKPRESS_SQLITE_DRIVER']).resolve()
        result = subprocess.run(['php', str(ROOT / 'tests/migration-fixture.php')],
            input=json.dumps({'driver': str(self.driver), 'path': str(self.source)}), text=True, capture_output=True)
        self.assertEqual(result.returncode, 0, 'Synthetic SQLite fixture failed')

    def test_complete_export_uses_original_schema_and_private_bundle(self):
        output = self.base / 'bundle'
        before = migration.sha256(self.source)
        report = migration.export(self.source, self.driver, output, 'wp_')
        self.assertEqual(migration.sha256(self.source), before)
        sql = (output / 'site.mysql.sql').read_text()
        self.assertIn('decimal(12,2)', sql)
        self.assertIn('AUTO_INCREMENT=501', sql)
        self.assertIn("X'00ff275c'", sql)
        self.assertNotIn('DROP TABLE', sql)
        self.assertNotIn('INSERT IGNORE', sql)
        self.assertNotIn('_wp_sqlite_', sql)
        self.assertEqual(set(report['tables']), {'wp_posts', 'wp_options', 'wp_plugin'})
        self.assertEqual(report['tables']['wp_posts']['rows'], 2)
        for name in ('manifest.json', 'source.sqlite', 'site.mysql.sql'):
            self.assertEqual((output / name).stat().st_mode & 0o777, 0o600)
        self.assertEqual(output.stat().st_mode & 0o777, 0o700)
        with self.assertRaisesRegex(RuntimeError, 'already exists'):
            migration.export(self.source, self.driver, output, 'wp_')
        with (output / 'site.mysql.sql').open('a') as stream:
            stream.write('-- modified')
        with self.assertRaisesRegex(RuntimeError, 'Bundle files changed'):
            migration.verify(output)

    def test_stale_table_and_index_metadata_fail_without_partial_bundle(self):
        with database(self.source) as connection:
            connection.execute('CREATE TABLE untracked_plugin(id INTEGER)')
        with self.assertRaisesRegex(RuntimeError, 'metadata differ'):
            migration.export(self.source, self.driver, self.base / 'failed', 'wp_')
        self.assertFalse((self.base / 'failed').exists())
        with database(self.source) as connection:
            connection.execute('DROP TABLE untracked_plugin')
            connection.execute('CREATE INDEX untracked_index ON wp_posts(post_title)')
        with self.assertRaisesRegex(RuntimeError, 'indexes and MySQL metadata differ'):
            migration.export(self.source, self.driver, self.base / 'failed', 'wp_')

    @unittest.skipUnless(os.environ.get('TREKPRESS_MIGRATION_TESTS') == '1', 'Requires an empty dedicated MySQL *_migration_test database')
    def test_real_mysql_import_verification_and_changed_data_detection(self):
        output = self.base / 'bundle'
        migration.export(self.source, self.driver, output, 'wp_')
        def target(action):
            result = subprocess.run(['php', str(ROOT / 'tests/migration-import-test.php')],
                input=json.dumps({'action': action, 'sql': str(output / 'site.mysql.sql')}), text=True, capture_output=True)
            self.assertEqual(result.returncode, 0, 'Isolated MySQL fixture operation failed')
        target('import')
        migration.verify(output)
        self.assertTrue((output / 'verification.json').exists())
        target('mutate')
        with self.assertRaisesRegex(RuntimeError, 'content differs'):
            migration.verify(output)
        self.assertEqual(json.loads((output / 'verification.json').read_text())['result'], 'not verified')


if __name__ == '__main__':
    unittest.main()
