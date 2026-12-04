<?php
/** Stream a read-only target comparison without loading WordPress or plugins. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
function migration_emit(array $record): void {
    echo json_encode($record, JSON_THROW_ON_ERROR) . "\n";
}
try {
    $input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    foreach (['NAME', 'USER', 'PASSWORD'] as $key) {
        if (getenv('TREKPRESS_MIGRATION_DB_' . $key) === false) {
            throw new RuntimeException('Missing private environment setting.');
        }
    }
    $host = getenv('TREKPRESS_MIGRATION_DB_HOST') ?: 'localhost';
    $port = 3306;
    $socket = null;
    if (preg_match('/^(.+?):(\/.*)$/', $host, $matches)) {
        $host = $matches[1]; $socket = $matches[2];
    } elseif (preg_match('/^(\[[^\]]+\]|[^:]+):(\d+)$/', $host, $matches)) {
        $host = trim($matches[1], '[]'); $port = (int) $matches[2];
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = mysqli_init();
    $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    $db->real_connect($host, getenv('TREKPRESS_MIGRATION_DB_USER'), getenv('TREKPRESS_MIGRATION_DB_PASSWORD'), getenv('TREKPRESS_MIGRATION_DB_NAME'), $port, $socket);
    $db->set_charset('utf8mb4');
    $db->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $db->query('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
    $actual = array_column($db->query('SHOW FULL TABLES')->fetch_all(MYSQLI_NUM), 0);
    $expected = array_keys($input['tables']);
    sort($actual); sort($expected);
    if ($actual !== $expected) { throw new RuntimeException('Target table set differs.'); }
    foreach ($input['tables'] as $name => $columns) {
        $quoted = '`' . str_replace('`', '``', $name) . '`';
        $statement = $db->prepare('SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
        $statement->bind_param('s', $name);
        $statement->execute();
        $statement->bind_result($next);
        $statement->fetch();
        $statement->close();
        migration_emit(['table' => $name,
            'next_id' => $next,
            'columns' => $db->query('SHOW FULL COLUMNS FROM ' . $quoted)->fetch_all(MYSQLI_ASSOC),
            'indexes' => $db->query('SHOW INDEX FROM ' . $quoted)->fetch_all(MYSQLI_ASSOC)]);
        $floats = $input['floats'][$name] ?? [];
        $fields = array_map(static function ($column) use ($floats) {
            $quoted = '`' . str_replace('`', '``', $column) . '`';
            // FLOAT's ordinary textual output can round before comparison.
            return in_array($column, $floats, true) ? 'CAST(' . $quoted . ' AS DOUBLE)' : $quoted;
        }, $columns);
        $result = $db->query('SELECT ' . implode(',', $fields) . ' FROM ' . $quoted, MYSQLI_USE_RESULT);
        while ($row = $result->fetch_row()) {
            migration_emit(['row' => array_map(static fn($value) => $value === null ? null : base64_encode((string) $value), $row)]);
        }
        $result->free();
        migration_emit(['end' => $name]);
    }
    $db->rollback();
    migration_emit(['complete' => true, 'server' => $db->server_info]);
} catch (Throwable $error) {
    fwrite(STDERR, "MySQL verification failed: check private connection settings, exact target table set and schema. No target data was written.\n");
    exit(1);
}
