#!/usr/bin/env python3
"""Export SQLite Integration 3.x WordPress data as MySQL SQL; verify an isolated import."""
import argparse
import base64
from contextlib import closing, contextmanager
from datetime import datetime, timezone
from decimal import Decimal, InvalidOperation
import hashlib
import json
import math
import os
from pathlib import Path
import re
import sqlite3
import struct
import subprocess
import sys
import tempfile

ROOT = Path(__file__).resolve().parents[1]
INTERNAL = {'_wp_sqlite_global_variables', 'sqlite_sequence'} | {
    '_wp_sqlite_mysql_information_schema_' + name for name in (
        'schemata', 'tables', 'columns', 'statistics', 'table_constraints',
        'referential_constraints', 'key_column_usage', 'check_constraints')}


def quote(name):
    return '`' + name.replace('`', '``') + '`'


@contextmanager
def read_sqlite(path):
    connection = sqlite3.connect(path.resolve().as_uri() + '?mode=ro', uri=True)
    try:
        yield connection
    finally:
        connection.close()


def snapshot(source, destination):
    if not source.is_file():
        raise RuntimeError('Source SQLite file does not exist.')
    with read_sqlite(source) as connection, closing(sqlite3.connect(destination)) as copy:
        connection.backup(copy)
        if copy.execute('PRAGMA integrity_check').fetchall() != [('ok',)]:
            raise RuntimeError('SQLite integrity check failed.')
    destination.chmod(0o600)


def inspect(connection):
    objects = connection.execute("SELECT type,name,sql FROM sqlite_master WHERE name NOT LIKE 'sqlite_%'").fetchall()
    if any(kind in ('view', 'trigger') for kind, _, _ in objects):
        raise RuntimeError('Views/triggers require an explicit migration; export refused without dropping them.')
    if any(sql and re.search(r'\bCREATE\s+VIRTUAL\s+TABLE\b', sql, re.I) for _, _, sql in objects):
        raise RuntimeError('Virtual tables are not supported.')
    if any(kind == 'table' and sql and re.search(r'\bCHECK\s*\(', sql, re.I) for kind, _, sql in objects):
        raise RuntimeError('CHECK constraints require an explicit migration.')
    tables = sorted(name for kind, name, _ in objects if kind == 'table' and name not in INTERNAL)
    metadata = '_wp_sqlite_mysql_information_schema_tables'
    if not connection.execute("SELECT 1 FROM sqlite_master WHERE name=?", (metadata,)).fetchone():
        raise RuntimeError('SQLite Integration 3.x MySQL schema metadata is required; arbitrary/legacy SQLite schemas are not guessed.')
    schemas = connection.execute('SELECT DISTINCT TABLE_SCHEMA FROM ' + quote(metadata) + " WHERE TABLE_SCHEMA != 'information_schema'").fetchall()
    if len(schemas) != 1:
        raise RuntimeError('Exactly one emulated application schema is required.')
    schema = schemas[0][0]
    saved = sorted(row[0] for row in connection.execute('SELECT TABLE_NAME FROM ' + quote(metadata) + ' WHERE TABLE_SCHEMA=?', (schema,)))
    if saved != tables:
        raise RuntimeError('Physical tables and MySQL metadata differ; refusing to omit or infer tables.')
    for kind in ('referential_constraints', 'check_constraints'):
        if connection.execute('SELECT COUNT(*) FROM ' + quote('_wp_sqlite_mysql_information_schema_' + kind)).fetchone()[0]:
            raise RuntimeError('Foreign/check constraints require an explicit migration; export refused.')
    for table in tables:
        columns = connection.execute('PRAGMA table_xinfo(' + quote(table) + ')').fetchall()
        if any(column[6] for column in columns) or connection.execute('PRAGMA foreign_key_list(' + quote(table) + ')').fetchall():
            raise RuntimeError('Generated columns/foreign keys require an explicit migration: ' + table)
        for index in connection.execute('PRAGMA index_list(' + quote(table) + ')').fetchall():
            if index[4] or any(item[1] < 0 for item in connection.execute('PRAGMA index_info(' + quote(index[1]) + ')')):
                raise RuntimeError('Partial/expression indexes are unsupported: ' + table)
    return tables, schema


def schema_for(connection, snapshot_path, driver):
    tables, schema = inspect(connection)
    result = subprocess.run(['php', str(ROOT / 'scripts/migration-schema.php')],
        input=json.dumps({'snapshot': str(snapshot_path), 'driver': str(driver), 'schema': schema, 'tables': tables}),
        text=True, capture_output=True)
    if result.returncode:
        raise RuntimeError('Could not reconstruct MySQL schema using the SQLite Integration 3.x driver.')
    extracted = json.loads(result.stdout)
    metadata = extracted['tables']
    for name, table in metadata.items():
        physical = [row[1] for row in connection.execute('PRAGMA table_xinfo(' + quote(name) + ')')]
        if physical != [column['Field'] for column in table['columns']]:
            raise RuntimeError('MySQL metadata does not match physical columns: ' + name)
        primary = [row[1] for row in sorted(connection.execute('PRAGMA table_xinfo(' + quote(name) + ')').fetchall(), key=lambda row: row[5]) if row[5]]
        saved_primary = [item['Column_name'] for item in sorted(table['indexes'], key=lambda item: int(item['Seq_in_index'])) if item['Key_name'] == 'PRIMARY']
        if primary != saved_primary:
            raise RuntimeError('Physical primary key and MySQL metadata differ: ' + name)
        physical_indexes = []
        for index in connection.execute('PRAGMA index_list(' + quote(name) + ')').fetchall():
            if index[3] == 'pk':
                continue
            physical_indexes.append((int(not index[2]), tuple(row[2] for row in connection.execute('PRAGMA index_info(' + quote(index[1]) + ')'))))
        saved_indexes = {}
        for index in table['indexes']:
            if index['Key_name'] != 'PRIMARY':
                saved_indexes.setdefault((int(index['Non_unique']), index['Key_name']), []).append((int(index['Seq_in_index']), index['Column_name']))
        if sorted(physical_indexes) != sorted((key[0], tuple(column for _, column in sorted(items))) for key, items in saved_indexes.items()):
            raise RuntimeError('Physical indexes and MySQL metadata differ: ' + name)
        if not table['create'].startswith('CREATE TABLE ' + quote(name) + ' ('):
            raise RuntimeError('Unexpected reconstructed DDL: ' + name)
        table_collation = re.search(r'\bCOLLATE\s*=\s*(\w+)\s*$', table['create'], re.I)
        if not table_collation:
            raise RuntimeError('Reconstructed table collation is missing: ' + name)
        table['delivery_collations'] = {}
        for column in table['columns']:
            if column['Collation']:
                specific = re.search(r'^\s*' + re.escape(quote(column['Field'])) + r'\s+[^\n]*?\bCOLLATE\s+(\w+)', table['create'], re.M | re.I)
                table['delivery_collations'][column['Field']] = specific[1] if specific else table_collation[1]
    return metadata, extracted['driver_version'], extracted['php_version']


def numeric(type_name):
    return bool(re.match(r'^(?:tinyint|smallint|mediumint|int|integer|bigint|decimal|numeric|float|double|real|bit)\b', type_name, re.I))


def canonical(value, type_name):
    if value is None:
        return None
    raw = value if isinstance(value, bytes) else str(value).encode('utf-8')
    if numeric(type_name):
        try:
            number = Decimal(raw.decode('ascii'))
            if not number.is_finite():
                raise InvalidOperation
            if number == 0:
                return '0'
            # Floats have server-specific text formatting. Do not pretend lossy
            # float conversions are byte-exact; compare their numeric round trip.
            if re.match(r'^(float|double|real)\b', type_name, re.I):
                parsed = float(number)
                if not math.isfinite(parsed):
                    raise InvalidOperation
                if re.match(r'^float\b', type_name, re.I):
                    parsed = struct.unpack('!f', struct.pack('!f', parsed))[0]
                return parsed.hex()
            return format(number, 'f').rstrip('0').rstrip('.') if '.' in format(number, 'f') else format(number, 'f')
        except (ValueError, UnicodeError, InvalidOperation, OverflowError):
            raise RuntimeError('Unsupported numeric value; export/verification stopped without printing private data.')
    return base64.b64encode(raw).decode('ascii')


def row_hash(values, columns):
    row = [canonical(value, column['Type']) for value, column in zip(values, columns)]
    return hashlib.sha256(json.dumps(row, separators=(',', ':')).encode()).digest()


def digest_rows(rows, columns):
    # Hash the row multiset, including duplicates, independent of retrieval order.
    digests = sorted(row_hash(row, columns) for row in rows)
    return len(digests), hashlib.sha256(b''.join(digests)).hexdigest()


def literal(value):
    if value is None:
        return 'NULL'
    if isinstance(value, int):
        return str(value)
    if isinstance(value, float):
        if not math.isfinite(value):
            raise RuntimeError('Nonfinite numbers are unsupported.')
        return repr(value)
    if isinstance(value, str):
        return "CONVERT(X'" + value.encode('utf-8').hex() + "' USING utf8mb4)"
    if isinstance(value, bytes):
        return "X'" + value.hex() + "'"
    raise RuntimeError('Unsupported SQLite value type.')


def sha256(path):
    with path.open('rb') as stream:
        return hashlib.file_digest(stream, 'sha256').hexdigest() if hasattr(hashlib, 'file_digest') else hashlib.sha256(stream.read()).hexdigest()


def export(source, driver, output, prefix):
    if not re.fullmatch(r'[A-Za-z0-9_]+', prefix):
        raise RuntimeError('Invalid table prefix.')
    if not (driver / 'wp-includes/database/load.php').is_file():
        raise RuntimeError('Provide the SQLite Integration 3.x plugin directory with --driver.')
    if output.exists() or output.is_symlink():
        raise RuntimeError('Output already exists. Choose a new private bundle directory; no overwrite is allowed.')
    output.parent.mkdir(parents=True, exist_ok=True)
    # Never leave a partially written export looking complete.
    with tempfile.TemporaryDirectory(dir=output.parent, prefix='.migration-') as temporary:
        bundle = Path(temporary)
        copy = bundle / 'source.sqlite'
        snapshot(source, copy)
        with read_sqlite(copy) as connection:
            tables, driver_version, php_version = schema_for(connection, copy, driver)
        # The driver may update only its private snapshot metadata. Reopen after it.
        with read_sqlite(copy) as connection:
            if prefix + 'options' not in tables or prefix + 'posts' not in tables:
                raise RuntimeError('Expected WordPress tables are missing for this prefix.')
            report = {'format': 1, 'created_utc': datetime.now(timezone.utc).isoformat(), 'prefix': prefix,
                      'sqlite_driver_version': driver_version, 'php_version': php_version,
                      'python_version': sys.version.split()[0], 'sqlite_version': sqlite3.sqlite_version,
                      'tables': tables, 'verification': 'not run', 'scope': 'Database only; no URL changes, media transfer, demo filtering or live deployment.'}
            sql_path = bundle / 'site.mysql.sql'
            with sql_path.open('w', encoding='utf-8', newline='\n') as stream:
                os.chmod(sql_path, 0o600)
                stream.write('-- TrekPress SQLite snapshot export. Import into an EMPTY dedicated MySQL/MariaDB database only.\n')
                stream.write("SET @TREKPRESS_OLD_SQL_MODE=@@SESSION.sql_mode;\nSET SESSION sql_mode='STRICT_ALL_TABLES,NO_AUTO_VALUE_ON_ZERO,NO_ENGINE_SUBSTITUTION';\nSET NAMES utf8mb4;\n")
                for name, table in tables.items():
                    # No DROP/REPLACE/IGNORE statements: an existing table is an error.
                    stream.write(table['create'].rstrip(';') + ';\n')
                    stream.write('START TRANSACTION;\n')
                    fields = ','.join(quote(column['Field']) for column in table['columns'])
                    rows = connection.execute('SELECT ' + fields + ' FROM ' + quote(name))
                    hashes = []
                    for row in rows:
                        hashes.append(row_hash(row, table['columns']))
                        stream.write('INSERT INTO ' + quote(name) + ' (' + fields + ') VALUES (' + ','.join(literal(value) for value in row) + ');\n')
                    stream.write('COMMIT;\n')
                    if connection.execute("SELECT 1 FROM sqlite_master WHERE name='sqlite_sequence'").fetchone():
                        sequence = connection.execute('SELECT seq FROM sqlite_sequence WHERE name=?', (name,)).fetchone()
                        if sequence:
                            table['next_id'] = int(sequence[0]) + 1
                            stream.write('ALTER TABLE ' + quote(name) + ' AUTO_INCREMENT=' + str(table['next_id']) + ';\n')
                    table['rows'] = len(hashes)
                    table['digest'] = hashlib.sha256(b''.join(sorted(hashes))).hexdigest()
            # Restore caller session mode after a complete import.
            with sql_path.open('a') as stream:
                stream.write('SET SESSION sql_mode=@TREKPRESS_OLD_SQL_MODE;\n')
        report['sql_sha256'] = sha256(sql_path)
        # SQLite WAL must be checkpointed by the driver before producing a portable snapshot.
        with closing(sqlite3.connect(copy)) as connection:
            if connection.execute('PRAGMA wal_checkpoint(TRUNCATE)').fetchone()[0]:
                raise RuntimeError('Private snapshot WAL checkpoint is busy; no completed bundle was published.')
            connection.execute('PRAGMA journal_mode=DELETE')
        report['snapshot_sha256'] = sha256(copy)
        (bundle / 'manifest.json').write_text(json.dumps(report, indent=2) + '\n')
        (bundle / 'manifest.json').chmod(0o600)
        bundle.rename(output)
        output.chmod(0o700)
    print('Private MySQL bundle created: ' + str(output))
    print('Tables: ' + str(len(tables)) + '. Import into an empty test database, then run verify. No source/target site configuration changed.')
    return report


def normalize_type(value):
    return re.sub(r'\b(tinyint|smallint|mediumint|int|bigint)\(\d+\)', r'\1', value.lower())


def compare_schema(expected, actual):
    left = [(c['Field'], normalize_type(c['Type']), c['Null'], c['Default'], c['Extra'].lower().replace('default_generated', '').strip()) for c in expected['columns']]
    right = [(c['Field'], normalize_type(c['Type']), c['Null'], c['Default'], c['Extra'].lower().replace('default_generated', '').strip()) for c in actual['columns']]
    if left != right:
        raise RuntimeError('Target columns/types/defaults differ: ' + actual['table'])
    def collation(value):
        return value.lower().replace('utf8_', 'utf8mb3_') if value else value
    for column in actual['columns']:
        if column['Field'] in expected.get('delivery_collations', {}) and collation(column['Collation']) != collation(expected['delivery_collations'][column['Field']]):
            raise RuntimeError('Target column collation differs: ' + actual['table'])
    def indexes(items):
        return sorted((i['Key_name'], int(i['Non_unique']), int(i['Seq_in_index']), i['Column_name'], str(i['Sub_part']), i['Index_type'].upper(), i.get('Collation')) for i in items)
    if indexes(expected['indexes']) != indexes(actual['indexes']):
        raise RuntimeError('Target index definitions differ: ' + actual['table'])
    if expected.get('next_id') and int(actual.get('next_id') or 0) != expected['next_id']:
        raise RuntimeError('Target auto-increment sequence differs: ' + actual['table'])


def verify(bundle):
    for name in ('manifest.json', 'source.sqlite', 'site.mysql.sql', 'verification.json'):
        if (bundle / name).is_symlink():
            raise RuntimeError('Bundle files must be real files, not symlinks.')
    evidence = bundle / 'verification.json'
    # An earlier success must not remain current after a failed comparison.
    evidence.write_text(json.dumps({'result': 'not verified', 'attempt_utc': datetime.now(timezone.utc).isoformat()}) + '\n')
    evidence.chmod(0o600)
    manifest = json.loads((bundle / 'manifest.json').read_text())
    if manifest['format'] != 1 or sha256(bundle / 'site.mysql.sql') != manifest['sql_sha256'] or sha256(bundle / 'source.sqlite') != manifest['snapshot_sha256']:
        raise RuntimeError('Bundle files changed or unsupported manifest version.')
    request = {'tables': {name: [c['Field'] for c in table['columns']] for name, table in manifest['tables'].items()}}
    request['floats'] = {name: [c['Field'] for c in table['columns'] if re.match(r'^float\b', c['Type'], re.I)] for name, table in manifest['tables'].items()}
    process = subprocess.Popen(['php', str(ROOT / 'scripts/migration-read-mysql.php')], stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True)
    current, hashes, seen, complete, server = None, [], [], False, None
    try:
        process.stdin.write(json.dumps(request)); process.stdin.close()
        for line in process.stdout:
            message = json.loads(line)
            if 'table' in message:
                current = message['table']; hashes = []
                compare_schema(manifest['tables'][current], message)
            elif 'row' in message:
                values = [None if value is None else base64.b64decode(value, validate=True) for value in message['row']]
                columns = manifest['tables'][current]['columns']
                if len(values) != len(columns):
                    raise RuntimeError('Target row shape differs.')
                hashes.append(row_hash(values, columns))
            elif 'end' in message:
                expected = manifest['tables'][current]
                if len(hashes) != expected['rows'] or hashlib.sha256(b''.join(sorted(hashes))).hexdigest() != expected['digest']:
                    raise RuntimeError('Target row count/content differs: ' + current)
                seen.append(current); current = None
            elif message.get('complete'):
                complete = True
                server = message.get('server')
        process.wait()
        if process.returncode or not complete or sorted(seen) != sorted(manifest['tables']):
            raise RuntimeError('MySQL comparison incomplete. Check private TREKPRESS_MIGRATION_DB_* settings, target table set and access.')
    finally:
        if process.poll() is None:
            process.terminate(); process.wait(timeout=10)
        process.stdout.close(); process.stderr.close()
    result = {'verified_utc': datetime.now(timezone.utc).isoformat(), 'tables': len(seen),
              'server': server, 'target_database': os.environ.get('TREKPRESS_MIGRATION_DB_NAME'),
              'sql_sha256': manifest['sql_sha256'], 'result': 'Schema/index and row-multiset comparison passed. Runtime, media and production launch are separate checks.'}
    path = bundle / 'verification.json'
    with path.open('w') as stream:
        os.chmod(path, 0o600); json.dump(result, stream, indent=2); stream.write('\n')
    print('MySQL comparison passed for ' + str(len(seen)) + ' tables. Saved private verification.json. No target data written.')
    return result


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    sub = parser.add_subparsers(dest='action', required=True)
    create = sub.add_parser('export')
    create.add_argument('--project')
    create.add_argument('--sqlite', type=Path)
    create.add_argument('--driver', type=Path)
    create.add_argument('--prefix')
    create.add_argument('--output', required=True, type=Path, help='NEW private directory, preferably under .cache/migrations/')
    check = sub.add_parser('verify')
    check.add_argument('--bundle', required=True, type=Path)
    args = parser.parse_args(argv)
    try:
        if args.action == 'verify':
            verify(args.bundle.expanduser().resolve()); return 0
        source, driver, prefix = args.sqlite, args.driver, args.prefix
        if args.project:
            from project import load_project
            site, local, state = load_project(ROOT, args.project)
            if state.get('database', {}).get('engine') != 'sqlite':
                raise RuntimeError('Project is not recorded as a SQLite site.')
            config = (site / 'wp-config.php').read_text()
            path_match = re.search(r"define\('DB_PATH', '([^']+)'\)", config)
            prefix_match = re.search(r"\$table_prefix\s*=\s*'([A-Za-z0-9_]+)'", config)
            source = source or (Path(path_match[1]) if path_match else None)
            prefix = prefix or (prefix_match[1] if prefix_match else None)
            driver = driver or site / 'wp-content/plugins/sqlite-database-integration'
        if not source or not driver or not prefix:
            raise RuntimeError('Use --project, or provide --sqlite, --driver and --prefix explicitly. No paths or schema types are guessed.')
        output = args.output.expanduser().absolute()
        # Avoid committing private artifacts or placing them under public WordPress roots.
        output = output.resolve()
        if not output.is_relative_to(ROOT / '.cache/migrations'):
            raise RuntimeError('Use a new private output directory under this workspace\'s .cache/migrations/.')
        export(source.expanduser().resolve(), driver.expanduser().resolve(), output, prefix)
        return 0
    except (RuntimeError, OSError, ValueError, sqlite3.Error, subprocess.SubprocessError) as error:
        # Do not echo raw SQLite/driver errors, which can contain private values.
        print('Migration stopped: ' + (str(error) if isinstance(error, RuntimeError) else 'file/database/tool operation failed; source left unchanged.'), file=sys.stderr)
        return 1


if __name__ == '__main__':
    sys.exit(main())
