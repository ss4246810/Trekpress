<?php
/** Boundary regressions for pending booking requests; no WordPress or mail server needed. */
define('ABSPATH', __DIR__);
class Booking_Response extends RuntimeException {
    public $success;
    public $data;
    public function __construct($success, $data) { parent::__construct($data['message'] ?? 'response'); $this->success = $success; $this->data = $data; }
}
class WP_Error {}
function wp_send_json_error($data) { throw new Booking_Response(false, $data); }
function wp_send_json_success($data) { throw new Booking_Response(true, $data); }
function check_ajax_referer($action, $key) { if (($_POST[$key] ?? '') !== 'valid-test-nonce') { wp_send_json_error(array('message' => 'Invalid nonce')); } }
function wp_unslash($value) { return $value; }
function absint($value) { return abs((int) $value); }
function sanitize_text_field($value) { return trim(strip_tags((string) $value)); }
function sanitize_textarea_field($value) { return sanitize_text_field($value); }
function sanitize_email($value) { return filter_var($value, FILTER_SANITIZE_EMAIL); }
function sanitize_key($value) { return strtolower(sanitize_text_field($value)); }
function current_time($format) { return '2030-01-01'; }
function get_post_type($id) { global $posts; return $posts[$id]['type'] ?? false; }
function get_post_status($id) { global $posts; return $posts[$id]['status'] ?? false; }
function get_post_meta($id, $key, $single = true) { global $meta; return $meta[$id][$key] ?? ''; }
function get_the_title($id) { return 'Synthetic fixture'; }
function get_option($key) { return $key === 'admin_email' ? 'staff@example.test' : 'Y-m-d'; }
function date_i18n($format, $time) { return date($format, $time); }
function number_format_i18n($value, $places = 0) { return number_format($value, $places, '.', ','); }
function trekking_get_upcoming_departures($id) { return array(); }
function wp_insert_post($data, $return_error = false) {
    global $writes, $fail_insert;
    if (!$return_error) { throw new RuntimeException('Insert must request WP_Error on failure.'); }
    if ($fail_insert) { return new WP_Error(); }
    $writes[] = $data;
    return 100;
}
function is_wp_error($value) { return $value instanceof WP_Error; }
function update_post_meta($id, $key, $value) { global $stored; $stored[$key] = $value; }
function wp_mail($to, $subject, $body) { global $sent_mail; $sent_mail[] = $body; return true; }
function admin_url($path) { return 'http://localhost/' . $path; }
function wp_hash($value) { return hash('sha256', $value); }
function wp_json_encode($value) { return json_encode($value); }
function add_option($key, $value, $deprecated = '', $autoload = false) {
    global $guards;
    if (isset($guards[$key])) { return false; }
    $guards[$key] = $value;
    return true;
}
function delete_option($key) { global $guards; unset($guards[$key]); }
function wp_schedule_single_event($time, $hook, $args) { global $schedule_fails; return !$schedule_fails; }
function wp_clear_scheduled_hook($hook, $args) {}
require __DIR__ . '/../wp-content/plugins/trekking-platform-core/includes/class-trek-booking.php';
$posts = array(1 => array('type' => 'trek', 'status' => 'publish'), 2 => array('type' => 'trek', 'status' => 'draft'), 3 => array('type' => 'departure', 'status' => 'publish'));
$meta = array(1 => array('trek_price' => '1200'), 3 => array('trekking_trek_id' => 1, 'departure_status' => 'available', 'departure_start_date' => '2030-01-10', 'departure_price' => '1150'));
$valid = array('security' => 'valid-test-nonce', 'trek_id' => '1', 'departure_id' => '', 'travelers' => '1', 'name' => 'Synthetic Lead', 'email' => 'lead@example.test', 'phone' => '9800000000', 'traveler_details' => array(array('full_name' => 'Synthetic Lead')));
$writes = array(); $stored = array(); $fail_insert = false; $checks = 0;
function submit_case($changes, $expected, $reset_guard = true) {
    global $valid, $writes, $checks, $guards;
    if ($reset_guard) { $guards = array(); }
    $_POST = array_replace($valid, $changes);
    $before = count($writes);
    try { Trekking_Booking_Handler::handle_booking_submission(); } catch (Booking_Response $response) {
        if ($response->success !== $expected || (!$expected && count($writes) !== $before)) {
            throw new RuntimeException('Unexpected booking response or write: ' . $response->getMessage());
        }
        $checks++;
        return $response;
    }
    throw new RuntimeException('Missing booking response.');
}
submit_case(array(), true);
if ($stored['booking_status'] !== 'pending' || $stored['booking_total_price'] !== 1200.0) { throw new RuntimeException('Wrong pending snapshot.'); }
submit_case(array('travelers' => '2', 'departure_id' => '3', 'traveler_details' => array(array('full_name' => 'Lead'), array('full_name' => 'Companion'))), true);
if (count($stored['booking_traveler_details']) !== 2 || $stored['booking_total_price'] !== 2300.0) { throw new RuntimeException('Group request snapshot failed.'); }
foreach (array('0', '-1', '26', '1.5', array('1')) as $count) { submit_case(array('travelers' => $count), false); }
submit_case(array('security' => 'expired'), false);
submit_case(array('trek_id' => '2'), false);
submit_case(array('trek_id' => array('1')), false);
submit_case(array('name' => array('invalid')), false);
submit_case(array('email' => 'invalid'), false);
submit_case(array('date' => '2030-02-30'), false);
submit_case(array('date' => '2029-12-31'), false);
submit_case(array('traveler_details' => array()), false);
submit_case(array('traveler_details' => array(array('full_name' => array('bad')))), false);
submit_case(array('departure_id' => '999'), false);
$meta[3]['departure_status'] = 'full'; submit_case(array('departure_id' => '3'), false);
$meta[3]['departure_status'] = 'available'; $meta[3]['trekking_trek_id'] = 2; submit_case(array('departure_id' => '3'), false);
$meta[3]['trekking_trek_id'] = 1; $meta[3]['departure_start_date'] = '2029-01-01'; submit_case(array('departure_id' => '3'), false);
$fail_insert = true; submit_case(array(), false); $fail_insert = false;
foreach (array(array('trek_id' => '2'), array('trek_id' => array('1')), array('trek_id' => '1', 'travelers' => '-1')) as $query) {
    $_GET = $query;
    try { Trekking_Booking_Handler::ajax_get_pricing_details(); } catch (Booking_Response $response) {
        if ($response->success) { throw new RuntimeException('Invalid public pricing request accepted.'); }
        $checks++;
    }
}
echo "$checks booking request/pricing cases passed, including groups, malformed fields, private treks, invalid departures and insert failure.\n";

// Exercise both notification branches without sending any real mail.
foreach (array(false, true) as $html) {
    if ($html) {
        function trekking_render_email_template($data) { return json_encode($data); }
        function is_email($email) { return true; }
        function get_bloginfo($field) { return 'Synthetic operator'; }
        function home_url($path) { return 'http://localhost' . $path; }
    }
    $sent_mail = array();
    submit_case(array('traveler_details' => array(array('full_name' => 'Synthetic Lead', 'passport_number' => 'SECRET12345'))), true);
    if (count($sent_mail) !== 2 || strpos(implode('\n', $sent_mail), 'SECRET12345') !== false) {
        throw new RuntimeException('Passport leaked into booking notifications or notifications missing.');
    }
    if ($stored['booking_traveler_details'][0]['passport_number'] !== 'SECRET12345') {
        throw new RuntimeException('Existing traveler data contract changed.');
    }
    if ($html && ($stored['booking_admin_mail_accepted'] !== '1' || $stored['booking_client_mail_accepted'] !== '1')) {
        throw new RuntimeException('Successful HTML notification attempts not recorded.');
    }
}
echo "HTML and plain-text notification privacy cases passed.\n";
submit_case(array('booking_website' => 'spam.example'), false);
submit_case(array(), true);
$mail_before = count($sent_mail);
submit_case(array(), false, false);
if (count($sent_mail) !== $mail_before) { throw new RuntimeException('Duplicate sent email.'); }
$schedule_fails = true;
submit_case(array(), false);
$schedule_fails = false;
submit_case(array(), true, false);
$fail_insert = true;
submit_case(array(), false);
$fail_insert = false;
submit_case(array(), true, false);
echo "Honeypot, duplicate suppression, scheduler failure and failed-insert retry cases passed.\n";
