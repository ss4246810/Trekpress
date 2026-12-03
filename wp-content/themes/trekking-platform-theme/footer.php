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
                <h3 class="footer-widget-title"><?php echo esc_html(get_theme_mod('trekpress_footer_links_title', __('Quick Links', 'trekking-platform-theme'))); ?></h3>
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

            <?php
            $company = function_exists('trekking_get_company_details') ? trekking_get_company_details() : array();
            if (get_theme_mod('trekpress_footer_show_contacts', true) && array_filter($company)) :
            ?>
                <div class="footer-widget">
                    <h3 class="footer-widget-title"><?php echo esc_html(get_theme_mod('trekpress_footer_contact_title', __('Contact', 'trekking-platform-theme'))); ?></h3>
                    <?php if ($company['email'] !== '') : ?>
                        <p><a href="<?php echo esc_url('mailto:' . $company['email']); ?>"><?php echo esc_html($company['email']); ?></a></p>
                    <?php endif; ?>
                    <?php if ($company['phone'] !== '') : ?>
                        <p><a href="<?php echo esc_url('tel:' . preg_replace('/[^0-9+]/', '', $company['phone'])); ?>"><?php echo esc_html($company['phone']); ?></a></p>
                    <?php endif; ?>
                    <?php if ($company['address'] !== '') : ?>
                        <p class="whitespace-pre-line"><?php echo esc_html($company['address']); ?></p>
                    <?php endif; ?>
                    <?php if ($company['hours'] !== '') : ?>
                        <p><?php echo esc_html($company['hours']); ?></p>
                    <?php endif; ?>
                    <ul>
                        <?php foreach (array('facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube') as $key => $label) : ?>
                            <?php if ($company[$key] !== '') : ?>
                                <li><a href="<?php echo esc_url($company[$key]); ?>"><?php echo esc_html($label); ?></a></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>

        <div class="site-info">
            <div class="footer-copyright">
                &copy; <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?>. <?php echo esc_html(get_theme_mod('trekpress_footer_rights_text', __('All Rights Reserved.', 'trekking-platform-theme'))); ?>
            </div>
            <div class="footer-attribution">
                <?php echo esc_html(get_theme_mod('trekpress_footer_attribution', __('Designed with passion for adventure.', 'trekking-platform-theme'))); ?>
            </div>
        </div>
    </footer>
</div><!-- #page -->

<?php wp_footer(); ?>
</body>
</html>
