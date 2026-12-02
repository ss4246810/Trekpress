<?php
/** Router for the isolated PHP development server, including pretty permalinks. */
$root = realpath(getenv('TREKPRESS_WORDPRESS_PATH') ?: '');
if (!$root || !is_file($root . '/wp-load.php')) {
    http_response_code(500);
    exit('Run the managed local setup first.');
}
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$file = realpath($root . $path);
if (preg_match('~(?:^|/)(?:\.|wp-config\.php|debug\.log)~', $path)) {
    http_response_code(404);
    exit;
}
if ($file && strpos($file, $root . DIRECTORY_SEPARATOR) === 0
    && (is_file($file) || (is_dir($file) && is_file($file . '/index.php')))) {
    return false;
}
require $root . '/index.php';
