<?php

if (!defined('ABSPATH')) {
    exit;
}

class Trekking_Admin
{
    public static function register()
    {
        add_action('admin_menu', array(__CLASS__, 'register_menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
    }

    public static function register_menu()
    {
        add_menu_page(
            'Trek Framework',
            'Trek Framework',
            'edit_treks',
            'trekking-framework',
            array(__CLASS__, 'render_dashboard'),
            'dashicons-admin-site-alt3',
            25
        );

        add_submenu_page(
            'trekking-framework',
            'Dashboard',
            'Dashboard',
            'edit_treks',
            'trekking-framework',
            array(__CLASS__, 'render_dashboard')
        );

        self::move_dashboard_submenu_to_top();
    }

    private static function move_dashboard_submenu_to_top()
    {
        global $submenu;

        if (empty($submenu['trekking-framework']) || !is_array($submenu['trekking-framework'])) {
            return;
        }

        foreach ($submenu['trekking-framework'] as $index => $item) {
            if (!isset($item[2]) || $item[2] !== 'trekking-framework') {
                continue;
            }

            unset($submenu['trekking-framework'][$index]);
            array_unshift($submenu['trekking-framework'], $item);
            return;
        }
    }

    public static function render_dashboard()
    {
        $count_treks = self::count_content_records('trek');
        $count_destinations = self::count_content_records('destination');
        $count_departures = self::count_content_records('departure');
        $count_faqs = self::count_content_records('trek_faq');
        $count_testimonials = self::count_content_records('testimonial');
        $count_bookings = self::count_content_records('trek_booking');

        $is_imported = isset($_GET['demo_imported']) && $_GET['demo_imported'] === '1';
        $removed_count = isset($_GET['demo_removed']) ? absint($_GET['demo_removed']) : null;
        $demo_counts = class_exists('Trekking_Trek_Demo_Importer') ? Trekking_Trek_Demo_Importer::get_demo_counts() : array('total' => 0, 'posts' => array(), 'terms' => 0);
        $has_demo_data = !empty($demo_counts['total']);

        echo '<div class="wrap trekking-dashboard">';

        echo '<h1>Trek Framework</h1>';
        echo '<p class="trekking-dashboard-intro">Overview of the trekking content model. Check how much content exists, open each CPT list, add new records, and manage demo data.</p>';

        echo '<div class="trekking-dashboard-actions">';
        if (current_user_can('manage_options')) {
            echo '<a class="button" href="' . esc_url(admin_url('options-general.php?page=trekpress-company-details')) . '">' . esc_html__('Shared company details', 'trekking-platform-core') . '</a>';
        }
        if (current_user_can('edit_theme_options')) {
            $appearance = wp_is_block_theme() ? 'site-editor.php' : 'customize.php';
            $menus = wp_is_block_theme() ? 'site-editor.php' : 'nav-menus.php';
            echo '<a class="button" href="' . esc_url(admin_url($appearance)) . '">' . esc_html__('Homepage Sections & appearance', 'trekking-platform-core') . '</a>';
            echo '<a class="button" href="' . esc_url(admin_url($menus)) . '">' . esc_html__('Edit navigation', 'trekking-platform-core') . '</a>';
        }
        echo '</div>';
        echo '<p class="description">' . esc_html__('Centralized editing: use Homepage Sections (Customize → TrekPress Sections → Homepage Sections) for homepage selection/order, native Trek/Destination/Departure editors below for trek content, and Settings → TrekPress Company Details for shared company info without duplicate fields.', 'trekking-platform-core') . '</p>';

        if ($is_imported) {
            echo '<div class="notice notice-success is-dismissible">';
            echo '<p><strong>Demo data imported.</strong> The importer created or updated demo treks, destinations, departures, FAQ sets, testimonials, bookings, taxonomy terms, and generated media.</p>';
            echo '</div>';
        }

        if ($removed_count !== null) {
            echo '<div class="notice notice-success is-dismissible">';
            echo '<p><strong>Demo data removed.</strong> Deleted ' . esc_html((string) $removed_count) . ' tagged demo records.</p>';
            echo '</div>';
        }

        echo '<div class="trekking-dashboard-stats">';

        $stats = array(
            array('label' => 'Treks', 'count' => $count_treks, 'description' => 'Main trek package pages.', 'url' => admin_url('edit.php?post_type=trek'), 'add_url' => admin_url('post-new.php?post_type=trek'), 'add_cap' => 'edit_treks', 'icon' => 'dashicons-palmtree', 'color' => '#3b82f6'),
            array('label' => 'Destinations', 'count' => $count_destinations, 'description' => 'Regions, countries, and landing pages.', 'url' => admin_url('edit.php?post_type=destination'), 'add_url' => admin_url('post-new.php?post_type=destination'), 'add_cap' => 'edit_destinations', 'icon' => 'dashicons-location-alt', 'color' => '#10b981'),
            array('label' => 'Departures', 'count' => $count_departures, 'description' => 'Fixed dates linked to treks.', 'url' => admin_url('edit.php?post_type=departure'), 'add_url' => admin_url('post-new.php?post_type=departure'), 'add_cap' => 'edit_departures', 'icon' => 'dashicons-calendar-alt', 'color' => '#f59e0b'),
            array('label' => 'FAQs', 'count' => $count_faqs, 'description' => 'Question sets linked to treks.', 'url' => admin_url('edit.php?post_type=trek_faq'), 'add_url' => admin_url('post-new.php?post_type=trek_faq'), 'add_cap' => 'edit_trek_faqs', 'icon' => 'dashicons-editor-help', 'color' => '#8b5cf6'),
            array('label' => 'Testimonials', 'count' => $count_testimonials, 'description' => 'Guest reviews and quotes.', 'url' => admin_url('edit.php?post_type=testimonial'), 'add_url' => admin_url('post-new.php?post_type=testimonial'), 'add_cap' => 'edit_testimonials', 'icon' => 'dashicons-format-quote', 'color' => '#ec4899'),
            array('label' => 'Bookings', 'count' => $count_bookings, 'description' => 'Submitted booking requests.', 'url' => admin_url('edit.php?post_type=trek_booking'), 'add_url' => admin_url('post-new.php?post_type=trek_booking'), 'add_cap' => 'edit_trek_bookings', 'icon' => 'dashicons-book-alt', 'color' => '#06b6d4'),
        );

        foreach ($stats as $stat) {
            if ($stat['label'] === 'Bookings' && !current_user_can('edit_trek_bookings')) {
                continue;
            }
            echo '<div class="trekking-dashboard-stat" style="--trekking-stat-color:' . esc_attr($stat['color']) . ';">';
            echo '<div class="trekking-dashboard-stat-head">';
            echo '<span class="dashicons ' . esc_attr($stat['icon']) . '"></span>';
            echo '<span>' . esc_html($stat['label']) . '</span>';
            echo '</div>';
            echo '<div class="trekking-dashboard-stat-count">' . esc_html((string) $stat['count']) . '</div>';
            echo '<p class="trekking-dashboard-stat-description">' . esc_html($stat['description']) . '</p>';
            echo '<div class="trekking-dashboard-stat-actions">';
            echo '<a class="button button-secondary" href="' . esc_url($stat['url']) . '">View</a>';
            if (current_user_can($stat['add_cap'])) {
                echo '<a class="button button-primary" href="' . esc_url($stat['add_url']) . '">Add New</a>';
            }
            echo '</div>';
            echo '</div>';
        }

        echo '</div>';

        echo '<div class="trekking-dashboard-grid">';
        echo '<section class="trekking-dashboard-panel">';
        echo '<h2>Demo Data</h2>';
        echo '<p>Import a rich demo catalogue with 8 treks, 4 destinations, 24 future departures, 8 FAQ sets, 8 testimonials, 6 sample bookings, taxonomy terms, generated images, itineraries, altitude profiles, gear lists, cost sections, and group pricing.</p>';

        if (current_user_can('manage_options')) {
            echo '<div class="trekking-dashboard-actions">';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="trekking-dashboard-form">';
            echo '<input type="hidden" name="action" value="trekking_import_demo" />';
            wp_nonce_field('trekking_import_demo_action', 'trekking_import_demo_nonce');
            echo '<button type="submit" class="button button-primary button-hero">Import Demo Data</button>';
            echo '</form>';

            if ($has_demo_data) {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="trekking-dashboard-form" onsubmit="return confirm(\'Remove all tagged Trekking Platform demo data? This will not remove untagged custom content.\');">';
                echo '<input type="hidden" name="action" value="trekking_remove_demo" />';
                wp_nonce_field('trekking_remove_demo_action', 'trekking_remove_demo_nonce');
                echo '<button type="submit" class="button button-secondary button-hero trekking-danger-button">Remove Demo Data</button>';
                echo '</form>';
            } else {
                echo '<button type="button" class="button button-secondary button-hero" disabled>Remove Demo Data</button>';
            }

            echo '</div>';
            echo '<p class="trekking-dashboard-note">Importing again updates matching demo records. Removing deletes only records tagged by this importer.</p>';
        } else {
            echo '<p class="trekking-dashboard-note">Demo data can be imported or removed by an administrator.</p>';
        }
        echo '</section>';

        echo '<section class="trekking-dashboard-panel">';
        echo '<h2>Installed Demo Records</h2>';
        echo '<div class="trekking-demo-counts">';

        if (!empty($demo_counts['posts'])) {
            foreach ($demo_counts['posts'] as $demo_count) {
                echo '<div class="trekking-demo-count-row">';
                echo '<span>' . esc_html($demo_count['label']) . '</span>';
                echo '<strong>' . esc_html((string) $demo_count['count']) . '</strong>';
                echo '</div>';
            }
        }

        echo '<div class="trekking-demo-count-row">';
        echo '<span>Terms</span>';
        echo '<strong>' . esc_html((string) $demo_counts['terms']) . '</strong>';
        echo '</div>';
        echo '</div>';
        echo '</section>';

        echo '</div>';
        echo '</div>';
    }

    private static function count_content_records($post_type)
    {
        $counts = wp_count_posts($post_type);
        $statuses = array('publish', 'future', 'draft', 'pending', 'private');
        $total = 0;

        foreach ($statuses as $status) {
            if (isset($counts->{$status})) {
                $total += (int) $counts->{$status};
            }
        }

        return $total;
    }

    public static function enqueue_assets($hook)
    {
        $admin_css_version = file_exists(TREKKING_PATH . 'assets/css/admin.css')
            ? (string) filemtime(TREKKING_PATH . 'assets/css/admin.css')
            : TREKKING_VERSION;
        $admin_js_version = file_exists(TREKKING_PATH . 'assets/js/admin.js')
            ? (string) filemtime(TREKKING_PATH . 'assets/js/admin.js')
            : TREKKING_VERSION;

        if ($hook === 'toplevel_page_trekking-framework' || (isset($_GET['page']) && $_GET['page'] === 'trekking-framework')) {
            wp_enqueue_style('trekking-admin-style', TREKKING_URL . 'assets/css/admin.css', array(), $admin_css_version);
            return;
        }

        if ($hook === 'edit.php') {
            $screen = get_current_screen();
            if ($screen && $screen->post_type === 'trek') {
                wp_enqueue_style('trekking-admin-style', TREKKING_URL . 'assets/css/admin.css', array(), $admin_css_version);
            }
            return;
        }

        if ($hook !== 'post.php' && $hook !== 'post-new.php') {
            return;
        }

        $screen = get_current_screen();
        if (!$screen) {
            return;
        }

        $supported_post_types = array('trek', 'departure', 'trek_faq', 'destination', 'testimonial');
        if (!in_array($screen->post_type, $supported_post_types, true)) {
            return;
        }

        if ($screen->post_type === 'trek') {
            wp_enqueue_media();
            wp_enqueue_style('trekking-admin-style', TREKKING_URL . 'assets/css/admin.css', array(), $admin_css_version);
        }

        wp_enqueue_style('trekking-admin-style', TREKKING_URL . 'assets/css/admin.css', array(), $admin_css_version);
        wp_enqueue_script('trekking-admin', TREKKING_URL . 'assets/js/admin.js', array('jquery', 'wp-util'), $admin_js_version, true);
    }
}
