<?php
/** Synthetic schema/data fixture; never loads a client WordPress installation. */
if (PHP_SAPI !== 'cli') { exit(1); }
$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
require $input['driver'] . '/wp-includes/database/load.php';
$connection = new WP_SQLite_Connection(['path' => $input['path']]);
$driver = new WP_SQLite_Driver($connection, 'sqlite_database');
$driver->query("CREATE TABLE wp_posts (ID bigint unsigned NOT NULL AUTO_INCREMENT, post_title text NOT NULL, PRIMARY KEY (ID)) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$driver->query("CREATE TABLE wp_options (option_id bigint unsigned NOT NULL AUTO_INCREMENT, option_name varchar(191) NOT NULL, option_value longtext NOT NULL, PRIMARY KEY (option_id), UNIQUE KEY option_name (option_name)) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$driver->query("CREATE TABLE wp_plugin (id bigint unsigned NOT NULL AUTO_INCREMENT, post_id bigint unsigned NOT NULL, payload longblob, amount decimal(12,2), ratio double, single_value float, note text, PRIMARY KEY(id), KEY post_id(post_id)) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo = $connection->get_pdo();
$pdo->exec("INSERT INTO wp_posts VALUES (0,'Zero ID'),(17,'Synthetic trek'),(500,'Deleted sequence fixture')");
$pdo->exec('DELETE FROM wp_posts WHERE ID=500');
$statement = $pdo->prepare('INSERT INTO wp_options VALUES (1,?,?)');
$statement->execute(['section_ids', serialize(['title' => 'Héllo 🏔', 'ids' => [17, 0]])]);
$statement = $pdo->prepare('INSERT INTO wp_plugin VALUES (1,17,?,?,?,?,?)');
// A blob and text containing NUL, SQL punctuation, Unicode and backslashes.
$statement->bindValue(1, "\x00\xff\x27\x5c", PDO::PARAM_LOB);
$statement->bindValue(2, '123.45');
$statement->bindValue(3, 1.25);
$statement->bindValue(4, 1.234567);
$statement->bindValue(5, "Héllo 🏔\nquote ' slash \\ NUL\x00");
$statement->execute();
$pdo->exec("INSERT INTO wp_plugin VALUES (2,0,NULL,0,NULL,NULL,NULL),(3,17,X'',0,0,0,'')");
