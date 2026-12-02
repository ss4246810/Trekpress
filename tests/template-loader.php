<?php
/** Dependency-free regression test for child/parent/plugin precedence. */
define('ABSPATH', __DIR__);
$root = sys_get_temp_dir() . '/trekpress-templates-' . bin2hex(random_bytes(6));
define('TREKKING_PATH', $root . '/plugin/');
function get_stylesheet_directory() { global $root; return $root . '/child'; }
function get_template_directory() { global $root; return $root . '/parent'; }
require __DIR__ . '/../wp-content/plugins/trekking-platform-core/includes/class-trekking-template-loader.php';
function expect_template($expected, $name = 'single-trek.php') {
    $actual = Trekking_Template_Loader::find_template($name);
    if ($actual !== $expected) {
        throw new RuntimeException('Expected ' . var_export($expected, true) . ', received ' . var_export($actual, true));
    }
}
$files = array();
try {
    foreach (array('child/trek-templates', 'parent/trek-templates', 'plugin/templates') as $directory) {
        mkdir($root . '/' . $directory, 0777, true);
    }
    expect_template(false);
    foreach (array('plugin/templates', 'parent', 'parent/trek-templates', 'child', 'child/trek-templates') as $directory) {
        $file = $root . '/' . $directory . '/single-trek.php';
        file_put_contents($file, '<?php');
        $files[] = $file;
        expect_template($file);
    }
    $file = $root . '/child/trek-templates/booking-form-template.php';
    file_put_contents($file, '<?php');
    $files[] = $file;
    expect_template($file, 'booking-form-template.php');
    expect_template(false, '../wp-config.php');
    echo "Template fallback, parent overrides, child precedence, booking overrides and path allowlist passed.\n";
} finally {
    foreach ($files as $file) { unlink($file); }
    foreach (array('child/trek-templates', 'parent/trek-templates', 'plugin/templates', 'child', 'parent', 'plugin', '') as $directory) {
        rmdir($root . '/' . $directory);
    }
}
