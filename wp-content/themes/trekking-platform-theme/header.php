<?php
/**
 * Header template.
 */
if (!defined('ABSPATH')) {
    exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#primary"><?php esc_html_e('Skip to content', 'trekking-platform-theme'); ?></a>
<div id="page" class="site">
    <header id="masthead" class="site-header">
        <div class="header-container">
            <div class="site-branding">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="site-logo">
                    <?php
                    $custom_logo_id = get_theme_mod('custom_logo');
                    if (has_custom_logo() && $custom_logo_id) {
                        $logo = wp_get_attachment_image_src($custom_logo_id, 'full');
                        echo '<img src="' . esc_url($logo[0]) . '" alt="' . esc_attr(get_bloginfo('name')) . '" style="max-height: 45px; width: auto;">';
                    } else {
                        // Text Logo
                        $name = get_bloginfo('name');
                        $parts = explode(' ', $name, 2);
                        if (count($parts) > 1) {
                            echo esc_html($parts[0]) . ' <span>' . esc_html($parts[1]) . '</span>';
                        } else {
                            echo '<span>' . esc_html($name) . '</span>';
                        }
                    }
                    ?>
                </a>
            </div>

            <nav id="site-navigation" class="main-navigation" aria-label="<?php esc_attr_e('Primary navigation', 'trekking-platform-theme'); ?>">
                <?php
                wp_nav_menu(array(
                    'theme_location' => 'primary',
                    'menu_id'        => 'primary-menu',
                    'container'      => false,
                    'fallback_cb'    => false,
                ));
                ?>
            </nav>
            <?php
            $button_label = get_theme_mod('trekpress_header_button_label', '');
            $button_url = get_theme_mod('trekpress_header_button_url', '');
            ?>
            <?php if ($button_label !== '' && $button_url !== '') : ?>
                <a class="trekking-button" href="<?php echo esc_url($button_url); ?>"><?php echo esc_html($button_label); ?></a>
            <?php endif; ?>
        </div>
    </header>
    <main id="primary" class="site-main">
