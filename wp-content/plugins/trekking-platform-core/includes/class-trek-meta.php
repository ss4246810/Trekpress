<?php

if (!defined('ABSPATH')) {
    exit;
}

class Trekking_Trek_Meta
{
    private const TREK_DISPLAY_ORDER_BACKFILL_OPTION = 'trekking_trek_display_order_backfilled_v1';

    private static $meta_schema = array(
        'trek' => array(
            'trek_display_order' => array('label' => 'Display Order (smaller first)', 'type' => 'number', 'min' => 0, 'step' => 1),
            'trek_duration' => array('label' => 'Duration (days)', 'type' => 'number', 'min' => 1, 'step' => 1),
            'trek_duration_nights' => array('label' => 'Duration (nights)', 'type' => 'number', 'min' => 0, 'step' => 1),
            'trek_max_altitude' => array('label' => 'Max Altitude (meters)', 'type' => 'number', 'min' => 0, 'step' => 1),
            'trek_price' => array('label' => 'Price (USD)', 'type' => 'number', 'min' => 0, 'step' => '0.01'),
            'trek_group_size' => array('label' => 'Group Size', 'type' => 'number', 'min' => 1, 'step' => 1),
            'trek_start_location' => array('label' => 'Start Location', 'type' => 'text'),
            'trek_end_location' => array('label' => 'End Location', 'type' => 'text'),
            'trek_transport' => array('label' => 'Transport', 'type' => 'text'),
            'trek_accommodation' => array(
                'label' => 'Accommodation',
                'type' => 'select',
                'options' => array(
                    '' => 'Select',
                    'teahouse' => 'Teahouse',
                    'camping' => 'Camping',
                    'hotel' => 'Hotel',
                    'mixed' => 'Mixed',
                ),
            ),
            'trek_meal_plan' => array(
                'label' => 'Meal Plan',
                'type' => 'select',
                'options' => array(
                    '' => 'Select',
                    'breakfast' => 'Breakfast',
                    'half-board' => 'Half Board',
                    'full-board' => 'Full Board',
                    'self' => 'Self Managed',
                ),
            ),
            'trek_booking_url' => array('label' => 'External Booking URL', 'type' => 'url'),
        ),
        'destination' => array(
            'destination_country' => array('label' => 'Country', 'type' => 'text'),
            'destination_featured' => array('label' => 'Featured Destination', 'type' => 'checkbox'),
        ),
        'testimonial' => array(
            'testimonial_location' => array('label' => 'Client Location (City, Country)', 'type' => 'text'),
            'testimonial_rating' => array(
                'label' => 'Rating (1-5)',
                'type' => 'select',
                'options' => array(
                    '5' => '5 Stars',
                    '4' => '4 Stars',
                    '3' => '3 Stars',
                    '2' => '2 Stars',
                    '1' => '1 Star',
                ),
            ),
        ),
        'trek_booking' => array(
            'booking_trek_id' => array('label' => 'Trek ID', 'type' => 'number'),
            'booking_departure_id' => array('label' => 'Departure ID', 'type' => 'number'),
            'booking_name' => array('label' => 'Full Name', 'type' => 'text'),
            'booking_email' => array('label' => 'Email Address', 'type' => 'text'),
            'booking_phone' => array('label' => 'Phone Number', 'type' => 'text'),
            'booking_date' => array('label' => 'Preferred Date', 'type' => 'text'),
            'booking_travelers' => array('label' => 'Number of Travelers', 'type' => 'number'),
            'booking_price_per_person' => array('label' => 'Price Per Person (USD)', 'type' => 'number'),
            'booking_total_price' => array('label' => 'Total Price (USD)', 'type' => 'number'),
            'booking_price_source' => array('label' => 'Price Source', 'type' => 'text'),
            'booking_status' => array(
                'label' => 'Booking Status',
                'type' => 'select',
                'options' => array(
                    'pending' => 'Pending',
                    'confirmed' => 'Confirmed',
                    'cancelled' => 'Cancelled',
                ),
            ),
        )

    );

    public static function register()
    {
        add_action('add_meta_boxes', array(__CLASS__, 'add_meta_boxes'));

        // Using specific hooks prevents interference with media uploads (attachments)
        add_action('save_post_trek', array(__CLASS__, 'save_all_meta'), 10, 2);
        add_action('save_post_destination', array(__CLASS__, 'save_all_meta'), 10, 2);
        add_action('save_post_testimonial', array(__CLASS__, 'save_all_meta'), 10, 2);
        add_action('save_post_trek_booking', array(__CLASS__, 'save_all_meta'), 10, 2);
    }

    public static function maybe_backfill_trek_display_order_meta()
    {
        if (get_option(self::TREK_DISPLAY_ORDER_BACKFILL_OPTION, '0') === '1') {
            return;
        }

        $trek_ids = get_posts(array(
            'post_type' => 'trek',
            'post_status' => array('publish', 'draft', 'pending', 'future', 'private'),
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
        ));

        foreach ($trek_ids as $trek_id) {
            $trek_id = (int) $trek_id;
            if ($trek_id <= 0) {
                continue;
            }

            if (!metadata_exists('post', $trek_id, 'trek_display_order')) {
                // Keep older content visible in ordered queries; editors can later set explicit values.
                update_post_meta($trek_id, 'trek_display_order', 9999);
            }
        }

        update_option(self::TREK_DISPLAY_ORDER_BACKFILL_OPTION, '1', false);
    }

    public static function add_meta_boxes()
    {
        add_meta_box('trekking_trek_details', 'Trek Details', array(__CLASS__, 'render_trek_meta_box'), 'trek', 'normal', 'high');
        add_meta_box('trekking_destination_details', 'Destination Details', array(__CLASS__, 'render_general_meta_box'), 'destination', 'normal', 'high');
        add_meta_box('trekking_testimonial_details', 'Testimonial Details', array(__CLASS__, 'render_testimonial_meta_box'), 'testimonial', 'normal', 'high');
        add_meta_box('trekking_booking_details', 'Booking Details', array(__CLASS__, 'render_general_meta_box'), 'trek_booking', 'normal', 'high');
    }

    public static function render_general_meta_box($post)
    {
        $post_type = $post->post_type;
        if (!isset(self::$meta_schema[$post_type])) {
            return;
        }

        wp_nonce_field('trekking_meta_nonce', 'trekking_meta_nonce');

        echo '<div class="trekking-meta-grid">';
        foreach (self::$meta_schema[$post_type] as $key => $config) {
            self::render_field($key, $post->ID, $post_type);
        }
        echo '</div>';

        if ($post_type === 'trek_booking') {
            $traveler_details = get_post_meta($post->ID, 'booking_traveler_details', true);
            if (is_array($traveler_details) && !empty($traveler_details)) {
                echo '<div class="trekking-meta-grid">';
                echo '<h3>Traveler Details</h3>';
                echo '<table class="widefat striped">';
                echo '<thead><tr><th>#</th><th>Full Name</th><th>Age</th><th>Gender</th><th>Passport Number</th></tr></thead>';
                echo '<tbody>';
                foreach ($traveler_details as $index => $traveler) {
                    if (!is_array($traveler)) {
                        continue;
                    }

                    $full_name = isset($traveler['full_name']) ? (string) $traveler['full_name'] : '';
                    $age = isset($traveler['age']) ? (int) $traveler['age'] : 0;
                    $gender = isset($traveler['gender']) ? (string) $traveler['gender'] : '';
                    $passport_number = isset($traveler['passport_number']) ? (string) $traveler['passport_number'] : '';

                    echo '<tr>';
                    echo '<td>' . esc_html((string) ((int) $index + 1)) . '</td>';
                    echo '<td>' . esc_html($full_name !== '' ? $full_name : 'Traveler') . '</td>';
                    echo '<td>' . esc_html($age > 0 ? (string) $age : '-') . '</td>';
                    echo '<td>' . esc_html($gender !== '' ? ucfirst($gender) : '-') . '</td>';
                    echo '<td>' . esc_html($passport_number !== '' ? $passport_number : '-') . '</td>';
                    echo '</tr>';
                }
                echo '</tbody>';
                echo '</table>';
                echo '</div>';
            }
        }
    }

    public static function render_trek_meta_box($post)
    {
        wp_nonce_field('trekking_meta_nonce', 'trekking_meta_nonce');

        $trek_id = (int) $post->ID;
        $trek_link = $trek_id > 0 ? get_permalink($trek_id) : '';

        // Load additional meta variables from DB
        $overview = get_post_meta($trek_id, 'trek_overview', true);
        $highlights_title = get_post_meta($trek_id, 'trek_highlights_title', true);
        $highlights_intro = get_post_meta($trek_id, 'trek_highlights_intro', true);
        $highlights = get_post_meta($trek_id, 'trek_highlights', true);
        $includes = get_post_meta($trek_id, 'trek_cost_includes', true);
        $excludes = get_post_meta($trek_id, 'trek_cost_excludes', true);

        $slider_image_ids = get_post_meta($trek_id, 'trek_slider_image_ids', true);
        if (!is_array($slider_image_ids)) {
            $slider_image_ids = array();
        }
        $slider_value = implode(',', $slider_image_ids);

        $map_embed = get_post_meta($trek_id, 'trek_map_embed', true);
        $video_url = get_post_meta($trek_id, 'trek_video_url', true);

        $itinerary_rows = get_post_meta($trek_id, 'trek_itinerary', true);
        if (!is_array($itinerary_rows)) {
            $itinerary_rows = array();
        }

        $altitude_profile = get_post_meta($trek_id, 'trek_altitude_profile', true);
        if (!is_array($altitude_profile)) {
            $altitude_profile = array();
        }

        $group_pricing = get_post_meta($trek_id, 'trek_group_pricing', true);
        if (!is_array($group_pricing)) {
            $group_pricing = array();
        }

        $trip_facts = get_post_meta($trek_id, 'trek_trip_facts', true);
        if (!is_array($trip_facts)) {
            $trip_facts = array();
        }
        if (empty($trip_facts) && get_post_meta($trek_id, 'trek_trip_facts_customized', true) !== '1') {
            $trip_facts = self::get_default_trip_fact_rows($trek_id);
        }

        $trek_badges = get_post_meta($trek_id, 'trek_badges', true);
        if (!is_array($trek_badges)) {
            $trek_badges = array();
        }
        if (empty($trek_badges) && get_post_meta($trek_id, 'trek_badges_customized', true) !== '1' && get_post_meta($trek_id, 'trek_featured', true) === '1') {
            $trek_badges[] = array(
                'label' => 'Featured',
                'class_name' => 'trekking-badge-featured',
            );
        }

        $equipment_sections = get_post_meta($trek_id, 'trek_equipment_sections', true);
        if (!is_array($equipment_sections)) {
            $equipment_sections = array();
        }

        echo '<div class="trekking-link-panel">';
        echo '<p><strong>Trek Shortcode & Link</strong></p>';
        echo '<p class="description">Copy the shortcode to embed this trek card in any page/post, or copy the direct link.</p>';

        echo '<div class="trekking-link-row">';
        echo '<label for="trekking-trek-shortcode"><strong>Shortcode</strong></label>';
        echo '<input type="text" id="trekking-trek-shortcode" class="trekking-link-field" readonly value="[trek_card id=\'' . esc_attr((string) $trek_id) . '\']" />';
        echo '<button type="button" class="button trekking-copy-button" data-target="#trekking-trek-shortcode">Copy Code</button>';
        echo '</div>';

        echo '<div class="trekking-link-row" style="margin-top: 10px;">';
        echo '<label for="trekking-trek-link"><strong>Direct Link</strong></label>';
        echo '<input type="text" id="trekking-trek-link" class="trekking-link-field" readonly value="' . esc_attr((string) $trek_link) . '" />';
        echo '<button type="button" class="button trekking-copy-button" data-target="#trekking-trek-link">Copy Link</button>';
        echo '</div>';

        echo '</div>';

        echo '<div class="trekking-admin-tabs-wrapper">';

        // Tab Navigation
        echo '<ul class="trekking-admin-tabs-nav">';
        echo '<li class="active"><a href="#trek-tab-facts">Facts & Pricing</a></li>';
        echo '<li><a href="#trek-tab-logistics">Logistics & Route</a></li>';
        echo '<li><a href="#trek-tab-highlights">Highlights & Media</a></li>';
        echo '<li><a href="#trek-tab-itinerary">Itinerary</a></li>';
        echo '<li><a href="#trek-tab-altitude">Altitude Profile</a></li>';
        echo '<li><a href="#trek-tab-pricing">Group Discounts</a></li>';
        echo '<li><a href="#trek-tab-equipment">Gear List</a></li>';
        echo '</ul>';

        // Tabs Content Container
        echo '<div class="trekking-admin-tabs-content">';

        // Tab 1: Facts & Pricing
        echo '<div id="trek-tab-facts" class="trekking-admin-tab-panel active">';
        echo '<div class="trekking-meta-grid">';
        self::render_field('trek_display_order', $post->ID, 'trek');
        self::render_field('trek_duration', $post->ID, 'trek');
        self::render_field('trek_duration_nights', $post->ID, 'trek');
        self::render_field('trek_max_altitude', $post->ID, 'trek');
        self::render_field('trek_price', $post->ID, 'trek');
        self::render_field('trek_group_size', $post->ID, 'trek');
        echo '</div>';

        echo '<h4>Trip Facts</h4>';
        echo '<p><em>Add, remove, or reorder the facts shown on the trek page. Icon class accepts values such as <code>dashicons dashicons-clock</code>, <code>fa fa-mountain</code>, or any theme icon class.</em></p>';
        echo '<input type="hidden" name="trek_trip_facts_submitted" value="1" />';
        echo '<div id="trekking-trip-fact-rows">';

        if (empty($trip_facts)) {
            $trip_facts[] = array('label' => '', 'value' => '', 'icon_class' => '');
        }

        foreach ($trip_facts as $index => $row) {
            $label = isset($row['label']) ? (string) $row['label'] : '';
            $value = isset($row['value']) ? (string) $row['value'] : '';
            $icon_class = isset($row['icon_class']) ? (string) $row['icon_class'] : '';

            echo '<div class="trekking-trip-fact-row">';
            echo '<p><label><strong>Label</strong></label><input type="text" class="widefat" name="trek_trip_facts[' . esc_attr((string) $index) . '][label]" value="' . esc_attr($label) . '" placeholder="Duration" /></p>';
            echo '<p><label><strong>Value</strong></label><input type="text" class="widefat" name="trek_trip_facts[' . esc_attr((string) $index) . '][value]" value="' . esc_attr($value) . '" placeholder="14 Days" /></p>';
            echo '<p><label><strong>Icon Class</strong> <small>(optional)</small></label><input type="text" class="widefat" name="trek_trip_facts[' . esc_attr((string) $index) . '][icon_class]" value="' . esc_attr($icon_class) . '" placeholder="dashicons dashicons-clock" /></p>';
            echo '<button type="button" class="button trekking-remove-trip-fact-row">Remove Fact</button>';
            echo '</div>';
        }

        echo '</div>';
        echo '<p><button type="button" class="button button-secondary" id="trekking-add-trip-fact-row">Add Trip Fact</button></p>';

        echo '<h4>Trek Badges</h4>';
        echo '<p><em>Add labels such as Featured, Exclusive, Best Seller, New Route, or Private Trip. Optional CSS class lets a theme style each badge.</em></p>';
        echo '<input type="hidden" name="trek_badges_submitted" value="1" />';
        echo '<div id="trekking-badge-rows">';

        if (empty($trek_badges)) {
            $trek_badges[] = array('label' => '', 'class_name' => '');
        }

        foreach ($trek_badges as $index => $row) {
            $label = isset($row['label']) ? (string) $row['label'] : '';
            $class_name = isset($row['class_name']) ? (string) $row['class_name'] : '';

            echo '<div class="trekking-badge-row">';
            echo '<p><label><strong>Badge Label</strong></label><input type="text" class="widefat" name="trek_badges[' . esc_attr((string) $index) . '][label]" value="' . esc_attr($label) . '" placeholder="Exclusive" /></p>';
            echo '<p><label><strong>CSS Class</strong> <small>(optional)</small></label><input type="text" class="widefat" name="trek_badges[' . esc_attr((string) $index) . '][class_name]" value="' . esc_attr($class_name) . '" placeholder="trekking-badge-exclusive" /></p>';
            echo '<button type="button" class="button trekking-remove-badge-row">Remove Badge</button>';
            echo '</div>';
        }

        echo '</div>';
        echo '<p><button type="button" class="button button-secondary" id="trekking-add-badge-row">Add Badge</button></p>';
        echo '</div>';

        // Tab 2: Logistics
        echo '<div id="trek-tab-logistics" class="trekking-admin-tab-panel">';
        echo '<div class="trekking-meta-grid">';
        self::render_field('trek_start_location', $post->ID, 'trek');
        self::render_field('trek_end_location', $post->ID, 'trek');
        self::render_field('trek_transport', $post->ID, 'trek');
        self::render_field('trek_accommodation', $post->ID, 'trek');
        self::render_field('trek_meal_plan', $post->ID, 'trek');
        self::render_field('trek_booking_url', $post->ID, 'trek');
        echo '</div>';
        echo '</div>';

        // Tab 3: Highlights & Media
        echo '<div id="trek-tab-highlights" class="trekking-admin-tab-panel">';

        echo '<p><label><strong>Image Slider Images</strong></label><br/>';
        echo '<input type="hidden" id="trek_gallery_ids" name="trek_gallery_ids" value="' . esc_attr($slider_value) . '" />';
        echo '<button type="button" class="button button-secondary" id="trekking-gallery-upload">Select / Edit Slider Images</button> ';
        echo '<button type="button" class="button" id="trekking-gallery-clear">Clear Slider Images</button><br/>';
        echo '<small>Select multiple images for the trek slider.</small></p>';
        echo '<div id="trekking-gallery-preview" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:15px;">';

        foreach ($slider_image_ids as $image_id) {
            $thumb = wp_get_attachment_image_url($image_id, 'thumbnail');
            if (!$thumb) {
                continue;
            }
            echo '<div class="trekking-slider-image-item" style="position:relative;width:80px;height:80px;">';
            echo '<img src="' . esc_url($thumb) . '" data-id="' . esc_attr($image_id) . '" style="width:80px;height:80px;object-fit:cover;border:1px solid #ddd;" alt="" />';
            echo '<button type="button" class="button-link-delete trekking-remove-slider-image" data-id="' . esc_attr($image_id) . '" style="position:absolute;right:2px;bottom:2px;background:rgba(255,255,255,0.9);padding:0 4px;font-size:11px;">Remove</button>';
            echo '</div>';
        }

        echo '</div>';

        echo '<div class="trekking-editor-field">';
        echo '<p><label for="trek_overview"><strong>Overview</strong></label></p>';
        wp_editor((string) $overview, 'trek_overview', array(
            'textarea_name' => 'trek_overview',
            'textarea_rows' => 8,
            'media_buttons' => true,
            'teeny' => false,
            'quicktags' => true,
        ));
        echo '</div>';

        echo '<p><label for="trek_highlights_title"><strong>Highlights Title</strong></label><br/>';
        echo '<input type="text" class="widefat" id="trek_highlights_title" name="trek_highlights_title" value="' . esc_attr((string) $highlights_title) . '" placeholder="EBC Trek Highlights" /></p>';

        echo '<p><label for="trek_highlights_intro"><strong>Highlights Intro</strong></label><br/>';
        echo '<textarea class="widefat" rows="3" id="trek_highlights_intro" name="trek_highlights_intro">' . esc_textarea((string) $highlights_intro) . '</textarea></p>';

        echo '<p><label for="trek_highlights"><strong>Highlights List (one per line)</strong></label><br/>';
        echo '<textarea class="widefat" rows="6" id="trek_highlights" name="trek_highlights">' . esc_textarea((string) $highlights) . '</textarea></p>';

        echo '<p><label for="trek_cost_includes"><strong>Cost Includes (one per line)</strong></label><br/>';
        echo '<textarea class="widefat" rows="4" id="trek_cost_includes" name="trek_cost_includes">' . esc_textarea($includes) . '</textarea></p>';

        echo '<p><label for="trek_cost_excludes"><strong>Cost Excludes (one per line)</strong></label><br/>';
        echo '<textarea class="widefat" rows="4" id="trek_cost_excludes" name="trek_cost_excludes">' . esc_textarea($excludes) . '</textarea></p>';

        echo '<p><label for="trek_map_embed"><strong>Map Embed (iframe or map URL)</strong></label><br/>';
        echo '<textarea class="widefat" rows="3" id="trek_map_embed" name="trek_map_embed">' . esc_textarea($map_embed) . '</textarea></p>';
        echo '<p><label for="trek_video_url"><strong>YouTube Video URL or Embed Iframe</strong></label><br/>';
        echo '<textarea class="widefat" rows="3" id="trek_video_url" name="trek_video_url" placeholder="https://www.youtube.com/watch?v=... or <iframe ...></iframe>">' . esc_textarea((string) $video_url) . '</textarea></p>';
        echo '</div>';

        // Tab 4: Itinerary (Repeater)
        echo '<div id="trek-tab-itinerary" class="trekking-admin-tab-panel">';
        echo '<h4>Itinerary Days</h4>';
        echo '<div id="trekking-itinerary-rows">';

        if (empty($itinerary_rows)) {
            $itinerary_rows[] = array('day' => '', 'title' => '', 'description' => '');
        }

        foreach ($itinerary_rows as $index => $row) {
            self::render_itinerary_admin_row($index, $row);
        }

        echo '</div>';
        echo '<p><button type="button" class="button button-secondary" id="trekking-add-itinerary-row">Add Day</button></p>';
        echo '</div>';

        // Tab 5: Altitude Profile (Chart)
        echo '<div id="trek-tab-altitude" class="trekking-admin-tab-panel">';
        echo '<h4>Altitude Profile</h4>';
        echo '<p><em>Add chart points for day/place/altitude to display altitude profile on the trek page.</em></p>';
        echo '<div id="trekking-altitude-profile-rows">';

        if (empty($altitude_profile)) {
            $altitude_profile[] = array(
                'day' => '',
                'place' => '',
                'altitude_m' => '',
            );
        }

        foreach ($altitude_profile as $index => $row) {
            $day = isset($row['day']) ? (string) $row['day'] : '';
            $place = isset($row['place']) ? (string) $row['place'] : '';
            $altitude_m = isset($row['altitude_m']) ? (string) $row['altitude_m'] : '';

            echo '<div class="trekking-altitude-profile-row" style="border:1px solid #ddd;padding:10px;margin-bottom:10px;">';
            echo '<p><label>Day Label</label><input type="text" class="widefat" name="trek_altitude_profile[' . esc_attr((string) $index) . '][day]" value="' . esc_attr($day) . '" placeholder="Day 1" /></p>';
            echo '<p><label>Place Name</label><input type="text" class="widefat" name="trek_altitude_profile[' . esc_attr((string) $index) . '][place]" value="' . esc_attr($place) . '" placeholder="Namche Bazaar" /></p>';
            echo '<p><label>Altitude (m)</label><input type="number" class="widefat" min="0" step="1" name="trek_altitude_profile[' . esc_attr((string) $index) . '][altitude_m]" value="' . esc_attr($altitude_m) . '" /></p>';
            echo '<button type="button" class="button trekking-remove-altitude-profile-row">Remove Point</button>';
            echo '</div>';
        }

        echo '</div>';
        echo '<p><button type="button" class="button button-secondary" id="trekking-add-altitude-profile-row">Add Point</button></p>';
        echo '</div>';

        // Tab 6: Group Pricing
        echo '<div id="trek-tab-pricing" class="trekking-admin-tab-panel">';
        echo '<h4>Group Pricing (Per Person)</h4>';
        echo '<p><em>Add group-size discount ranges for this trek.</em></p>';
        echo '<div id="trekking-group-pricing-rows">';

        $group_pricing_rows = is_array($group_pricing) ? $group_pricing : array();

        if (empty($group_pricing_rows)) {
            $group_pricing_rows[] = array(
                'min_people' => '',
                'max_people' => '',
                'price_per_person' => '',
            );
        }

        foreach ($group_pricing_rows as $index => $row) {
            $min_people_raw = isset($row['min_people']) ? absint($row['min_people']) : (isset($row['min_pax']) ? absint($row['min_pax']) : 0);
            $max_people_raw = isset($row['max_people']) ? absint($row['max_people']) : (isset($row['max_pax']) ? absint($row['max_pax']) : 0);
            $price_per_person_raw = isset($row['price_per_person']) ? (float) $row['price_per_person'] : (isset($row['price']) ? (float) $row['price'] : 0.0);

            $min_people = $min_people_raw > 0 ? (string) $min_people_raw : '';
            $max_people = $max_people_raw > 0 ? (string) $max_people_raw : '';
            $price_per_person = $price_per_person_raw > 0 ? (string) $price_per_person_raw : '';

            echo '<div class="trekking-group-pricing-row" style="border:1px solid #ddd;padding:10px;margin-bottom:10px;">';
            echo '<p><label><strong>Min People</strong></label><input type="number" class="widefat" min="1" step="1" name="trek_group_pricing[' . esc_attr((string) $index) . '][min_people]" value="' . esc_attr($min_people) . '" /></p>';
            echo '<p><label><strong>Max People</strong> <small>(optional)</small></label><input type="number" class="widefat" min="1" step="1" name="trek_group_pricing[' . esc_attr((string) $index) . '][max_people]" value="' . esc_attr($max_people) . '" /></p>';
            echo '<p><label><strong>Price Per Person (USD)</strong></label><input type="number" class="widefat" min="0" step="0.01" name="trek_group_pricing[' . esc_attr((string) $index) . '][price_per_person]" value="' . esc_attr($price_per_person) . '" /></p>';
            echo '<button type="button" class="button trekking-remove-group-pricing-row">Remove Group Price</button>';
            echo '</div>';
        }

        echo '</div>';
        echo '<p><button type="button" class="button button-secondary" id="trekking-add-group-pricing-row">Add Group Price</button></p>';
        echo '</div>';

        // Tab 7: Equipment Sections
        echo '<div id="trek-tab-equipment" class="trekking-admin-tab-panel">';
        echo '<h4>Equipment Sections</h4>';
        echo '<p><em>Add section image/icon, heading, and multiple items (one per line).</em></p>';
        echo '<div id="trekking-equipment-sections">';

        if (empty($equipment_sections)) {
            $equipment_sections[] = array(
                'heading' => '',
                'image_id' => 0,
                'items_text' => '',
            );
        }

        foreach ($equipment_sections as $index => $section) {
            $heading = isset($section['heading']) ? (string) $section['heading'] : '';
            $image_id = isset($section['image_id']) ? (int) $section['image_id'] : 0;
            $items = isset($section['items']) && is_array($section['items']) ? $section['items'] : array();
            $items_text = implode("\n", array_map('sanitize_text_field', $items));
            $image_url = $image_id > 0 ? wp_get_attachment_image_url($image_id, 'thumbnail') : '';

            echo '<div class="trekking-equipment-row">';
            echo '<p><label><strong>Heading</strong></label><input type="text" class="widefat" name="trek_equipment_sections[' . esc_attr((string) $index) . '][heading]" value="' . esc_attr($heading) . '" /></p>';
            echo '<p>';
            echo '<input type="hidden" class="trekking-equipment-image-id" name="trek_equipment_sections[' . esc_attr((string) $index) . '][image_id]" value="' . esc_attr((string) $image_id) . '" />';
            echo '<button type="button" class="button button-secondary trekking-select-equipment-image">Select Section Image</button> ';
            echo '<button type="button" class="button trekking-clear-equipment-image">Clear Image</button>';
            echo '</p>';
            echo '<div class="trekking-equipment-image-preview">';
            if ($image_url) {
                echo '<img src="' . esc_url($image_url) . '" alt="" />';
            }
            echo '</div>';
            echo '<p><label><strong>Items (one per line)</strong></label><textarea class="widefat" rows="5" name="trek_equipment_sections[' . esc_attr((string) $index) . '][items_text]">' . esc_textarea($items_text) . '</textarea></p>';
            echo '<p><button type="button" class="button trekking-remove-equipment-row">Remove Section</button></p>';
            echo '</div>';
        }

        echo '</div>';
        echo '<p><button type="button" class="button button-secondary" id="trekking-add-equipment-row">Add Equipment Section</button></p>';
        echo '</div>';

        echo '</div>'; // End Tabs Content
        echo '</div>'; // End Tabs Wrapper

        echo '<script type="text/html" id="tmpl-trekking-itinerary-row">';
        self::render_itinerary_admin_row('{{data.index}}', array());
        echo '</script>';

        echo '<script type="text/html" id="tmpl-trekking-itinerary-fact-row">';
        self::render_itinerary_fact_admin_row('{{data.dayIndex}}', '{{data.factIndex}}', array());
        echo '</script>';

        echo '<script type="text/html" id="tmpl-trekking-altitude-profile-row">';
        echo '<div class="trekking-altitude-profile-row" style="border:1px solid #ddd;padding:10px;margin-bottom:10px;">';
        echo '<p><label>Day Label</label><input type="text" class="widefat" name="trek_altitude_profile[{{data.index}}][day]" value="" placeholder="Day 1" /></p>';
        echo '<p><label>Place Name</label><input type="text" class="widefat" name="trek_altitude_profile[{{data.index}}][place]" value="" placeholder="Namche Bazaar" /></p>';
        echo '<p><label>Altitude (m)</label><input type="number" class="widefat" min="0" step="1" name="trek_altitude_profile[{{data.index}}][altitude_m]" value="" /></p>';
        echo '<button type="button" class="button trekking-remove-altitude-profile-row">Remove Point</button>';
        echo '</div>';
        echo '</script>';

        echo '<script type="text/html" id="tmpl-trekking-equipment-row">';
        echo '<div class="trekking-equipment-row">';
        echo '<p><label><strong>Heading</strong></label><input type="text" class="widefat" name="trek_equipment_sections[{{data.index}}][heading]" value="" /></p>';
        echo '<p>';
        echo '<input type="hidden" class="trekking-equipment-image-id" name="trek_equipment_sections[{{data.index}}][image_id]" value="" />';
        echo '<button type="button" class="button button-secondary trekking-select-equipment-image">Select Section Image</button> ';
        echo '<button type="button" class="button trekking-clear-equipment-image">Clear Image</button>';
        echo '</p>';
        echo '<div class="trekking-equipment-image-preview"></div>';
        echo '<p><label><strong>Items (one per line)</strong></label><textarea class="widefat" rows="5" name="trek_equipment_sections[{{data.index}}][items_text]"></textarea></p>';
        echo '<p><button type="button" class="button trekking-remove-equipment-row">Remove Section</button></p>';
        echo '</div>';
        echo '</script>';

        echo '<script type="text/html" id="tmpl-trekking-group-pricing-row">';
        echo '<div class="trekking-group-pricing-row" style="border:1px solid #ddd;padding:10px;margin-bottom:10px;">';
        echo '<p><label><strong>Min People</strong></label><input type="number" class="widefat" min="1" step="1" name="trek_group_pricing[{{data.index}}][min_people]" value="" /></p>';
        echo '<p><label><strong>Max People</strong> <small>(optional)</small></label><input type="number" class="widefat" min="1" step="1" name="trek_group_pricing[{{data.index}}][max_people]" value="" /></p>';
        echo '<p><label><strong>Price Per Person (USD)</strong></label><input type="number" class="widefat" min="0" step="0.01" name="trek_group_pricing[{{data.index}}][price_per_person]" value="" /></p>';
        echo '<button type="button" class="button trekking-remove-group-pricing-row">Remove Group Price</button>';
        echo '</div>';
        echo '</script>';

        echo '<script type="text/html" id="tmpl-trekking-trip-fact-row">';
        echo '<div class="trekking-trip-fact-row">';
        echo '<p><label><strong>Label</strong></label><input type="text" class="widefat" name="trek_trip_facts[{{data.index}}][label]" value="" placeholder="Duration" /></p>';
        echo '<p><label><strong>Value</strong></label><input type="text" class="widefat" name="trek_trip_facts[{{data.index}}][value]" value="" placeholder="14 Days" /></p>';
        echo '<p><label><strong>Icon Class</strong> <small>(optional)</small></label><input type="text" class="widefat" name="trek_trip_facts[{{data.index}}][icon_class]" value="" placeholder="dashicons dashicons-clock" /></p>';
        echo '<button type="button" class="button trekking-remove-trip-fact-row">Remove Fact</button>';
        echo '</div>';
        echo '</script>';

        echo '<script type="text/html" id="tmpl-trekking-badge-row">';
        echo '<div class="trekking-badge-row">';
        echo '<p><label><strong>Badge Label</strong></label><input type="text" class="widefat" name="trek_badges[{{data.index}}][label]" value="" placeholder="Exclusive" /></p>';
        echo '<p><label><strong>CSS Class</strong> <small>(optional)</small></label><input type="text" class="widefat" name="trek_badges[{{data.index}}][class_name]" value="" placeholder="trekking-badge-exclusive" /></p>';
        echo '<button type="button" class="button trekking-remove-badge-row">Remove Badge</button>';
        echo '</div>';
        echo '</script>';
    }

    public static function render_testimonial_meta_box($post)
    {
        wp_nonce_field('trekking_meta_nonce', 'trekking_meta_nonce');

        echo '<p><strong>Use these fields for the testimonial card:</strong></p>';
        echo '<ul style="margin-top:0;">';
        echo '<li><strong>Title</strong>: client name (for example: Sophia Macpherson)</li>';
        echo '<li><strong>Content</strong>: testimonial quote text</li>';
        echo '<li><strong>Featured image</strong>: client photo/avatar</li>';
        echo '</ul>';

        echo '<div class="trekking-meta-grid">';
        self::render_field('testimonial_location', $post->ID, 'testimonial');
        self::render_field('testimonial_rating', $post->ID, 'testimonial');
        echo '</div>';
    }

    private static function render_itinerary_admin_row($index, $row)
    {
        $row = is_array($row) ? $row : array();
        $day = isset($row['day']) ? (string) $row['day'] : '';
        $title = isset($row['title']) ? (string) $row['title'] : '';
        $subtitle = isset($row['subtitle']) ? (string) $row['subtitle'] : '';
        $altitude_m = isset($row['altitude_m']) && (int) $row['altitude_m'] > 0 ? (string) (int) $row['altitude_m'] : '';
        $description = isset($row['description']) ? (string) $row['description'] : '';
        $facts = isset($row['facts']) && is_array($row['facts']) ? $row['facts'] : array();
        $tags = isset($row['tags']) && is_array($row['tags']) ? $row['tags'] : array();
        $tags_text = implode("\n", array_map('sanitize_text_field', $tags));
        $image_id = isset($row['image_id']) ? absint($row['image_id']) : 0;
        $image_url = $image_id > 0 ? wp_get_attachment_image_url($image_id, 'thumbnail') : '';
        $gallery_ids = isset($row['gallery_ids']) && is_array($row['gallery_ids']) ? array_map('absint', $row['gallery_ids']) : array();
        $gallery_ids = array_values(array_filter($gallery_ids));
        $gallery_value = implode(',', $gallery_ids);

        if (empty($facts)) {
            $facts[] = array('label' => '', 'value' => '', 'icon_class' => '');
        }

        echo '<div class="trekking-itinerary-row" data-index="' . esc_attr((string) $index) . '">';
        echo '<div class="trekking-itinerary-admin-grid">';
        echo '<p><label><strong>Day Label</strong></label><input type="text" class="widefat" name="trek_itinerary[' . esc_attr((string) $index) . '][day]" value="' . esc_attr($day) . '" placeholder="01 or Day 1" /></p>';
        echo '<p><label><strong>Title</strong></label><input type="text" class="widefat" name="trek_itinerary[' . esc_attr((string) $index) . '][title]" value="' . esc_attr($title) . '" placeholder="Arrival in Kathmandu" /></p>';
        echo '<p><label><strong>Short Intro</strong></label><input type="text" class="widefat" name="trek_itinerary[' . esc_attr((string) $index) . '][subtitle]" value="' . esc_attr($subtitle) . '" placeholder="Meet the team and prepare your gear." /></p>';
        echo '<p><label><strong>Altitude (m)</strong></label><input type="number" class="widefat" min="0" step="1" name="trek_itinerary[' . esc_attr((string) $index) . '][altitude_m]" value="' . esc_attr($altitude_m) . '" placeholder="1400" /></p>';
        echo '</div>';

        echo '<p><label><strong>Main Description</strong></label><textarea class="widefat" rows="4" name="trek_itinerary[' . esc_attr((string) $index) . '][description]" placeholder="Detailed day description...">' . esc_textarea($description) . '</textarea></p>';

        echo '<div class="trekking-itinerary-facts-admin">';
        echo '<h5>Day Facts</h5>';
        echo '<div class="trekking-itinerary-fact-rows">';
        foreach ($facts as $fact_index => $fact) {
            self::render_itinerary_fact_admin_row($index, $fact_index, $fact);
        }
        echo '</div>';
        echo '<p><button type="button" class="button button-secondary trekking-add-itinerary-fact-row">Add Day Fact</button></p>';
        echo '</div>';

        echo '<p><label><strong>Tags / Chips</strong> <small>(one per line)</small></label><textarea class="widefat" rows="3" name="trek_itinerary[' . esc_attr((string) $index) . '][tags_text]" placeholder="Airport transfer&#10;Trip briefing">' . esc_textarea($tags_text) . '</textarea></p>';

        echo '<div class="trekking-itinerary-media-admin">';
        echo '<div>';
        echo '<p><label><strong>Main Image</strong></label><br/>';
        echo '<input type="hidden" class="trekking-itinerary-image-id" name="trek_itinerary[' . esc_attr((string) $index) . '][image_id]" value="' . esc_attr((string) $image_id) . '" />';
        echo '<button type="button" class="button button-secondary trekking-select-itinerary-image">Select Main Image</button> ';
        echo '<button type="button" class="button trekking-clear-itinerary-image">Clear Image</button></p>';
        echo '<div class="trekking-itinerary-image-preview">';
        if ($image_url) {
            echo '<img src="' . esc_url($image_url) . '" alt="" />';
        }
        echo '</div>';
        echo '</div>';

        echo '<div>';
        echo '<p><label><strong>Gallery Images</strong></label><br/>';
        echo '<input type="hidden" class="trekking-itinerary-gallery-ids" name="trek_itinerary[' . esc_attr((string) $index) . '][gallery_ids]" value="' . esc_attr($gallery_value) . '" />';
        echo '<button type="button" class="button button-secondary trekking-select-itinerary-gallery">Select Gallery Images</button> ';
        echo '<button type="button" class="button trekking-clear-itinerary-gallery">Clear Gallery</button></p>';
        echo '<div class="trekking-itinerary-gallery-preview">';
        foreach ($gallery_ids as $gallery_id) {
            $thumb = wp_get_attachment_image_url($gallery_id, 'thumbnail');
            if ($thumb) {
                echo '<img src="' . esc_url($thumb) . '" data-id="' . esc_attr((string) $gallery_id) . '" alt="" />';
            }
        }
        echo '</div>';
        echo '</div>';
        echo '</div>';

        echo '<button type="button" class="button trekking-remove-row">Remove Day</button>';
        echo '</div>';
    }

    private static function render_itinerary_fact_admin_row($day_index, $fact_index, $fact)
    {
        $fact = is_array($fact) ? $fact : array();
        $label = isset($fact['label']) ? (string) $fact['label'] : '';
        $value = isset($fact['value']) ? (string) $fact['value'] : '';
        $icon_class = isset($fact['icon_class']) ? (string) $fact['icon_class'] : '';

        echo '<div class="trekking-itinerary-fact-row">';
        echo '<p><label><strong>Label</strong></label><input type="text" class="widefat" name="trek_itinerary[' . esc_attr((string) $day_index) . '][facts][' . esc_attr((string) $fact_index) . '][label]" value="' . esc_attr($label) . '" placeholder="Location" /></p>';
        echo '<p><label><strong>Value</strong></label><input type="text" class="widefat" name="trek_itinerary[' . esc_attr((string) $day_index) . '][facts][' . esc_attr((string) $fact_index) . '][value]" value="' . esc_attr($value) . '" placeholder="Kathmandu" /></p>';
        echo '<p><label><strong>Icon Class</strong> <small>(optional)</small></label><input type="text" class="widefat" name="trek_itinerary[' . esc_attr((string) $day_index) . '][facts][' . esc_attr((string) $fact_index) . '][icon_class]" value="' . esc_attr($icon_class) . '" placeholder="dashicons dashicons-location" /></p>';
        echo '<button type="button" class="button trekking-remove-itinerary-fact-row">Remove Fact</button>';
        echo '</div>';
    }

    public static function save_all_meta($post_id, $post)
    {
        if (!isset($_POST['trekking_meta_nonce']) || !wp_verify_nonce($_POST['trekking_meta_nonce'], 'trekking_meta_nonce')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $post_type = $post->post_type;

        if (isset(self::$meta_schema[$post_type])) {
            foreach (self::$meta_schema[$post_type] as $key => $config) {
                $raw = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : null;
                $value = self::sanitize_field_value($config['type'], $raw);

                if ($config['type'] === 'checkbox') {
                    update_post_meta($post_id, $key, $value ? '1' : '0');
                } else {
                    update_post_meta($post_id, $key, $value);
                }
            }
        }

        if ($post_type === 'trek') {
            self::save_trek_additional_meta($post_id);
        }
    }

    private static function save_trek_additional_meta($post_id)
    {
        delete_post_meta($post_id, 'trek_best_season_text');

        $overview = isset($_POST['trek_overview']) ? wp_kses_post(wp_unslash($_POST['trek_overview'])) : '';
        update_post_meta($post_id, 'trek_overview', $overview);
        delete_post_meta($post_id, 'trek_reviews');

        $simple_textareas = array(
            'trek_highlights_intro',
            'trek_highlights',
            'trek_cost_includes',
            'trek_cost_excludes',
        );

        foreach ($simple_textareas as $key) {
            $value = isset($_POST[$key]) ? sanitize_textarea_field(wp_unslash($_POST[$key])) : '';
            update_post_meta($post_id, $key, $value);
        }

        $map_raw = isset($_POST['trek_map_embed']) ? trim((string) wp_unslash($_POST['trek_map_embed'])) : '';
        $map_raw = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $map_raw);
        $map_value = '';
        if ($map_raw !== '') {
            if (stripos($map_raw, '<iframe') !== false) {
                $allowed_iframe = array(
                    'iframe' => array(
                        'src' => true,
                        'width' => true,
                        'height' => true,
                        'frameborder' => true,
                        'allow' => true,
                        'allowfullscreen' => true,
                        'loading' => true,
                        'referrerpolicy' => true,
                        'title' => true,
                    ),
                );
                $map_value = trim((string) wp_kses($map_raw, $allowed_iframe));
            } else {
                $map_value = esc_url_raw($map_raw);
            }
        }
        update_post_meta($post_id, 'trek_map_embed', $map_value);

        $highlights_title = isset($_POST['trek_highlights_title']) ? sanitize_text_field(wp_unslash($_POST['trek_highlights_title'])) : '';
        update_post_meta($post_id, 'trek_highlights_title', $highlights_title);

        $video_raw = isset($_POST['trek_video_url']) ? trim((string) wp_unslash($_POST['trek_video_url'])) : '';
        $video_raw = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $video_raw);
        $video_value = '';

        if ($video_raw !== '') {
            if (stripos($video_raw, '<iframe') !== false) {
                $allowed_iframe = array(
                    'iframe' => array(
                        'src' => true,
                        'width' => true,
                        'height' => true,
                        'frameborder' => true,
                        'allow' => true,
                        'allowfullscreen' => true,
                        'loading' => true,
                        'referrerpolicy' => true,
                        'title' => true,
                    ),
                );
                $video_value = trim((string) wp_kses($video_raw, $allowed_iframe));
            } else {
                $video_value = esc_url_raw($video_raw);
            }
        }

        update_post_meta($post_id, 'trek_video_url', $video_value);

        $gallery_raw = isset($_POST['trek_gallery_ids']) ? wp_unslash($_POST['trek_gallery_ids']) : '';
        $gallery_ids = self::normalize_gallery_ids($gallery_raw);
        update_post_meta($post_id, 'trek_slider_image_ids', $gallery_ids);
        update_post_meta($post_id, 'trek_gallery_ids', $gallery_ids);

        $clean_itinerary = array();
        $itinerary_rows = isset($_POST['trek_itinerary']) ? wp_unslash($_POST['trek_itinerary']) : array();

        if (is_array($itinerary_rows)) {
            foreach ($itinerary_rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $day = isset($row['day']) ? sanitize_text_field((string) $row['day']) : '';
                $title = isset($row['title']) ? sanitize_text_field((string) $row['title']) : '';
                $subtitle = isset($row['subtitle']) ? sanitize_text_field((string) $row['subtitle']) : '';
                $altitude_m = isset($row['altitude_m']) ? absint($row['altitude_m']) : 0;
                $description = isset($row['description']) ? wp_kses_post((string) $row['description']) : '';
                $facts = isset($row['facts']) ? self::normalize_itinerary_fact_rows($row['facts']) : array();
                $tags = self::normalize_text_lines(isset($row['tags_text']) ? (string) $row['tags_text'] : (isset($row['tags']) ? $row['tags'] : array()));
                $image_id = isset($row['image_id']) ? absint($row['image_id']) : 0;
                $gallery_ids = isset($row['gallery_ids']) ? self::normalize_gallery_ids($row['gallery_ids']) : array();

                if ($day === '' && $title === '' && $subtitle === '' && $altitude_m <= 0 && trim(wp_strip_all_tags($description)) === '' && empty($facts) && empty($tags) && $image_id <= 0 && empty($gallery_ids)) {
                    continue;
                }

                $clean_itinerary[] = array(
                    'day' => $day,
                    'title' => $title,
                    'subtitle' => $subtitle,
                    'altitude_m' => $altitude_m,
                    'description' => $description,
                    'facts' => $facts,
                    'tags' => $tags,
                    'image_id' => $image_id,
                    'gallery_ids' => $gallery_ids,
                );
            }
        }

        update_post_meta($post_id, 'trek_itinerary', $clean_itinerary);

        $clean_altitude_profile = array();
        $altitude_profile_rows = isset($_POST['trek_altitude_profile']) ? wp_unslash($_POST['trek_altitude_profile']) : array();

        if (is_array($altitude_profile_rows)) {
            foreach ($altitude_profile_rows as $row) {
                $day = isset($row['day']) ? sanitize_text_field((string) $row['day']) : '';
                $place = isset($row['place']) ? sanitize_text_field((string) $row['place']) : '';
                $altitude_m = isset($row['altitude_m']) ? (int) $row['altitude_m'] : 0;

                if ($day === '' && $place === '' && $altitude_m <= 0) {
                    continue;
                }

                $clean_altitude_profile[] = array(
                    'day' => $day,
                    'place' => $place,
                    'altitude_m' => max(0, $altitude_m),
                );
            }
        }

        update_post_meta($post_id, 'trek_altitude_profile', $clean_altitude_profile);

        $group_pricing_rows = isset($_POST['trek_group_pricing']) ? wp_unslash($_POST['trek_group_pricing']) : array();
        $clean_group_pricing = self::normalize_group_pricing_rows($group_pricing_rows);
        update_post_meta($post_id, 'trek_group_pricing', $clean_group_pricing);

        if (isset($_POST['trek_trip_facts_submitted'])) {
            $trip_fact_rows = isset($_POST['trek_trip_facts']) ? wp_unslash($_POST['trek_trip_facts']) : array();
            $clean_trip_facts = self::normalize_trip_fact_rows($trip_fact_rows);
            update_post_meta($post_id, 'trek_trip_facts', $clean_trip_facts);
            update_post_meta($post_id, 'trek_trip_facts_customized', '1');
        }

        if (isset($_POST['trek_badges_submitted'])) {
            $badge_rows = isset($_POST['trek_badges']) ? wp_unslash($_POST['trek_badges']) : array();
            $clean_badges = self::normalize_badge_rows($badge_rows);
            update_post_meta($post_id, 'trek_badges', $clean_badges);
            update_post_meta($post_id, 'trek_badges_customized', '1');
            update_post_meta($post_id, 'trek_featured', self::badges_include_label($clean_badges, 'featured') ? '1' : '0');
        }

        $clean_equipment = array();
        $equipment_rows = isset($_POST['trek_equipment_sections']) ? wp_unslash($_POST['trek_equipment_sections']) : array();

        if (is_array($equipment_rows)) {
            foreach ($equipment_rows as $row) {
                $heading = isset($row['heading']) ? sanitize_text_field($row['heading']) : '';
                $image_id = isset($row['image_id']) ? absint($row['image_id']) : 0;
                $items_text = isset($row['items_text']) ? (string) $row['items_text'] : '';

                $items = preg_split("/\r\n|\n|\r/", $items_text);
                $items = is_array($items) ? $items : array();
                $clean_items = array();

                foreach ($items as $item) {
                    $clean_item = sanitize_text_field($item);
                    if ($clean_item !== '') {
                        $clean_items[] = $clean_item;
                    }
                }

                if ($heading === '' && $image_id <= 0 && empty($clean_items)) {
                    continue;
                }

                $clean_equipment[] = array(
                    'heading' => $heading,
                    'image_id' => $image_id,
                    'items' => $clean_items,
                );
            }
        }

        update_post_meta($post_id, 'trek_equipment_sections', $clean_equipment);
    }

    private static function get_default_trip_fact_rows($post_id)
    {
        $post_id = (int) $post_id;
        $rows = array();

        $days = (int) get_post_meta($post_id, 'trek_duration', true);
        $nights = (int) get_post_meta($post_id, 'trek_duration_nights', true);
        $duration = '';
        if ($days > 0) {
            $duration = $nights > 0
                ? sprintf('%d Days / %d Nights', $days, $nights)
                : sprintf('%d Days', $days);
        }

        self::add_default_trip_fact($rows, 'Duration', $duration, 'trek-icon-duration');

        $difficulty_terms = get_the_terms($post_id, 'trek_difficulty');
        if (!is_wp_error($difficulty_terms) && !empty($difficulty_terms)) {
            self::add_default_trip_fact($rows, 'Difficulty', implode(', ', wp_list_pluck($difficulty_terms, 'name')), 'trek-icon-difficulty');
        }

        $altitude = (int) get_post_meta($post_id, 'trek_max_altitude', true);
        self::add_default_trip_fact($rows, 'Max Altitude', $altitude > 0 ? $altitude . ' m' : '', 'trek-icon-altitude');

        $price = (float) get_post_meta($post_id, 'trek_price', true);
        self::add_default_trip_fact($rows, 'Price From', $price > 0 ? '$' . number_format($price, 0) : '', 'trek-icon-price');

        $group_size = (int) get_post_meta($post_id, 'trek_group_size', true);
        self::add_default_trip_fact($rows, 'Group Size', $group_size > 0 ? $group_size . ' Pax' : '', 'trek-icon-group');
        self::add_default_trip_fact($rows, 'Start Location', get_post_meta($post_id, 'trek_start_location', true), 'trek-icon-start');
        self::add_default_trip_fact($rows, 'End Location', get_post_meta($post_id, 'trek_end_location', true), 'trek-icon-end');

        $accommodation = get_post_meta($post_id, 'trek_accommodation', true);
        self::add_default_trip_fact($rows, 'Accommodation', $accommodation ? ucwords(str_replace('-', ' ', (string) $accommodation)) : '', 'trek-icon-accommodation');

        $meal_plan = get_post_meta($post_id, 'trek_meal_plan', true);
        self::add_default_trip_fact($rows, 'Meal Plan', $meal_plan ? ucwords(str_replace('-', ' ', (string) $meal_plan)) : '', 'trek-icon-meals');
        self::add_default_trip_fact($rows, 'Transport', get_post_meta($post_id, 'trek_transport', true), 'trek-icon-transport');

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

    private static function render_field($key, $post_id, $post_type)
    {
        if (!isset(self::$meta_schema[$post_type][$key])) {
            return;
        }

        $config = self::$meta_schema[$post_type][$key];
        $value = get_post_meta($post_id, $key, true);

        echo '<p><label for="' . esc_attr($key) . '"><strong>' . esc_html($config['label']) . '</strong></label><br/>';

        if ($config['type'] === 'select') {
            echo '<select class="widefat" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '">';
            foreach ($config['options'] as $option_value => $label) {
                echo '<option value="' . esc_attr($option_value) . '" ' . selected((string) $value, (string) $option_value, false) . '>' . esc_html($label) . '</option>';
            }
            echo '</select></p>';
            return;
        }

        if ($config['type'] === 'checkbox') {
            echo '<label><input type="checkbox" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="1" ' . checked((string) $value, '1', false) . ' /> ' . esc_html($config['label']) . '</label></p>';
            return;
        }

        $input_type = in_array($config['type'], array('number', 'url'), true) ? $config['type'] : 'text';
        echo '<input type="' . esc_attr($input_type) . '" class="widefat" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="' . esc_attr((string) $value) . '"';

        if ($input_type === 'number') {
            if (isset($config['min'])) {
                echo ' min="' . esc_attr((string) $config['min']) . '"';
            }
            if (isset($config['step'])) {
                echo ' step="' . esc_attr((string) $config['step']) . '"';
            }
        }

        echo ' /></p>';
    }

    private static function sanitize_field_value($type, $raw)
    {
        if ($type === 'number') {
            if ($raw === null || $raw === '') {
                return 0;
            }

            if (strpos((string) $raw, '.') !== false) {
                return (float) $raw;
            }

            return (int) $raw;
        }

        if ($type === 'checkbox') {
            return $raw === '1' || $raw === 1 || $raw === true;
        }

        if ($type === 'url') {
            return $raw ? esc_url_raw((string) $raw) : '';
        }

        if ($type === 'select') {
            return sanitize_text_field((string) $raw);
        }

        return $raw ? sanitize_text_field((string) $raw) : '';
    }

    private static function normalize_group_pricing_rows($rows)
    {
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

            if ($label === '' && $value === '' && $icon_class === '') {
                continue;
            }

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

    private static function normalize_itinerary_fact_rows($rows)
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

            if ($label === '' && $value === '' && $icon_class === '') {
                continue;
            }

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

    private static function normalize_text_lines($value)
    {
        if (is_array($value)) {
            $lines = $value;
        } else {
            $lines = preg_split("/\r\n|\n|\r/", (string) $value);
        }

        $lines = is_array($lines) ? $lines : array();
        $clean_lines = array();

        foreach ($lines as $line) {
            $line = sanitize_text_field((string) $line);
            if ($line !== '') {
                $clean_lines[] = $line;
            }
        }

        return array_values(array_unique($clean_lines));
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
            $class_name = isset($row['class_name']) ? self::sanitize_class_list((string) $row['class_name']) : '';

            if ($label === '') {
                continue;
            }

            $clean_rows[] = array(
                'label' => $label,
                'class_name' => $class_name,
            );
        }

        return $clean_rows;
    }

    private static function badges_include_label($badges, $label)
    {
        if (!is_array($badges)) {
            return false;
        }

        $needle = sanitize_title((string) $label);

        foreach ($badges as $badge) {
            if (!is_array($badge) || empty($badge['label'])) {
                continue;
            }

            if (sanitize_title((string) $badge['label']) === $needle) {
                return true;
            }
        }

        return false;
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

    private static function normalize_gallery_ids($gallery)
    {
        if (is_array($gallery)) {
            $ids = $gallery;
        } else {
            $ids = explode(',', (string) $gallery);
        }

        $clean_ids = array();

        foreach ($ids as $id) {
            $clean_id = (int) $id;
            if ($clean_id > 0) {
                $clean_ids[] = $clean_id;
            }
        }

        return array_values(array_unique($clean_ids));
    }
}
