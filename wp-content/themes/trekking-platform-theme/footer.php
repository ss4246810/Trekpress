<?php
/**
 * Footer template.
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
    </main>

    <footer id="colophon" class="site-footer">
        <div class="footer-container">
            <div class="footer-widget">
                <div class="footer-logo">
                    <?php
                    $name = get_bloginfo('name');
                    $parts = explode(' ', $name, 2);
                    if (count($parts) > 1) {
                        echo esc_html($parts[0]) . ' <span>' . esc_html($parts[1]) . '</span>';
                    } else {
                        echo '<span>' . esc_html($name) . '</span>';
                    }
                    ?>
                </div>
                <p class="footer-text"><?php echo esc_html(get_bloginfo('description', 'display')); ?></p>
            </div>

            <div class="footer-widget">
                <h3 class="footer-widget-title"><?php esc_html_e('Quick Links', 'trekking-platform-theme'); ?></h3>
                <nav class="footer-nav">
                    <?php
                    wp_nav_menu(array(
                        'theme_location' => 'footer',
                        'container'      => false,
                        'fallback_cb'    => false,
                    ));
                    ?>
                </nav>
            </div>


        </div>

        <div class="site-info">
            <div class="footer-copyright">
                &copy; <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?>. <?php esc_html_e('All Rights Reserved.', 'trekking-platform-theme'); ?>
            </div>
            <div class="footer-attribution">
                <?php esc_html_e('Designed with passion for adventure.', 'trekking-platform-theme'); ?>
            </div>
        </div>
    </footer>
</div><!-- #page -->

<?php wp_footer(); ?>
</body>
</html>
