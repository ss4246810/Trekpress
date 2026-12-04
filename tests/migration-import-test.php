<?php
/** Import ONLY into an explicitly designated empty integration-test database. */
if (PHP_SAPI !== 'cli' || getenv('TREKPRESS_MIGRATION_TESTS') !== '1') { exit(1); }
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$name = getenv('TREKPRESS_MIGRATION_DB_NAME');
if (!preg_match('/^[a-z0-9_]+_migration_test$/', $name)) {
    throw new RuntimeException('Requires a dedicated *_migration_test database.');
}
$host = getenv('TREKPRESS_MIGRATION_DB_HOST') ?: '127.0.0.1';
$port = 3306; $socket = null;
if (preg_match('/^(.+?):(\/.*)$/', $host, $m)) { $host = $m[1]; $socket = $m[2]; }
elseif (preg_match('/^([^:]+):(\d+)$/', $host, $m)) { $host = $m[1]; $port = (int) $m[2]; }
$db = new mysqli($host, getenv('TREKPRESS_MIGRATION_DB_USER'), getenv('TREKPRESS_MIGRATION_DB_PASSWORD'), $name, $port, $socket);
$db->set_charset('utf8mb4');
try {
    if ($input['action'] === 'import') {
        if ($db->query('SHOW TABLES')->num_rows) { throw new RuntimeException('Test target must be empty.'); }
        $db->multi_query(file_get_contents($input['sql']));
        do {
            $result = $db->store_result();
            if ($result) { $result->free(); }
            if (!$db->more_results()) { break; }
        } while ($db->next_result());
    } elseif ($input['action'] === 'mutate') {
        $db->query("UPDATE wp_options SET option_value='Intentional verification failure' WHERE option_id=1");
    } else { throw new RuntimeException('Unsupported test action.'); }
} catch (Throwable $error) {
    fwrite(STDERR, "Isolated migration fixture import/mutation failed. No SQL values printed.\n");
    exit(1);
}
