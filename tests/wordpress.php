<?php
/** Run with WP-CLI eval-file against a disposable local WordPress installation. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || getenv('TREKPRESS_TESTS') !== '1') {
    throw new RuntimeException('Requires WP-CLI, WP_ENVIRONMENT_TYPE=local and TREKPRESS_TESTS=1.');
}
function trekpress_verify($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
}
$created = array();
$created_users = array();
$original_user = get_current_user_id();
try {
    foreach (array('trek', 'destination', 'departure', 'testimonial', 'trek_faq', 'trek_booking') as $type) {
        trekpress_verify(post_type_exists($type), 'Missing type: ' . $type);
    }
    trekpress_verify(!get_post_type_object('trek_booking')->public, 'Bookings must be nonpublic.');
    trekpress_verify(!get_post_type_object('trek_booking')->show_in_rest, 'Bookings must be absent from REST.');
    $booking = wp_insert_post(array('post_type' => 'trek_booking', 'post_status' => 'publish', 'post_title' => 'Synthetic privacy fixture'), true);
    trekpress_verify(!is_wp_error($booking), 'Could not create booking fixture.');
    $created[] = $booking;
    $mail = array();
    $capture_mail = function ($result, $args) use (&$mail) { $mail[] = $args; return false; };
    add_filter('pre_wp_mail', $capture_mail, 10, 2);
    try {
        $notify = new ReflectionMethod('Trekking_Booking_Handler', 'send_notifications');
        $notify->setAccessible(true);
        $notify->invoke(null, $booking, 0, 0, 'Synthetic Lead', 'lead@example.test', '', '', 1,
            '<script>alert("unsafe")</script>', array('price_per_person' => 10, 'total_price' => 10),
            array(array('full_name' => 'Lead', 'passport_number' => 'SECRET12345')));
    } finally {
        remove_filter('pre_wp_mail', $capture_mail, 10);
    }
    trekpress_verify(count($mail) === 2, 'Both notification attempts required.');
    trekpress_verify($mail[0]['to'] === get_option('admin_email') && $mail[1]['to'] === 'lead@example.test', 'Wrong notification recipients.');
    foreach ($mail as $notification) {
        trekpress_verify(strpos($notification['message'], '<!doctype html>') !== false, 'Missing HTML layout.');
        trekpress_verify(strpos($notification['message'], esc_html(get_bloginfo('name'))) !== false, 'Missing saved site branding.');
        trekpress_verify(strpos($notification['message'], 'SECRET12345') === false, 'Passport in email.');
        trekpress_verify(strpos($notification['message'], '<script>') === false, 'Unescaped message in email.');
        trekpress_verify(in_array('Content-Type: text/html; charset=UTF-8', $notification['headers'], true), 'Missing HTML content type.');
    }
    trekpress_verify(get_post_meta($booking, 'booking_admin_mail_accepted', true) === '0', 'Mail failure not recorded.');
    trekpress_verify(get_post_meta($booking, 'booking_client_mail_accepted', true) === '0', 'Client mail failure not recorded.');
    // Real WordPress capability mapping, including an author who owns the record.
    foreach (array('administrator', 'editor', 'author', 'subscriber', 'trek_manager') as $role) {
        $user = wp_insert_user(array('user_login' => 'tp_privacy_' . wp_generate_password(12, false), 'user_pass' => wp_generate_password(), 'role' => $role));
        trekpress_verify(!is_wp_error($user), 'Could not create role fixture.');
        $created_users[] = $user;
        wp_update_post(array('ID' => $booking, 'post_author' => $user));
        wp_set_current_user($user);
        $allowed = $role === 'administrator';
        foreach (array('read_post', 'edit_post', 'delete_post') as $cap) {
            trekpress_verify(current_user_can($cap, $booking) === $allowed, $role . ' booking access incorrect: ' . $cap);
        }
        trekpress_verify(current_user_can('edit_trek_bookings') === $allowed, $role . ' booking list access incorrect.');
    }
    wp_set_current_user(0);
    trekpress_verify(!current_user_can('read_post', $booking), 'Anonymous booking access allowed.');
    wp_set_current_user($original_user);
    $trek = wp_insert_post(array('post_type' => 'trek', 'post_status' => 'publish', 'post_title' => 'TrekPress integration fixture'), true);
    trekpress_verify(!is_wp_error($trek) && $trek > 0, 'Could not create fixture.');
    $created[] = $trek;
    update_post_meta($trek, 'trek_display_order', 0);
    update_post_meta($trek, 'trek_duration', 12);
    update_post_meta($trek, 'trek_price', '1200.50');
    update_post_meta($trek, 'trek_itinerary', array(array('day' => 1, 'title' => 'Fixture first day', 'description' => 'Synthetic itinerary.')));
    trekpress_verify(strpos(trekking_get_trek_duration($trek), '12') !== false, 'Duration helper failed.');
    trekpress_verify(count(trekking_get_itinerary($trek)) === 1, 'Itinerary helper failed.');
    trekpress_verify(trekking_get_trek_price($trek, false) === 1200.5, 'Price helper failed.');
    $card = do_shortcode('[trek_card id="' . $trek . '"]');
    trekpress_verify(strpos($card, 'TrekPress integration fixture') !== false, 'Card shortcode failed.');
    trekpress_verify(strpos($card, 'placeholder.svg') !== false, 'Missing image fallback failed.');
    $list = do_shortcode('[trek_list limit="6"]');
    trekpress_verify(strpos($list, 'TrekPress integration fixture') !== false, 'List shortcode failed.');
    $form = do_shortcode('[trek_booking_form trek_id="' . $trek . '"]');
    trekpress_verify(strpos($form, 'trekking-booking-ajax-form') !== false, 'Booking shortcode failed.');
    $home = get_option('page_on_front');
    $blog = get_option('page_for_posts');
    Trekking_Trek_Pages::create_core_pages();
    trekpress_verify(get_option('page_on_front') === $home && get_option('page_for_posts') === $blog, 'Repeated activation changed Reading assignments.');
    trekpress_verify(Trekking_Template_Loader::find_template('single-trek.php') === get_template_directory() . '/single-trek.php', 'Theme override was ignored.');
    WP_CLI::success('WordPress post types, booking privacy flags, metadata, template tags, list/card/form shortcodes and activation idempotence passed.');
} finally {
    wp_set_current_user($original_user);
    foreach ($created as $id) { wp_delete_post($id, true); }
    require_once ABSPATH . 'wp-admin/includes/user.php';
    foreach ($created_users as $id) { wp_delete_user($id); }
}
