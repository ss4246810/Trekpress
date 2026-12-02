<?php
/** Idempotent local page/menu setup; invoked only by the managed bootstrap. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || getenv('TREKPRESS_SETUP_LOCAL') !== '1') {
    throw new RuntimeException('This setup is restricted to the managed local preview.');
}
$booking = get_page_by_path('booking');
if ($booking && trim($booking->post_content) === '') {
    wp_update_post(array('ID' => $booking->ID, 'post_content' => '[trek_booking_form]'));
}
$home = get_post((int) get_option('page_on_front'));
if ($home && trim($home->post_content) === '') {
    wp_update_post(array('ID' => $home->ID, 'post_content' => 'Your trekking website is ready for its design and operator-supplied content.'));
}
$locations = get_theme_mod('nav_menu_locations', array());
if (empty($locations['primary'])) {
    $menu = wp_get_nav_menu_object('TrekPress Local');
    $menu_id = $menu ? $menu->term_id : wp_create_nav_menu('TrekPress Local');
    if (is_wp_error($menu_id)) { throw new RuntimeException($menu_id->get_error_message()); }
    if (!wp_get_nav_menu_items($menu_id)) {
        foreach (array('Home' => home_url('/'), 'Treks' => get_post_type_archive_link('trek'), 'Destinations' => get_post_type_archive_link('destination'), 'Booking' => $booking ? get_permalink($booking) : '') as $label => $url) {
            if ($url) {
                wp_update_nav_menu_item($menu_id, 0, array('menu-item-title' => $label, 'menu-item-url' => $url, 'menu-item-status' => 'publish', 'menu-item-type' => 'custom'));
            }
        }
    }
    $locations['primary'] = $menu_id;
    if (empty($locations['footer'])) { $locations['footer'] = $menu_id; }
    set_theme_mod('nav_menu_locations', $locations);
}
if (getenv('TREKPRESS_DEMO') === '1') {
    $existing = get_posts(array('post_type' => 'trek', 'post_status' => 'any', 'meta_key' => '_trekpress_local_seed', 'meta_value' => '1', 'posts_per_page' => 1));
    if (!$existing) {
        $id = wp_insert_post(array('post_type' => 'trek', 'post_status' => 'publish', 'post_title' => 'Demo trek — sample data', 'post_content' => 'Local preview only. Replace this synthetic trek with operator-approved content before publishing.'), true);
        if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
        update_post_meta($id, '_trekpress_local_seed', '1');
        update_post_meta($id, 'trek_display_order', 0);
        update_post_meta($id, 'trek_duration', 3);
        update_post_meta($id, 'trek_price', '100');
        update_post_meta($id, 'trek_itinerary', array(array('day' => 1, 'title' => 'Sample itinerary day', 'description' => 'Replace with your actual itinerary.')));
    }
}
update_option('blog_public', '0');
update_option('permalink_structure', '/%postname%/');
flush_rewrite_rules(false);
WP_CLI::success('Local pages, navigation and booking form configured. Existing page content retained.');
