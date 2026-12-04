<?php
/** Read MySQL DDL from the SQLite integration, on an isolated snapshot only. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
try {
    $input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    require $input['driver'] . '/wp-includes/database/load.php';
    if (!defined('SQLITE_DRIVER_VERSION') || !preg_match('/^3\./', SQLITE_DRIVER_VERSION)) {
        throw new RuntimeException('Only the Integration 3.x driver is supported.');
    }
    $connection = new WP_SQLite_Connection(['path' => $input['snapshot']]);
    $driver = new WP_SQLite_Driver($connection, $input['schema']);
    $tables = [];
    foreach ($input['tables'] as $name) {
        $quoted = '`' . str_replace('`', '``', $name) . '`';
        $create = $driver->query('SHOW CREATE TABLE ' . $quoted, PDO::FETCH_NUM);
        $tables[$name] = [
            'create' => $create[0][1],
            'columns' => $driver->query('SHOW FULL COLUMNS FROM ' . $quoted, PDO::FETCH_ASSOC),
            'indexes' => $driver->query('SHOW INDEX FROM ' . $quoted, PDO::FETCH_ASSOC),
        ];
    }
    echo json_encode(['tables' => $tables, 'driver_version' => SQLITE_DRIVER_VERSION, 'php_version' => PHP_VERSION], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    // Driver diagnostics may include database values. Keep them out of terminal output.
    fwrite(STDERR, "SQLite schema extraction failed; check supported integration/version and snapshot. No source database was modified.\n");
    exit(1);
}
