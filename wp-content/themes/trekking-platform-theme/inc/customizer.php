<?php
/** Small native editing controls for the starter's shared layout and homepage. */
if (!defined('ABSPATH')) {
    exit;
}

function trekpress_sanitize_checkbox($value)
{
    return in_array($value, array(true, 1, '1'), true);
}

function trekpress_sanitize_trek_count($value)
{
    return is_scalar($value) && is_numeric($value) ? max(1, min(12, (int) $value)) : 6;
}

function trekpress_sanitize_sections_order($value)
{
    $allowed = array('intro', 'treks');
    if (!is_string($value)) {
        return 'intro,treks';
    }
    $parts = array_map('trim', explode(',', strtolower($value)));
    $ordered = array();
    foreach ($parts as $part) {
        if (in_array($part, $allowed, true) && !in_array($part, $ordered, true)) {
            $ordered[] = $part;
        }
    }
    foreach ($allowed as $fallback) {
        if (!in_array($fallback, $ordered, true)) {
            $ordered[] = $fallback;
        }
    }
    return implode(',', $ordered);
}

function trekpress_get_homepage_sections()
{
    $order = explode(',', trekpress_sanitize_sections_order(get_theme_mod('trekpress_home_sections_order', 'intro,treks')));
    $enabled = array(
        'intro' => (bool) get_theme_mod('trekpress_home_show_intro', true),
        'treks' => (bool) get_theme_mod('trekpress_home_show_treks', true),
    );
    return array_values(array_filter($order, function ($slug) use ($enabled) {
        return !empty($enabled[$slug]);
    }));
}

function trekpress_customize_register($manager)
{
    $manager->add_panel('trekpress_site', array(
        'title' => __('TrekPress Sections', 'trekking-platform-theme'),
        'description' => __('Centralized theme layout controls: use Homepage Sections for section selection/order, native Trek editors for trek content, and Settings → TrekPress Company Details for shared company info.', 'trekking-platform-theme'),
        'priority' => 35,
    ));
    foreach (array(
        'header' => __('Header', 'trekking-platform-theme'),
        'home_sections' => __('Homepage Sections', 'trekking-platform-theme'),
        'home' => __('Homepage Treks', 'trekking-platform-theme'),
        'footer' => __('Footer', 'trekking-platform-theme'),
    ) as $section => $label) {
        $manager->add_section('trekpress_' . $section, array('title' => $label, 'panel' => 'trekpress_site'));
    }
    $controls = array(
        'header_button_label' => array('header', __('Header button text', 'trekking-platform-theme'), '', 'text'),
        'header_button_url' => array('header', __('Header button link', 'trekking-platform-theme'), '', 'url'),
        'home_sections_order' => array('home_sections', __('Homepage section order (comma-separated: intro,treks)', 'trekking-platform-theme'), 'intro,treks', 'sections_order'),
        'home_show_intro' => array('home_sections', __('Show homepage intro section', 'trekking-platform-theme'), true, 'checkbox'),
        'home_show_treks' => array('home', __('Show the trek section', 'trekking-platform-theme'), true, 'checkbox'),
        'home_treks_title' => array('home', __('Section heading', 'trekking-platform-theme'), __('Explore our treks', 'trekking-platform-theme'), 'text'),
        'home_treks_count' => array('home', __('Number of treks (1–12)', 'trekking-platform-theme'), 6, 'number'),
        'home_treks_link_label' => array('home', __('All treks link text', 'trekking-platform-theme'), __('View all treks', 'trekking-platform-theme'), 'text'),
        'footer_links_title' => array('footer', __('Menu heading', 'trekking-platform-theme'), __('Quick Links', 'trekking-platform-theme'), 'text'),
        'footer_show_contacts' => array('footer', __('Show company details', 'trekking-platform-theme'), true, 'checkbox'),
        'footer_contact_title' => array('footer', __('Company details heading', 'trekking-platform-theme'), __('Contact', 'trekking-platform-theme'), 'text'),
        'footer_attribution' => array('footer', __('Footer message (clear to hide)', 'trekking-platform-theme'), __('Designed with passion for adventure.', 'trekking-platform-theme'), 'text'),
        'footer_rights_text' => array('footer', __('Copyright suffix (clear to hide)', 'trekking-platform-theme'), __('All Rights Reserved.', 'trekking-platform-theme'), 'text'),
    );
    foreach ($controls as $key => $control) {
        list($section, $label, $default, $type) = $control;
        $sanitize = array(
            'text' => 'sanitize_text_field',
            'url' => 'esc_url_raw',
            'checkbox' => 'trekpress_sanitize_checkbox',
            'number' => 'trekpress_sanitize_trek_count',
            'sections_order' => 'trekpress_sanitize_sections_order',
        );
        $manager->add_setting('trekpress_' . $key, array(
            'default' => $default, 'type' => 'theme_mod', 'capability' => 'edit_theme_options',
            'sanitize_callback' => $sanitize[$type], 'transport' => 'refresh',
        ));
        $control_type = $type === 'sections_order' ? 'text' : $type;
        $args = array('section' => 'trekpress_' . $section, 'label' => $label, 'type' => $control_type);
        if ($type === 'number') {
            $args['input_attrs'] = array('min' => 1, 'max' => 12, 'step' => 1);
        }
        $manager->add_control('trekpress_' . $key, $args);
    }
    $manager->add_section('trekpress_colors', array(
        'title' => __('Brand Colors', 'trekking-platform-theme'), 'panel' => 'trekpress_site',
    ));
    foreach (array('brand_color' => array(__('Primary color', 'trekking-platform-theme'), '#c2410c'),
                   'brand_hover_color' => array(__('Primary hover color', 'trekking-platform-theme'), '#9a3412')) as $key => $values) {
        $manager->add_setting('trekpress_' . $key, array(
            'default' => $values[1], 'sanitize_callback' => 'sanitize_hex_color',
            'capability' => 'edit_theme_options', 'transport' => 'refresh',
        ));
        $manager->add_control(new WP_Customize_Color_Control($manager, 'trekpress_' . $key, array(
            'label' => $values[0], 'section' => 'trekpress_colors',
        )));
    }
}
add_action('customize_register', 'trekpress_customize_register');
