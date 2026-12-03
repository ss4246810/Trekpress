<?php
/** Portable public company details, independent of the active theme. */
if (!defined('ABSPATH')) {
    exit;
}

class Trekking_Company_Details
{
    const OPTION = 'trekking_company_details';

    public static function register()
    {
        add_action('admin_menu', array(__CLASS__, 'register_menu'));
        add_action('admin_init', array(__CLASS__, 'register_settings'));
    }

    public static function fields()
    {
        return array(
            'email' => array('label' => __('Public contact email', 'trekking-platform-core'), 'type' => 'email'),
            'phone' => array('label' => __('Public phone number', 'trekking-platform-core'), 'type' => 'tel'),
            'address' => array('label' => __('Office address', 'trekking-platform-core'), 'type' => 'textarea'),
            'hours' => array('label' => __('Office hours', 'trekking-platform-core'), 'type' => 'text'),
            'facebook' => array('label' => __('Facebook URL', 'trekking-platform-core'), 'type' => 'url'),
            'instagram' => array('label' => __('Instagram URL', 'trekking-platform-core'), 'type' => 'url'),
            'youtube' => array('label' => __('YouTube URL', 'trekking-platform-core'), 'type' => 'url'),
        );
    }

    public static function sanitize($input)
    {
        if (!is_array($input)) {
            $stored = get_option(self::OPTION, array());
            return is_array($stored) ? $stored : array();
        }
        $clean = array();
        foreach (self::fields() as $key => $field) {
            $value = isset($input[$key]) && is_string($input[$key]) ? $input[$key] : '';
            switch ($field['type']) {
                case 'email':
                    $clean[$key] = is_email($value) ? sanitize_email($value) : '';
                    break;
                case 'url':
                    $clean[$key] = esc_url_raw($value, array('http', 'https'));
                    break;
                case 'textarea':
                    $clean[$key] = sanitize_textarea_field($value);
                    break;
                default:
                    $clean[$key] = sanitize_text_field($value);
            }
        }
        return $clean;
    }

    public static function get_details()
    {
        $stored = get_option(self::OPTION, array());
        $stored = is_array($stored) ? $stored : array();
        $details = array();
        foreach (self::fields() as $key => $field) {
            $details[$key] = isset($stored[$key]) && is_string($stored[$key]) ? $stored[$key] : '';
        }
        return $details;
    }

    public static function register_menu()
    {
        add_options_page(__('TrekPress Company Details', 'trekking-platform-core'),
            __('TrekPress Company Details', 'trekking-platform-core'), 'manage_options',
            'trekpress-company-details', array(__CLASS__, 'render_page'));
    }

    public static function register_settings()
    {
        register_setting('trekking_company', self::OPTION, array(
            'type' => 'array', 'sanitize_callback' => array(__CLASS__, 'sanitize'),
            'default' => array(), 'show_in_rest' => false,
        ));
        add_settings_section('trekking_company_contact', __('Public company information', 'trekking-platform-core'), '__return_false', 'trekpress-company-details');
        foreach (self::fields() as $key => $field) {
            add_settings_field('trekking_company_' . $key, $field['label'], array(__CLASS__, 'render_field'),
                'trekpress-company-details', 'trekking_company_contact', array('key' => $key, 'field' => $field, 'label_for' => 'trekking_company_' . $key));
        }
    }

    public static function render_field($args)
    {
        $key = $args['key'];
        $field = $args['field'];
        $value = self::get_details()[$key];
        $name = self::OPTION . '[' . $key . ']';
        $id = 'trekking_company_' . $key;
        if ($field['type'] === 'textarea') {
            echo '<textarea class="large-text" rows="3" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">' . esc_textarea($value) . '</textarea>';
        } else {
            echo '<input class="regular-text" type="' . esc_attr($field['type']) . '" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" />';
        }
    }

    public static function render_page()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage company details.', 'trekking-platform-core'));
        }
        echo '<div class="wrap"><h1>' . esc_html__('TrekPress Company Details', 'trekking-platform-core') . '</h1>';
        echo '<p>' . esc_html__('Enter only information you want visitors to see. Leave optional fields blank to hide them in the starter footer. Your theme determines where these details appear. The public email does not change your administrator email or booking notifications.', 'trekking-platform-core') . '</p>';
        echo '<p><a href="' . esc_url(admin_url('options-general.php')) . '">' . esc_html__('Edit site title and tagline', 'trekking-platform-core') . '</a> · ';
        echo '<a href="' . esc_url(admin_url('nav-menus.php')) . '">' . esc_html__('Edit menus (classic themes)', 'trekking-platform-core') . '</a> · ';
        $appearance = wp_is_block_theme() ? 'site-editor.php' : 'customize.php';
        echo '<a href="' . esc_url(admin_url($appearance)) . '">' . esc_html__('Edit site appearance', 'trekking-platform-core') . '</a></p>';
        settings_errors();
        echo '<form action="' . esc_url(admin_url('options.php')) . '" method="post">';
        settings_fields('trekking_company');
        do_settings_sections('trekpress-company-details');
        submit_button();
        echo '</form></div>';
    }
}

function trekking_get_company_details()
{
    return Trekking_Company_Details::get_details();
}
