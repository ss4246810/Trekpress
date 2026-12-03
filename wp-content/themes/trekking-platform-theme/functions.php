<?php
/** Theme presentation and assets. Persistent content belongs to TrekPress Core. */
if (!defined('ABSPATH')) {
    exit;
}

require_once get_template_directory() . '/inc/customizer.php';

add_action('after_setup_theme', function () {
    load_theme_textdomain('trekking-platform-theme', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
    register_nav_menus(array(
        'primary' => __('Primary Menu', 'trekking-platform-theme'),
        'footer' => __('Footer Menu', 'trekking-platform-theme'),
    ));
});

add_action('wp_enqueue_scripts', function () {
    $dependencies = wp_style_is('trekking-frontend', 'registered') ? array('trekking-frontend') : array();
    $version = wp_get_theme(get_template())->get('Version');
    wp_enqueue_style('trekpress-base', get_template_directory_uri() . '/style.css', $dependencies, $version);
    $asset = get_theme_file_path('/assets/css/app.css');
    if (file_exists($asset)) {
        wp_enqueue_style('trekpress-app', get_theme_file_uri('/assets/css/app.css'), array('trekpress-base'), (string) filemtime($asset));
    }
    $colors = '';
    foreach (array('brand_color' => '--color-brand', 'brand_hover_color' => '--color-brand-hover') as $key => $variable) {
        $color = sanitize_hex_color(get_theme_mod('trekpress_' . $key, ''));
        if ($color) {
            $colors .= $variable . ':' . $color . ';';
        }
    }
    if ($colors !== '') {
        // Bounded validated variables let clients change branding without a CSS build.
        wp_add_inline_style(file_exists($asset) ? 'trekpress-app' : 'trekpress-base', ':root{' . $colors . '}');
    }
    if (is_child_theme()) {
        wp_enqueue_style('trekpress-child', get_stylesheet_uri(), array('trekpress-app'), wp_get_theme()->get('Version'));
    }
});
