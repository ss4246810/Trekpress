<?php

if (!defined('ABSPATH')) {
    exit;
}

class Trekking_Booking_Handler
{
    public static function register()
    {
        add_action('wp_ajax_trekking_submit_booking', array(__CLASS__, 'handle_booking_submission'));
        add_action('wp_ajax_nopriv_trekking_submit_booking', array(__CLASS__, 'handle_booking_submission'));
        add_action('wp_ajax_trekking_get_pricing_details', array(__CLASS__, 'ajax_get_pricing_details'));
        add_action('wp_ajax_nopriv_trekking_get_pricing_details', array(__CLASS__, 'ajax_get_pricing_details'));
        add_action('trekking_expire_booking_guard', 'delete_option');
    }

    public static function ajax_get_pricing_details()
    {
        self::validate_request_shape($_GET);
        $trek_id = self::request_integer($_GET, 'trek_id', 0, 1);
        $departure_id = self::request_integer($_GET, 'departure_id', 0, 0);
        $travelers = self::request_integer($_GET, 'travelers', 1, 1, 25);
        self::validate_selection($trek_id, $departure_id);

        $pricing = self::calculate_booking_pricing($trek_id, $departure_id, $travelers);

        $departures = array();
        $deps = trekking_get_upcoming_departures($trek_id);
        foreach ($deps as $dep) {
            $start_date_formatted = date_i18n(get_option('date_format'), strtotime($dep['start_date']));
            $departures[] = array(
                'id' => $dep['id'],
                'start_date' => $dep['start_date'],
                'label' => $start_date_formatted . ' (' . ucfirst($dep['status']) . ')',
                'price' => (float) get_post_meta($dep['id'], 'departure_price', true),
            );
        }

        $group_pricing = self::get_group_pricing_rows($trek_id);

        wp_send_json_success(array(
            'base_price' => (float) get_post_meta($trek_id, 'trek_price', true),
            'pricing' => $pricing,
            'departures' => $departures,
            'group_pricing' => $group_pricing,
        ));
    }

    public static function handle_booking_submission()
    {
        self::validate_request_shape($_POST);
        check_ajax_referer('trekking_booking_nonce', 'security');
        if (!empty($_POST['booking_website'])) {
            wp_send_json_error(array('message' => 'Unable to accept this request.'));
        }

        $trek_id = self::request_integer($_POST, 'trek_id', 0, 1);
        $departure_id = self::request_integer($_POST, 'departure_id', 0, 0);
        $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $phone = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
        $date = isset($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';
        $travelers = self::request_integer($_POST, 'travelers', 1, 1, 25);
        $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
        $traveler_details_raw = isset($_POST['traveler_details']) && is_array($_POST['traveler_details']) ? wp_unslash($_POST['traveler_details']) : array();

        self::validate_selection($trek_id, $departure_id);

        if ($name === '') {
            wp_send_json_error(array('message' => 'Please enter your full name.'));
        }

        if ($email === '') {
            wp_send_json_error(array('message' => 'Please enter your email address.'));
        }

        if (!preg_match('/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', $email)) {
            wp_send_json_error(array('message' => 'Please enter a valid email address in the format name@example.com.'));
        }

        if ($phone !== '') {
            if (!preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
                wp_send_json_error(array('message' => 'Please enter a valid phone number using 7 to 15 digits, with an optional leading +.'));
            }
        }

        if ($date !== '') {
            $date_object = DateTime::createFromFormat('Y-m-d', $date);
            $today = current_time('Y-m-d');
            if (!$date_object || $date_object->format('Y-m-d') !== $date) {
                wp_send_json_error(array('message' => 'Please select a valid travel date.'));
            }
            if ($date < $today) {
                wp_send_json_error(array('message' => 'Please select today or a future travel date.'));
            }
        }

        $traveler_details = self::sanitize_traveler_details($traveler_details_raw, $travelers);
        if (count($traveler_details) !== $travelers) {
            wp_send_json_error(array('message' => 'Please add the full name for each traveler.'));
        }

        $pricing = self::calculate_booking_pricing($trek_id, $departure_id, $travelers);
        $price_per_person = isset($pricing['price_per_person']) ? (float) $pricing['price_per_person'] : 0.0;
        $total_price = isset($pricing['total_price']) ? (float) $pricing['total_price'] : 0.0;
        $price_source = isset($pricing['source']) ? (string) $pricing['source'] : 'request';
        $price_source_label = isset($pricing['source_label']) ? (string) $pricing['source_label'] : 'Price on request';

        $trek_title = get_the_title($trek_id);
        $booking_title = sprintf('Booking: %s by %s', $trek_title, $name);

        // Database uniqueness protects simultaneous identical submissions. Use a
        // salted hash so the option name contains no contact or passport values.
        // Fixed windows bound suppression even if WP-Cron is delayed.
        $guard = 'trekking_request_' . wp_hash(wp_json_encode(array(
            $trek_id, $departure_id, strtolower($email), $date, $travelers,
            $name, $phone, $message, $traveler_details, (int) floor(time() / 600),
        )));
        if (!add_option($guard, '1', '', false)) {
            wp_send_json_error(array('message' => 'This request was already submitted. Please wait before trying again.'));
        }
        if (!wp_schedule_single_event(time() + 1200, 'trekking_expire_booking_guard', array($guard))) {
            delete_option($guard);
            wp_send_json_error(array('message' => 'Unable to accept the request right now. Please try again later.'));
        }

        $booking_id = wp_insert_post(array(
            'post_type' => 'trek_booking',
            'post_title' => $booking_title,
            'post_content' => $message,
            'post_status' => 'publish',
        ), true);

        if (is_wp_error($booking_id) || $booking_id <= 0) {
            delete_option($guard);
            wp_clear_scheduled_hook('trekking_expire_booking_guard', array($guard));
            wp_send_json_error(array('message' => 'Failed to save booking. Please try again.'));
        }

        update_post_meta($booking_id, 'booking_trek_id', $trek_id);
        update_post_meta($booking_id, 'booking_departure_id', $departure_id);
        update_post_meta($booking_id, 'booking_name', $name);
        update_post_meta($booking_id, 'booking_email', $email);
        update_post_meta($booking_id, 'booking_phone', $phone);
        update_post_meta($booking_id, 'booking_date', $date);
        update_post_meta($booking_id, 'booking_travelers', $travelers);
        update_post_meta($booking_id, 'booking_price_per_person', $price_per_person);
        update_post_meta($booking_id, 'booking_total_price', $total_price);
        update_post_meta($booking_id, 'booking_price_source', $price_source);
        update_post_meta($booking_id, 'booking_status', 'pending');
        update_post_meta($booking_id, 'booking_traveler_details', $traveler_details);

        self::send_notifications($booking_id, $trek_id, $departure_id, $name, $email, $phone, $date, $travelers, $message, $pricing, $traveler_details);

        $price_per_person_label = $price_per_person > 0
            ? 'USD ' . number_format_i18n($price_per_person, floor($price_per_person) === $price_per_person ? 0 : 2)
            : 'Price on request';
        $total_price_label = $total_price > 0
            ? 'USD ' . number_format_i18n($total_price, floor($total_price) === $total_price ? 0 : 2)
            : 'Price on request';

        wp_send_json_success(array(
            'message' => 'Thank you! Your booking request has been sent.',
            'price_per_person' => $price_per_person,
            'total_price' => $total_price,
            'price_source' => $price_source,
            'price_source_label' => $price_source_label,
            'price_per_person_label' => $price_per_person_label,
            'total_price_label' => $total_price_label,
        ));
    }

    private static function validate_request_shape($request)
    {
        foreach (array('trek_id', 'departure_id', 'travelers', 'name', 'email', 'phone', 'date', 'message', 'security') as $key) {
            if (isset($request[$key]) && (!is_scalar($request[$key]) || strlen((string) $request[$key]) > 10000)) {
                wp_send_json_error(array('message' => 'Invalid request field: ' . $key));
            }
        }
        if (isset($request['traveler_details']) && !is_array($request['traveler_details'])) {
            wp_send_json_error(array('message' => 'Invalid traveler details.'));
        }
    }

    private static function request_integer($request, $key, $default, $minimum, $maximum = PHP_INT_MAX)
    {
        if (!isset($request[$key]) || $request[$key] === '' || ($key === 'departure_id' && $request[$key] === 'custom')) {
            return $default;
        }
        $value = filter_var(wp_unslash((string) $request[$key]), FILTER_VALIDATE_INT, array(
            'options' => array('min_range' => $minimum, 'max_range' => $maximum),
        ));
        if ($value === false) {
            wp_send_json_error(array('message' => 'Invalid request field: ' . $key));
        }
        return $value;
    }

    private static function validate_selection($trek_id, $departure_id)
    {
        if ($trek_id <= 0 || get_post_type($trek_id) !== 'trek' || get_post_status($trek_id) !== 'publish') {
            wp_send_json_error(array('message' => 'Please select a published trek.'));
        }
        if ($departure_id <= 0) {
            return;
        }
        $status = get_post_meta($departure_id, 'departure_status', true);
        $date = (string) get_post_meta($departure_id, 'departure_start_date', true);
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        if (get_post_type($departure_id) !== 'departure'
            || get_post_status($departure_id) !== 'publish'
            || (int) get_post_meta($departure_id, 'trekking_trek_id', true) !== $trek_id
            || !in_array($status, array('available', 'limited', 'guaranteed'), true)
            || !$parsed || $parsed->format('Y-m-d') !== $date || $date < current_time('Y-m-d')) {
            wp_send_json_error(array('message' => 'Please select an upcoming available departure for this trek.'));
        }
    }

    private static function send_notifications($booking_id, $trek_id, $departure_id, $name, $email, $phone, $date, $travelers, $message, $pricing, $traveler_details = array())
    {
        $admin_email = get_option('admin_email');
        $trek_title = get_the_title($trek_id);
        $departure_label = '';

        if ((int) $departure_id > 0 && get_post_type((int) $departure_id) === 'departure') {
            $start_raw = (string) get_post_meta((int) $departure_id, 'departure_start_date', true);
            $end_raw = (string) get_post_meta((int) $departure_id, 'departure_end_date', true);
            $start_ts = $start_raw !== '' ? strtotime($start_raw) : false;
            $end_ts = $end_raw !== '' ? strtotime($end_raw) : false;

            if ($start_ts && $end_ts && date_i18n(get_option('date_format'), $start_ts) !== date_i18n(get_option('date_format'), $end_ts)) {
                $departure_label = date_i18n(get_option('date_format'), $start_ts) . ' - ' . date_i18n(get_option('date_format'), $end_ts);
            } elseif ($start_ts) {
                $departure_label = date_i18n(get_option('date_format'), $start_ts);
            } elseif ($end_ts) {
                $departure_label = date_i18n(get_option('date_format'), $end_ts);
            } else {
                $departure_label = (string) get_the_title((int) $departure_id);
            }
        }

        if (function_exists('trekking_render_email_template')) {
            $price_per_person_label = 'Price on request';
            $total_price_label = 'Price on request';
            $source_label = '';

            if (is_array($pricing)) {
                $price_per_person = isset($pricing['price_per_person']) ? (float) $pricing['price_per_person'] : 0.0;
                $total_price = isset($pricing['total_price']) ? (float) $pricing['total_price'] : 0.0;
                $source_label = isset($pricing['source_label']) ? (string) $pricing['source_label'] : '';

                if ($price_per_person > 0) {
                    $price_per_person_label = 'USD ' . number_format_i18n($price_per_person, floor($price_per_person) === $price_per_person ? 0 : 2);
                    $total_price_label = 'USD ' . number_format_i18n($total_price, floor($total_price) === $total_price ? 0 : 2);
                }
            }

            $traveler_lines = array();
            if (!empty($traveler_details)) {
                foreach ($traveler_details as $index => $traveler) {
                    if (!is_array($traveler)) {
                        continue;
                    }

                    $traveler_name = isset($traveler['full_name']) ? (string) $traveler['full_name'] : '';
                    if ($traveler_name === '') {
                        continue;
                    }

                    $parts = array(sprintf('%d. %s', ((int) $index + 1), $traveler_name));
                    $traveler_age = isset($traveler['age']) ? (int) $traveler['age'] : 0;
                    $traveler_gender = isset($traveler['gender']) ? (string) $traveler['gender'] : '';

                    if ($traveler_age > 0) {
                        $parts[] = sprintf('Age: %d', $traveler_age);
                    }
                    if ($traveler_gender !== '') {
                        $parts[] = 'Gender: ' . ucfirst($traveler_gender);
                    }

                    $traveler_lines[] = implode(' | ', $parts);
                }
            }

            $admin_subject = sprintf('New Booking Request: %s', $trek_title);
            $admin_message = trekking_render_email_template(array(
                'preheader' => sprintf('New booking request from %s', $name),
                'eyebrow' => 'New Booking Request',
                'title' => 'Booking Request',
                'intro' => sprintf('A new booking request has been submitted for %s.', $trek_title),
                'details' => array(
                    'Trek' => $trek_title,
                    'Departure' => $departure_label !== '' ? $departure_label : 'Flexible / not selected',
                    'Preferred Date' => $date !== '' ? $date : 'Not provided',
                    'Travelers' => (string) $travelers,
                    'Name' => $name,
                    'Email' => $email,
                    'Phone' => $phone !== '' ? $phone : 'Not provided',
                    'Price Per Person' => $price_per_person_label,
                    'Total Estimate' => $total_price_label,
                    'Price Source' => $source_label !== '' ? $source_label : 'Price on request',
                ),
                'message_label' => 'Traveler Details / Message',
                'message' => trim(implode("\n", $traveler_lines) . ($message !== '' ? "\n\nMessage:\n" . $message : '')),
                'button_label' => 'Manage Booking',
                'button_url' => admin_url('post.php?post=' . $booking_id . '&action=edit'),
                'footer_note' => 'Reply directly to this email to contact the customer.',
            ));

            $admin_headers = array('Content-Type: text/html; charset=UTF-8');
            $admin_headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
            $admin_sent = wp_mail($admin_email, $admin_subject, $admin_message, $admin_headers);
            update_post_meta($booking_id, 'booking_admin_mail_accepted', $admin_sent ? '1' : '0');

            $user_subject = sprintf('Booking Request Received: %s', $trek_title);
            $user_message = trekking_render_email_template(array(
                'preheader' => 'We have received your booking request and will get back to you shortly.',
                'eyebrow' => 'Booking Received',
                'title' => 'Thank You',
                'intro' => sprintf('Hi %s, thank you for your booking request for %s. Our team has received your details and will get back to you shortly.', $name, $trek_title),
                'details' => array(
                    'Trek' => $trek_title,
                    'Departure' => $departure_label !== '' ? $departure_label : 'Flexible / not selected',
                    'Preferred Date' => $date !== '' ? $date : 'Not provided',
                    'Travelers' => (string) $travelers,
                    'Price Per Person' => $price_per_person_label,
                    'Total Estimate' => $total_price_label,
                ),
                'message_label' => 'Your Message',
                'message' => $message,
                'button_label' => 'Visit Website',
                'button_url' => home_url('/'),
                'footer_note' => 'If you need to add more details, simply reply to this email.',
            ));

            $user_headers = array('Content-Type: text/html; charset=UTF-8');
            if (is_email($admin_email)) {
                $user_headers[] = 'Reply-To: ' . get_bloginfo('name') . ' <' . $admin_email . '>';
            }
            $client_sent = wp_mail($email, $user_subject, $user_message, $user_headers);
            update_post_meta($booking_id, 'booking_client_mail_accepted', $client_sent ? '1' : '0');

            return;
        }

        $subject = sprintf('New Booking Request: %s', $trek_title);
        $body = "New booking request received.\n\n";
        $body .= "Trek: $trek_title\n";
        if ($departure_label !== '') {
            $body .= "Departure: $departure_label\n";
        }
        $body .= "Name: $name\n";
        $body .= "Email: $email\n";
        $body .= "Date: $date\n";
        $body .= "Travelers: $travelers\n\n";
        if (is_array($pricing)) {
            $price_per_person = isset($pricing['price_per_person']) ? (float) $pricing['price_per_person'] : 0.0;
            $total_price = isset($pricing['total_price']) ? (float) $pricing['total_price'] : 0.0;
            $source_label = isset($pricing['source_label']) ? (string) $pricing['source_label'] : '';

            if ($price_per_person > 0) {
                $body .= "Price Per Person: USD " . number_format_i18n($price_per_person, floor($price_per_person) === $price_per_person ? 0 : 2) . "\n";
                $body .= "Total Estimate: USD " . number_format_i18n($total_price, floor($total_price) === $total_price ? 0 : 2) . "\n";
            } else {
                $body .= "Price: Price on request\n";
            }

            if ($source_label !== '') {
                $body .= "Price Source: $source_label\n";
            }

            $body .= "\n";
        }
        if (!empty($traveler_details)) {
            $body .= "Traveler Details:\n";
            foreach ($traveler_details as $index => $traveler) {
                if (!is_array($traveler)) {
                    continue;
                }

                $traveler_name = isset($traveler['full_name']) ? (string) $traveler['full_name'] : '';
                $traveler_age = isset($traveler['age']) ? (int) $traveler['age'] : 0;
                $traveler_gender = isset($traveler['gender']) ? (string) $traveler['gender'] : '';

                if ($traveler_name === '') {
                    continue;
                }

                $body .= sprintf("%d. %s", ((int) $index + 1), $traveler_name);
                if ($traveler_age > 0) {
                    $body .= sprintf(' | Age: %d', $traveler_age);
                }
                if ($traveler_gender !== '') {
                    $body .= ' | Gender: ' . ucfirst($traveler_gender);
                }
                $body .= "\n";
            }
            $body .= "\n";
        }
        $body .= "Message:\n$message\n\n";
        $body .= "Manage this booking: " . admin_url('post.php?post=' . $booking_id . '&action=edit');

        wp_mail($admin_email, $subject, $body);

        // Confirmation to user
        $user_subject = sprintf('Booking Request Received: %s', $trek_title);
        $user_body = "Hi $name,\n\nThank you for your booking request for $trek_title. We have received your details and will get back to you shortly.\n\nBest regards,\nThe Trekking Team";

        wp_mail($email, $user_subject, $user_body);
    }

    private static function sanitize_traveler_details($traveler_details, $travelers)
    {
        $travelers = max(1, (int) $travelers);
        if (!is_array($traveler_details)) {
            return array();
        }

        $normalized = array();
        $allowed_genders = array('male', 'female', 'other');

        for ($index = 0; $index < $travelers; $index++) {
            $row = isset($traveler_details[$index]) && is_array($traveler_details[$index]) ? $traveler_details[$index] : array();

            foreach (array('full_name', 'age', 'gender', 'passport_number') as $field) {
                if (isset($row[$field]) && !is_scalar($row[$field])) {
                    wp_send_json_error(array('message' => 'Invalid traveler details.'));
                }
            }
            $full_name = isset($row['full_name']) ? sanitize_text_field($row['full_name']) : '';
            $age = isset($row['age']) ? absint($row['age']) : 0;
            $gender = isset($row['gender']) ? sanitize_key($row['gender']) : '';
            $passport_number = isset($row['passport_number']) ? strtoupper(sanitize_text_field($row['passport_number'])) : '';

            if ($full_name === '') {
                continue;
            }

            if (!in_array($gender, $allowed_genders, true)) {
                $gender = '';
            }

            $normalized[] = array(
                'full_name' => $full_name,
                'age' => $age,
                'gender' => $gender,
                'passport_number' => $passport_number,
            );
        }

        return $normalized;
    }

    private static function calculate_booking_pricing($trek_id, $departure_id, $travelers)
    {
        $trek_id = (int) $trek_id;
        $departure_id = (int) $departure_id;
        $travelers = max(1, (int) $travelers);

        $price_per_person = 0.0;
        $source = 'request';
        $source_label = 'Price on request';

        if ($departure_id > 0 && get_post_type($departure_id) === 'departure') {
            $linked_trek = (int) get_post_meta($departure_id, 'trekking_trek_id', true);
            $departure_price = (float) get_post_meta($departure_id, 'departure_price', true);

            if ($linked_trek === $trek_id && $departure_price > 0) {
                $price_per_person = $departure_price;
                $source = 'departure';
                $source_label = 'Departure price';
            }
        }

        if ($price_per_person <= 0) {
            $group_rows = self::get_group_pricing_rows($trek_id);
            $best_match = null;

            foreach ($group_rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $min_people = isset($row['min_people']) ? (int) $row['min_people'] : 0;
                $max_people = isset($row['max_people']) ? (int) $row['max_people'] : 0;
                $group_price = isset($row['price_per_person']) ? (float) $row['price_per_person'] : 0.0;

                if ($group_price <= 0 || $min_people <= 0) {
                    continue;
                }

                if ($travelers < $min_people) {
                    continue;
                }

                if ($max_people > 0 && $travelers > $max_people) {
                    continue;
                }

                if (!is_array($best_match) || $min_people > (int) $best_match['min_people']) {
                    $best_match = array(
                        'min_people' => $min_people,
                        'max_people' => $max_people,
                        'price_per_person' => $group_price,
                    );
                }
            }

            if (is_array($best_match)) {
                $price_per_person = (float) $best_match['price_per_person'];
                $source = 'group';
                $source_label = 'Group discount';
            }
        }

        if ($price_per_person <= 0) {
            $base_price = (float) get_post_meta($trek_id, 'trek_price', true);
            if ($base_price > 0) {
                $price_per_person = $base_price;
                $source = 'base';
                $source_label = 'Base trek price';
            }
        }

        $total_price = $price_per_person > 0 ? ($price_per_person * $travelers) : 0.0;

        return array(
            'price_per_person' => $price_per_person,
            'total_price' => $total_price,
            'source' => $source,
            'source_label' => $source_label,
        );
    }

    private static function get_group_pricing_rows($trek_id)
    {
        $rows = get_post_meta((int) $trek_id, 'trek_group_pricing', true);
        if (!is_array($rows)) {
            return array();
        }

        $clean_rows = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $min_people = isset($row['min_people']) ? absint($row['min_people']) : 0;
            $max_people = isset($row['max_people']) ? absint($row['max_people']) : 0;
            $price_raw = isset($row['price_per_person']) ? (string) $row['price_per_person'] : '';
            $price_raw = str_replace(',', '', $price_raw);
            $price_per_person = is_numeric($price_raw) ? max(0.0, (float) $price_raw) : 0.0;

            if ($min_people <= 0 && $max_people <= 0 && $price_per_person <= 0) {
                continue;
            }

            if ($min_people > 0 && $max_people > 0 && $max_people < $min_people) {
                $max_people = $min_people;
            }

            $clean_rows[] = array(
                'min_people' => $min_people,
                'max_people' => $max_people,
                'price_per_person' => $price_per_person,
            );
        }

        return $clean_rows;
    }
}
