<?php
/** Claim only an empty dedicated database, or resume this managed preview. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
try {
    $settings = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $host = $settings['host'];
    $port = 3306;
    $socket = null;
    // Match WordPress's common hostname:port and localhost:/socket forms.
    if (preg_match('/^(.+?):(\/.*)$/', $host, $matches)) {
        $host = $matches[1];
        $socket = $matches[2];
    } elseif (preg_match('/^(\[[^\]]+\]|[^:]+):(\d+)$/', $host, $matches)) {
        $host = trim($matches[1], '[]');
        $port = (int) $matches[2];
    }
    $connection = mysqli_init();
    $connection->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    $connection->real_connect($host, $settings['user'], $settings['password'], null, $port, $socket);
    try {
        $connection->select_db($settings['name']);
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1049 || empty($settings['create_database']) || !preg_match('/^[A-Za-z0-9_]{1,64}$/', $settings['name'])) {
            throw $error;
        }
        $connection->query('CREATE DATABASE IF NOT EXISTS `' . $settings['name'] . '` CHARACTER SET utf8mb4');
        $connection->select_db($settings['name']);
    }
    $tables = $connection->query('SHOW TABLES')->fetch_all(MYSQLI_NUM);
    $names = array_column($tables, 0);
    if (!$names) {
        $connection->query('CREATE TABLE trekpress_local_owner (id INT PRIMARY KEY, token VARCHAR(128) NOT NULL)');
        $statement = $connection->prepare('INSERT INTO trekpress_local_owner (id, token) VALUES (1, ?)');
        $statement->bind_param('s', $settings['owner']);
        $statement->execute();
    } else {
        if (!in_array('trekpress_local_owner', $names, true)) {
            throw new RuntimeException('Database contains unrelated tables. Use a dedicated empty database.');
        }
        $row = $connection->query('SELECT token FROM trekpress_local_owner WHERE id = 1')->fetch_assoc();
        if (!$row || !hash_equals($settings['owner'], $row['token'])) {
            throw new RuntimeException('Database belongs to another project.');
        }
    }
    $connection->close();
} catch (Throwable $error) {
    // Never echo driver errors: they can expose credentials and connection details.
    fwrite(STDERR, 'MySQL connection/ownership check failed. Verify access to a dedicated empty database or this preview\'s original database. Existing tables were not removed.' . PHP_EOL);
    exit(1);
}
