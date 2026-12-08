<?php

if (!defined('ABSPATH')) {
    exit;
}

class Trekking_Framework
{
    private static $loaded = false;

    public static function boot()
    {
        self::load_dependencies();
        self::register_hooks();
    }

    private static function load_dependencies()
    {
        if (self::$loaded) {
            return;
        }

        $dependencies = array(
            'includes/class-trek-post-types.php',
            'includes/class-trek-meta.php',
            'includes/class-trek-booking.php',
            'includes/email-template.php',
            'includes/class-trek-pages.php',
            'includes/admin/class-trek-admin.php',
            'includes/admin/class-trek-company-details.php',
            'includes/admin/class-trek-capabilities.php',
            'includes/admin/class-trek-relationships.php',
            'includes/admin/class-trek-demo-importer.php',
            'includes/class-trekking-template-loader.php',
            'includes/class-trekking-template-tags.php',
            'includes/class-trekking-shortcodes.php',
        );

        foreach ($dependencies as $dependency) {
            require_once TREKKING_PATH . $dependency;
        }

        self::$loaded = true;
    }

    private static function register_hooks()
    {
        add_action('after_setup_theme', array('Trekking_Trek_Post_Types', 'register_thumbnail_support'), 5);
        add_filter('use_block_editor_for_post_type', array(__CLASS__, 'maybe_disable_block_editor_for_post_type'), 10, 2);
        add_action('init', array('Trekking_Trek_Post_Types', 'register_post_types'), 5);
        add_action('init', array('Trekking_Trek_Post_Types', 'register_taxonomies'), 6);
        add_action('init', array('Trekking_Trek_Meta', 'register'), 7);
        add_action('init', array('Trekking_Booking_Handler', 'register'), 7);
        add_action('init', array('Trekking_Trek_Capabilities', 'register'), 8);
        add_action('init', array('Trekking_Trek_Relationships', 'register'), 9);
        add_action('init', array('Trekking_Admin', 'register'), 10);
        add_action('init', array('Trekking_Trek_Meta', 'maybe_backfill_trek_display_order_meta'), 13);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_frontend_assets'));
        add_action('clean_post_cache', array('Trekking_Template_Tags', 'clear_cache'));

        Trekking_Template_Loader::register();
        Trekking_Shortcodes::register();
        Trekking_Trek_Demo_Importer::register();
        Trekking_Company_Details::register();

        register_activation_hook(TREKKING_FILE, array(__CLASS__, 'activate'));
        register_deactivation_hook(TREKKING_FILE, array(__CLASS__, 'deactivate'));
    }

    public static function enqueue_frontend_assets()
    {
        wp_enqueue_style('dashicons');
        wp_enqueue_style('trekking-frontend', TREKKING_URL . 'assets/css/frontend.css', array(), TREKKING_VERSION);
        wp_enqueue_script('trekking-frontend', TREKKING_URL . 'assets/js/frontend.js', array('jquery'), TREKKING_VERSION, true);

        wp_localize_script('trekking-frontend', 'trekking_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('trekking_booking_nonce'),
        ));
    }

    public static function activate()
    {
        self::load_dependencies();
        Trekking_Trek_Post_Types::register_post_types();
        Trekking_Trek_Post_Types::register_taxonomies();
        Trekking_Trek_Meta::maybe_backfill_trek_display_order_meta();
        Trekking_Trek_Capabilities::activate();
        Trekking_Trek_Pages::create_core_pages();
        flush_rewrite_rules();
    }

    public static function deactivate()
    {
        flush_rewrite_rules();
    }

    public static function maybe_disable_block_editor_for_post_type($use_block_editor, $post_type)
    {
        $classic_post_types = array('post', 'trek', 'destination', 'departure', 'trek_faq', 'testimonial');

        if (in_array($post_type, $classic_post_types, true)) {
            return false;
        }

        return $use_block_editor;
    }
}
