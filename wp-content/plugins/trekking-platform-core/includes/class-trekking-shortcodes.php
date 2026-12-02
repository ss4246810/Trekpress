<?php

if (!defined('ABSPATH')) {
    exit;
}

class Trekking_Shortcodes
{
    public static function register()
    {
        add_shortcode('trek_list', array(__CLASS__, 'render_trek_list'));
        add_shortcode('trek_booking_form', array(__CLASS__, 'render_booking_form'));
        add_shortcode('trek_departures', array(__CLASS__, 'render_departures'));
        add_shortcode('trek_testimonials', array(__CLASS__, 'render_testimonials'));
        add_shortcode('trek_card', array(__CLASS__, 'render_trek_card'));
    }

    public static function render_trek_list($atts)
    {
        $a = shortcode_atts(array(
            'limit' => 6,
            'region' => '',
            'difficulty' => '',
            'featured' => '',
            'badge' => '',
            'destination_id' => '',
        ), $atts);

        $args = array(
            'post_type' => 'trek',
            'post_status' => 'publish',
            'posts_per_page' => (int) $a['limit'],
            'meta_key' => 'trek_display_order',
            'orderby' => array(
                'meta_value_num' => 'ASC',
                'title' => 'ASC',
            ),
        );

        $tax_query = array();

        if (!empty($a['region'])) {
            $tax_query[] = array(
                'taxonomy' => 'trek_region',
                'field' => 'slug',
                'terms' => sanitize_text_field($a['region']),
            );
        }

        if (!empty($a['difficulty'])) {
            $tax_query[] = array(
                'taxonomy' => 'trek_difficulty',
                'field' => 'slug',
                'terms' => sanitize_text_field($a['difficulty']),
            );
        }

        if (!empty($tax_query)) {
            $args['tax_query'] = $tax_query;
        }

        $meta_query = array();

        if ($a['featured'] === '1' || $a['featured'] === 'true') {
            $meta_query[] = array(
                'key' => 'trek_featured',
                'value' => '1',
                'compare' => '=',
            );
        }

        if (!empty($a['badge'])) {
            $meta_query[] = array(
                'key' => 'trek_badges',
                'value' => sanitize_text_field($a['badge']),
                'compare' => 'LIKE',
            );
        }

        if (!empty($a['destination_id'])) {
            // Relational connection. We fetch the post or check taxonomies. Let's support meta check if set
            $meta_query[] = array(
                'key' => 'trek_destination_ids',
                'value' => (int) $a['destination_id'],
                'compare' => 'LIKE', // since it can be stored as serialized/array or comma-separated
            );
        }

        if (!empty($meta_query)) {
            $args['meta_query'] = $meta_query;
        }

        $query = new WP_Query($args);

        ob_start();

        if ($query->have_posts()) {
            echo '<div class="trekking-grid">';
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();
                $price = trekking_get_trek_price($post_id);
                $duration = trekking_get_trek_duration($post_id);
                $difficulty = trekking_get_trek_difficulty($post_id);
                $image = get_the_post_thumbnail_url($post_id, 'medium_large');
                if (!$image) {
                    $image = TREKKING_URL . 'assets/images/placeholder.svg';
                }

                echo '<article class="trekking-card">';
                echo '  <div class="trekking-card-image" style="background-image: url(' . esc_url($image) . ');">';
                trekking_render_trek_badges($post_id);
                echo '  </div>';
                echo '  <div class="trekking-card-content">';
                echo '    <h3 class="trekking-card-title"><a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a></h3>';
                echo '    <div class="trekking-card-meta">';
                if ($duration) {
                    echo '      <span class="trekking-card-meta-item"><i class="trek-icon-duration"></i> ' . esc_html($duration) . '</span>';
                }
                if ($difficulty) {
                    echo '      <span class="trekking-card-meta-item"><i class="trek-icon-difficulty"></i> ' . esc_html($difficulty) . '</span>';
                }
                echo '    </div>';
                echo '    <div class="trekking-card-footer">';
                echo '      <div class="trekking-card-price">';
                echo '        <span class="trekking-price-label">' . esc_html__('From', 'trekking-platform-core') . '</span>';
                echo '        <span class="trekking-price-amount">' . esc_html($price) . '</span>';
                echo '      </div>';
                echo '      <a href="' . esc_url(get_permalink()) . '" class="trekking-button trekking-button-outline">' . esc_html__('View Details', 'trekking-platform-core') . '</a>';
                echo '    </div>';
                echo '  </div>';
                echo '</article>';
            }
            echo '</div>';
            wp_reset_postdata();
        } else {
            echo '<p class="trekking-no-posts">' . esc_html__('No treks found matching your criteria.', 'trekking-platform-core') . '</p>';
        }

        return ob_get_clean();
    }

    public static function render_booking_form($atts)
    {
        $a = shortcode_atts(array(
            'trek_id' => '',
        ), $atts);

        $trek_id = !empty($a['trek_id']) ? (int) $a['trek_id'] : (int) get_the_ID();

        // Check if the current post is actually a trek
        if (get_post_type($trek_id) !== 'trek') {
            // If not, let's see if we can get the first trek to pre-populate, or let the user choose
            $trek_id = 0;
        }

        ob_start();

        $template_file = Trekking_Template_Loader::find_template('booking-form-template.php');
        if ($template_file && file_exists($template_file)) {
            include $template_file;
        } else {
            echo '<p>' . esc_html__('Booking form template not found.', 'trekking-platform-core') . '</p>';
        }

        return ob_get_clean();
    }

    public static function render_departures($atts)
    {
        $a = shortcode_atts(array(
            'trek_id' => '',
        ), $atts);

        $trek_id = !empty($a['trek_id']) ? (int) $a['trek_id'] : get_the_ID();
        $departures = trekking_get_upcoming_departures($trek_id);

        ob_start();

        if (empty($departures)) {
            echo '<p class="trekking-no-departures">' . esc_html__('No upcoming group departures scheduled. Contact us for custom private dates.', 'trekking-platform-core') . '</p>';
            return ob_get_clean();
        }

        echo '<div class="trekking-table-responsive">';
        echo '<table class="trekking-table trekking-departures-table">';
        echo '  <thead>';
        echo '    <tr>';
        echo '      <th>' . esc_html__('Start Date', 'trekking-platform-core') . '</th>';
        echo '      <th>' . esc_html__('End Date', 'trekking-platform-core') . '</th>';
        echo '      <th>' . esc_html__('Availability', 'trekking-platform-core') . '</th>';
        echo '      <th>' . esc_html__('Price', 'trekking-platform-core') . '</th>';
        echo '      <th>' . esc_html__('Action', 'trekking-platform-core') . '</th>';
        echo '    </tr>';
        echo '  </thead>';
        echo '  <tbody>';

        foreach ($departures as $dep) {
            $formatted_start = date_i18n(get_option('date_format'), strtotime($dep['start_date']));
            $formatted_end = date_i18n(get_option('date_format'), strtotime($dep['end_date']));

            $status_class = 'trekking-status-' . esc_attr($dep['status']);
            $status_label = ucfirst($dep['status']);
            if ($dep['status'] === 'full') {
                $status_label = __('Full / Closed', 'trekking-platform-core');
            }

            $price = !empty($dep['price']) ? '$' . number_format((float) $dep['price'], 0) : trekking_get_trek_price($trek_id);

            echo '    <tr>';
            echo '      <td><strong>' . esc_html($formatted_start) . '</strong></td>';
            echo '      <td>' . esc_html($formatted_end) . '</td>';
            echo '      <td><span class="trekking-status-badge ' . $status_class . '">' . esc_html($status_label) . '</span></td>';
            echo '      <td><span class="trekking-departure-price">' . esc_html($price) . '</span></td>';
            echo '      <td>';
            if ($dep['status'] !== 'full') {
                // Link to scroll to booking form or redirect to booking page with parameters
                echo '        <a href="#booking" class="trekking-button trekking-button-sm trekking-select-departure" data-departure-id="' . esc_attr($dep['id']) . '" data-date="' . esc_attr($dep['start_date']) . '">' . esc_html__('Book Now', 'trekking-platform-core') . '</a>';
            } else {
                echo '        <button class="trekking-button trekking-button-sm" disabled>' . esc_html__('Closed', 'trekking-platform-core') . '</button>';
            }
            echo '      </td>';
            echo '    </tr>';
        }

        echo '  </tbody>';
        echo '</table>';
        echo '</div>';

        return ob_get_clean();
    }

    public static function render_testimonials($atts)
    {
        $a = shortcode_atts(array(
            'limit' => 3,
        ), $atts);

        $args = array(
            'post_type' => 'testimonial',
            'post_status' => 'publish',
            'posts_per_page' => (int) $a['limit'],
            'orderby' => 'date',
            'order' => 'DESC',
        );

        $query = new WP_Query($args);

        ob_start();

        if ($query->have_posts()) {
            echo '<div class="trekking-testimonials-container">';
            echo '<div class="trekking-testimonials-grid">';
            while ($query->have_posts()) {
                $query->the_post();
                $id = get_the_ID();
                $location = get_post_meta($id, 'testimonial_location', true);
                $rating = (int) get_post_meta($id, 'testimonial_rating', true);
                $avatar = get_the_post_thumbnail_url($id, 'thumbnail');
                if (!$avatar) {
                    // Generate a nice initials avatar or use placeholder
                    $avatar = TREKKING_URL . 'assets/images/user-placeholder.svg';
                }

                echo '  <div class="trekking-testimonial-card">';
                echo '    <div class="trekking-testimonial-rating">';
                for ($i = 1; $i <= 5; $i++) {
                    if ($i <= $rating) {
                        echo '<span class="trek-star checked">★</span>';
                    } else {
                        echo '<span class="trek-star">★</span>';
                    }
                }
                echo '    </div>';
                echo '    <blockquote class="trekking-testimonial-quote">';
                echo '      <p>' . wp_kses_post(get_the_content()) . '</p>';
                echo '    </blockquote>';
                echo '    <div class="trekking-testimonial-author">';
                echo '      <img src="' . esc_url($avatar) . '" alt="' . esc_attr(get_the_title()) . '" class="trekking-testimonial-avatar" />';
                echo '      <div class="trekking-testimonial-meta">';
                echo '        <cite class="trekking-testimonial-name">' . esc_html(get_the_title()) . '</cite>';
                if ($location) {
                    echo '        <span class="trekking-testimonial-location">' . esc_html($location) . '</span>';
                }
                echo '      </div>';
                echo '    </div>';
                echo '  </div>';
            }
            echo '</div>';
            echo '</div>';
            wp_reset_postdata();
        }

        return ob_get_clean();
    }

    public static function render_trek_card($atts)
    {
        $a = shortcode_atts(array(
            'id' => 0,
        ), $atts);

        $post_id = (int) $a['id'];
        if ($post_id <= 0) {
            $post_id = get_the_ID();
        }

        if (!$post_id || get_post_type($post_id) !== 'trek') {
            return '';
        }

        $price = trekking_get_trek_price($post_id);
        $duration = trekking_get_trek_duration($post_id);
        $difficulty = trekking_get_trek_difficulty($post_id);
        $image = get_the_post_thumbnail_url($post_id, 'medium_large');
        if (!$image) {
            $image = TREKKING_URL . 'assets/images/placeholder.svg';
        }

        ob_start();
        echo '<div class="trekking-single-card-container" style="max-width: 380px; margin: 15px auto 15px 0;">';
        echo '<article class="trekking-card" style="margin:0;">';
        echo '  <div class="trekking-card-image" style="background-image: url(' . esc_url($image) . ');">';
        trekking_render_trek_badges($post_id);
        echo '  </div>';
        echo '  <div class="trekking-card-content">';
        echo '    <h3 class="trekking-card-title"><a href="' . esc_url(get_permalink($post_id)) . '">' . esc_html(get_the_title($post_id)) . '</a></h3>';
        echo '    <div class="trekking-card-meta">';
        if ($duration) {
            echo '      <span class="trekking-card-meta-item"><i class="trek-icon-duration"></i> ' . esc_html($duration) . '</span>';
        }
        if ($difficulty) {
            echo '      <span class="trekking-card-meta-item"><i class="trek-icon-difficulty"></i> ' . esc_html($difficulty) . '</span>';
        }
        echo '    </div>';
        echo '    <div class="trekking-card-footer">';
        echo '      <div class="trekking-card-price">';
        echo '        <span class="trekking-price-label">' . esc_html__('From', 'trekking-platform-core') . '</span>';
        echo '        <span class="trekking-price-amount">' . esc_html($price) . '</span>';
        echo '      </div>';
        echo '      <a href="' . esc_url(get_permalink($post_id)) . '" class="trekking-button trekking-button-outline">' . esc_html__('View Details', 'trekking-platform-core') . '</a>';
        echo '    </div>';
        echo '  </div>';
        echo '</article>';
        echo '</div>';

        return ob_get_clean();
    }
}
