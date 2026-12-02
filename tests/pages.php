<?php
/** Regression: activation must preserve existing front/posts page assignments. */
define('ABSPATH', __DIR__);
$options = array('page_on_front' => 41, 'page_for_posts' => 42, 'show_on_front' => 'page');
$pages = array();
function get_option($key) { global $options; return $options[$key] ?? false; }
function update_option($key, $value) { global $options; $options[$key] = $value; }
function get_page_by_path($slug) { global $pages; return $pages[$slug] ?? null; }
function wp_insert_post($post, $return_error = false) {
    global $pages;
    $id = count($pages) + 100;
    $pages[$post['post_name']] = (object) array('ID' => $id);
    return $id;
}
function is_wp_error($value) { return false; }
require __DIR__ . '/../wp-content/plugins/trekking-platform-core/includes/class-trek-pages.php';
Trekking_Trek_Pages::create_core_pages();
if ($options['page_on_front'] !== 41 || $options['page_for_posts'] !== 42) {
    throw new RuntimeException('Activation changed existing page assignments.');
}
$options = array();
Trekking_Trek_Pages::create_core_pages();
if ($options['page_on_front'] !== $pages['home']->ID || $options['page_for_posts'] !== $pages['blog']->ID) {
    throw new RuntimeException('Fresh site was not configured.');
}
$count = count($pages);
Trekking_Trek_Pages::create_core_pages();
if (count($pages) !== $count) { throw new RuntimeException('Repeated activation duplicated pages.'); }
echo "Existing homepage preserved, fresh defaults and repeated activation passed.\n";
