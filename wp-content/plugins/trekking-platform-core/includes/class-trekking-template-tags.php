<?php

if (!defined('ABSPATH')) {
    exit;
}

class Trekking_Template_Tags
{
    public static function get_meta($post_id, $key, $default = '')
    {
        $value = get_post_meta($post_id, $key, true);
        if ($value === '' || $value === false || $value === null) {
            return $default;
        }
        return $value;
    }

    public static function get_price($post_id, $formatted = true)
    {
        $price = self::get_meta($post_id, 'trek_price', 0);
        if (!$formatted) {
            return (float) $price;
        }
        if (empty($price) || (float) $price <= 0) {
            return __('Contact Us', 'trekking-platform-core');
        }
        return '$' . number_format((float) $price, 0);
    }

    public static function get_duration($post_id)
    {
        $days = (int) self::get_meta($post_id, 'trek_duration', 0);
        $nights = (int) self::get_meta($post_id, 'trek_duration_nights', 0);

        if ($days <= 0) {
            return '';
        }

        if ($nights > 0) {
            return sprintf(
                _n('%d Day / %d Night', '%d Days / %d Nights', $days, 'trekking-platform-core'),
                $days,
                $nights
            );
        }

        return sprintf(
            _n('%d Day', '%d Days', $days, 'trekking-platform-core'),
            $days
        );
    }

    public static function get_difficulty($post_id, $as_string = true)
    {
        $terms = get_the_terms($post_id, 'trek_difficulty');
        if (is_wp_error($terms) || empty($terms)) {
            return $as_string ? '' : array();
        }

        $names = wp_list_pluck($terms, 'name');
        return $as_string ? implode(', ', $names) : $terms;
    }

    public static function get_regions($post_id, $as_string = true)
    {
        $terms = get_the_terms($post_id, 'trek_region');
        if (is_wp_error($terms) || empty($terms)) {
            return $as_string ? '' : array();
        }

        $names = wp_list_pluck($terms, 'name');
        return $as_string ? implode(', ', $names) : $terms;
    }

    public static function get_upcoming_departures($post_id)
    {
        $cache_key = 'upcoming_departures_' . $post_id;
        $departures = wp_cache_get($cache_key, 'trekking_platform');
        if (false !== $departures) {
            return $departures;
        }

        $args = array(
            'post_type' => 'departure',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_query' => array(
                'relation' => 'AND',
                array(
                    'key' => 'trekking_trek_id',
                    'value' => $post_id,
                    'compare' => '=',
                ),
                array(
                    'key' => 'departure_start_date',
                    'value' => current_time('Y-m-d'),
                    'compare' => '>=',
                    'type' => 'DATE',
                ),
            ),
            'orderby' => 'meta_value',
            'meta_key' => 'departure_start_date',
            'order' => 'ASC',
            'no_found_rows' => true,
            'update_post_term_cache' => false,
        );

        $query = new WP_Query($args);
        $departures = array();

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $id = get_the_ID();
                $departures[] = array(
                    'id' => $id,
                    'start_date' => get_post_meta($id, 'departure_start_date', true),
                    'end_date' => get_post_meta($id, 'departure_end_date', true),
                    'price' => get_post_meta($id, 'departure_price', true),
                    'status' => get_post_meta($id, 'departure_status', true),
                );
            }
            wp_reset_postdata();
        }

        wp_cache_set($cache_key, $departures, 'trekking_platform', 3600);
        return $departures;
    }

    public static function get_group_pricing($post_id)
    {
        $pricing = self::get_meta($post_id, 'trek_group_pricing', array());
        return is_array($pricing) ? $pricing : array();
    }

    public static function get_trip_facts($post_id)
    {
        $customized = get_post_meta((int) $post_id, 'trek_trip_facts_customized', true) === '1';
        $facts = self::normalize_trip_fact_rows(self::get_meta($post_id, 'trek_trip_facts', array()));

        if (!empty($facts) || $customized) {
            return $facts;
        }

        return self::get_default_trip_facts($post_id);
    }

    public static function get_trek_badges($post_id)
    {
        $customized = get_post_meta((int) $post_id, 'trek_badges_customized', true) === '1';
        $badges = self::normalize_badge_rows(self::get_meta($post_id, 'trek_badges', array()));

        if (!empty($badges) || $customized) {
            return $badges;
        }

        if (self::get_meta($post_id, 'trek_featured') === '1') {
            return array(
                array(
                    'label' => __('Featured', 'trekking-platform-core'),
                    'class_name' => 'trekking-badge-featured',
                ),
            );
        }

        return array();
    }

    public static function render_trek_badges($post_id)
    {
        $badges = self::get_trek_badges($post_id);

        if (empty($badges)) {
            return;
        }

        echo '<div class="trekking-badges">';
        foreach ($badges as $badge) {
            $label = isset($badge['label']) ? (string) $badge['label'] : '';
            if ($label === '') {
                continue;
            }

            $classes = array(
                'trekking-badge',
                'trekking-badge-' . sanitize_html_class(sanitize_title($label)),
            );

            if (!empty($badge['class_name'])) {
                $classes = array_merge($classes, explode(' ', self::sanitize_class_list($badge['class_name'])));
            }

            $classes = array_filter(array_unique($classes));
            echo '<span class="' . esc_attr(implode(' ', $classes)) . '">' . esc_html($label) . '</span>';
        }
        echo '</div>';
    }

    public static function get_itinerary($post_id)
    {
        $itinerary = self::get_meta($post_id, 'trek_itinerary', array());
        return is_array($itinerary) ? $itinerary : array();
    }

    public static function get_altitude_profile($post_id)
    {
        $profile = self::get_meta($post_id, 'trek_altitude_profile', array());
        return is_array($profile) ? $profile : array();
    }

    public static function get_equipment_sections($post_id)
    {
        $sections = self::get_meta($post_id, 'trek_equipment_sections', array());
        return is_array($sections) ? $sections : array();
    }

    public static function get_gallery_images($post_id)
    {
        $gallery = self::get_meta($post_id, 'trek_slider_image_ids', array());
        if (empty($gallery)) {
            $gallery = self::get_meta($post_id, 'trek_gallery_ids', array());
        }
        return is_array($gallery) ? $gallery : array();
    }

    public static function get_trek_faqs($post_id)
    {
        $cache_key = 'trek_faqs_' . $post_id;
        $faqs = wp_cache_get($cache_key, 'trekking_platform');
        if (false !== $faqs) {
            return $faqs;
        }

        $args = array(
            'post_type' => 'trek_faq',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => 'trekking_trek_id',
                    'value' => $post_id,
                    'compare' => '=',
                ),
            ),
            'no_found_rows' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        );

        $query = new WP_Query($args);
        $faqs = array();

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $id = get_the_ID();
                $groups = get_post_meta($id, 'trekking_faq_topic_groups', true);
                if (is_array($groups)) {
                    foreach ($groups as $group) {
                        $topic_id = isset($group['topic_id']) ? (int) $group['topic_id'] : 0;
                        $topic_name = $topic_id > 0 ? get_term($topic_id, 'faq_topic')->name : __('General', 'trekking-platform-core');
                        if (is_wp_error($topic_name)) {
                            $topic_name = __('General', 'trekking-platform-core');
                        }

                        $group_faqs = isset($group['faqs']) ? $group['faqs'] : array();
                        foreach ($group_faqs as $faq) {
                            $faqs[] = array(
                                'topic' => $topic_name,
                                'question' => $faq['question'],
                                'answer' => $faq['answer'],
                            );
                        }
                    }
                }
            }
            wp_reset_postdata();
        }

        wp_cache_set($cache_key, $faqs, 'trekking_platform', 3600);
        return $faqs;
    }

    public static function get_related_treks($post_id, $limit = 3)
    {
        $cache_key = 'related_treks_' . $post_id . '_' . $limit;
        $related = wp_cache_get($cache_key, 'trekking_platform');
        if (false !== $related) {
            return $related;
        }

        $regions = wp_get_post_terms($post_id, 'trek_region', array('fields' => 'ids'));
        if (is_wp_error($regions) || empty($regions)) {
            $regions = array();
        }

        $args = array(
            'post_type' => 'trek',
            'post_status' => 'publish',
            'posts_per_page' => $limit,
            'post__not_in' => array($post_id),
            'orderby' => 'rand',
            'no_found_rows' => true,
        );

        if (!empty($regions)) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'trek_region',
                    'field' => 'term_id',
                    'terms' => $regions,
                ),
            );
        }

        $posts = get_posts($args);
        wp_cache_set($cache_key, $posts, 'trekking_platform', 3600);
        return $posts;
    }

    private static function get_default_trip_facts($post_id)
    {
        $post_id = (int) $post_id;
        $rows = array();

        self::add_default_trip_fact($rows, __('Duration', 'trekking-platform-core'), self::get_duration($post_id), 'trek-icon-duration');
        self::add_default_trip_fact($rows, __('Difficulty', 'trekking-platform-core'), self::get_difficulty($post_id), 'trek-icon-difficulty');

        $altitude = (int) self::get_meta($post_id, 'trek_max_altitude', 0);
        self::add_default_trip_fact($rows, __('Max Altitude', 'trekking-platform-core'), $altitude > 0 ? $altitude . ' m' : '', 'trek-icon-altitude');
        self::add_default_trip_fact($rows, __('Price From', 'trekking-platform-core'), self::get_price($post_id), 'trek-icon-price');

        $group_size = (int) self::get_meta($post_id, 'trek_group_size', 0);
        self::add_default_trip_fact($rows, __('Group Size', 'trekking-platform-core'), $group_size > 0 ? $group_size . ' ' . __('Pax', 'trekking-platform-core') : '', 'trek-icon-group');
        self::add_default_trip_fact($rows, __('Start Location', 'trekking-platform-core'), self::get_meta($post_id, 'trek_start_location'), 'trek-icon-start');
        self::add_default_trip_fact($rows, __('End Location', 'trekking-platform-core'), self::get_meta($post_id, 'trek_end_location'), 'trek-icon-end');

        $accommodation = self::get_meta($post_id, 'trek_accommodation');
        self::add_default_trip_fact($rows, __('Accommodation', 'trekking-platform-core'), $accommodation ? ucwords(str_replace('-', ' ', (string) $accommodation)) : '', 'trek-icon-accommodation');

        $meal_plan = self::get_meta($post_id, 'trek_meal_plan');
        self::add_default_trip_fact($rows, __('Meal Plan', 'trekking-platform-core'), $meal_plan ? ucwords(str_replace('-', ' ', (string) $meal_plan)) : '', 'trek-icon-meals');
        self::add_default_trip_fact($rows, __('Transport', 'trekking-platform-core'), self::get_meta($post_id, 'trek_transport'), 'trek-icon-transport');

        return $rows;
    }

    private static function add_default_trip_fact(&$rows, $label, $value, $icon_class)
    {
        $label = trim((string) $label);
        $value = trim((string) $value);

        if ($label === '' || $value === '') {
            return;
        }

        $rows[] = array(
            'label' => $label,
            'value' => $value,
            'icon_class' => self::sanitize_class_list($icon_class),
        );
    }

    private static function normalize_trip_fact_rows($rows)
    {
        if (!is_array($rows)) {
            return array();
        }

        $clean_rows = array();

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $label = isset($row['label']) ? sanitize_text_field((string) $row['label']) : '';
            $value = isset($row['value']) ? sanitize_text_field((string) $row['value']) : '';
            $icon_class = isset($row['icon_class']) ? self::sanitize_class_list((string) $row['icon_class']) : '';

            if ($label === '' || $value === '') {
                continue;
            }

            $clean_rows[] = array(
                'label' => $label,
                'value' => $value,
                'icon_class' => $icon_class,
            );
        }

        return $clean_rows;
    }

    private static function normalize_badge_rows($rows)
    {
        if (!is_array($rows)) {
            return array();
        }

        $clean_rows = array();

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $label = isset($row['label']) ? sanitize_text_field((string) $row['label']) : '';
            if ($label === '') {
                continue;
            }

            $clean_rows[] = array(
                'label' => $label,
                'class_name' => isset($row['class_name']) ? self::sanitize_class_list((string) $row['class_name']) : '',
            );
        }

        return $clean_rows;
    }

    private static function sanitize_class_list($class_list)
    {
        $classes = preg_split('/\s+/', trim((string) $class_list));
        $classes = is_array($classes) ? $classes : array();
        $clean = array();

        foreach ($classes as $class_name) {
            $class_name = sanitize_html_class($class_name);
            if ($class_name !== '') {
                $clean[] = $class_name;
            }
        }

        return implode(' ', array_values(array_unique($clean)));
    }

    public static function clear_cache($post_id)
    {
        $post_id = (int) $post_id;
        if ($post_id <= 0) {
            return;
        }

        $post_type = get_post_type($post_id);
        if ($post_type === 'departure') {
            $trek_id = (int) get_post_meta($post_id, 'trekking_trek_id', true);
            if ($trek_id > 0) {
                wp_cache_delete('upcoming_departures_' . $trek_id, 'trekking_platform');
            }
        } elseif ($post_type === 'trek_faq') {
            $trek_id = (int) get_post_meta($post_id, 'trekking_trek_id', true);
            if ($trek_id > 0) {
                wp_cache_delete('trek_faqs_' . $trek_id, 'trekking_platform');
            }
        } elseif ($post_type === 'trek') {
            wp_cache_delete('upcoming_departures_' . $post_id, 'trekking_platform');
            wp_cache_delete('trek_faqs_' . $post_id, 'trekking_platform');
            wp_cache_delete('related_treks_' . $post_id . '_3', 'trekking_platform');
        }
    }
}

// Global functional wrappers for accessibility in theme template files
if (!function_exists('trekking_get_trek_meta')) {
    function trekking_get_trek_meta($post_id, $key, $default = '') {
        return Trekking_Template_Tags::get_meta($post_id, $key, $default);
    }
}

if (!function_exists('trekking_get_trek_price')) {
    function trekking_get_trek_price($post_id, $formatted = true) {
        return Trekking_Template_Tags::get_price($post_id, $formatted);
    }
}

if (!function_exists('trekking_get_trek_duration')) {
    function trekking_get_trek_duration($post_id) {
        return Trekking_Template_Tags::get_duration($post_id);
    }
}

if (!function_exists('trekking_get_trek_difficulty')) {
    function trekking_get_trek_difficulty($post_id, $as_string = true) {
        return Trekking_Template_Tags::get_difficulty($post_id, $as_string);
    }
}

if (!function_exists('trekking_get_trek_regions')) {
    function trekking_get_trek_regions($post_id, $as_string = true) {
        return Trekking_Template_Tags::get_regions($post_id, $as_string);
    }
}

if (!function_exists('trekking_get_upcoming_departures')) {
    function trekking_get_upcoming_departures($post_id) {
        return Trekking_Template_Tags::get_upcoming_departures($post_id);
    }
}

if (!function_exists('trekking_get_group_pricing')) {
    function trekking_get_group_pricing($post_id) {
        return Trekking_Template_Tags::get_group_pricing($post_id);
    }
}

if (!function_exists('trekking_get_trip_facts')) {
    function trekking_get_trip_facts($post_id) {
        return Trekking_Template_Tags::get_trip_facts($post_id);
    }
}

if (!function_exists('trekking_get_trek_badges')) {
    function trekking_get_trek_badges($post_id) {
        return Trekking_Template_Tags::get_trek_badges($post_id);
    }
}

if (!function_exists('trekking_render_trek_badges')) {
    function trekking_render_trek_badges($post_id) {
        Trekking_Template_Tags::render_trek_badges($post_id);
    }
}

if (!function_exists('trekking_get_itinerary')) {
    function trekking_get_itinerary($post_id) {
        return Trekking_Template_Tags::get_itinerary($post_id);
    }
}

if (!function_exists('trekking_get_altitude_profile')) {
    function trekking_get_altitude_profile($post_id) {
        return Trekking_Template_Tags::get_altitude_profile($post_id);
    }
}

if (!function_exists('trekking_get_equipment_sections')) {
    function trekking_get_equipment_sections($post_id) {
        return Trekking_Template_Tags::get_equipment_sections($post_id);
    }
}

if (!function_exists('trekking_get_gallery_images')) {
    function trekking_get_gallery_images($post_id) {
        return Trekking_Template_Tags::get_gallery_images($post_id);
    }
}

if (!function_exists('trekking_get_trek_faqs')) {
    function trekking_get_trek_faqs($post_id) {
        return Trekking_Template_Tags::get_trek_faqs($post_id);
    }
}

if (!function_exists('trekking_get_related_treks')) {
    function trekking_get_related_treks($post_id, $limit = 3) {
        return Trekking_Template_Tags::get_related_treks($post_id, $limit);
    }
}
