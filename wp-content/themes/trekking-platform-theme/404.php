<?php
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<div class="mx-auto max-w-3xl px-5 py-16">
    <h1><?php esc_html_e('Page not found', 'trekking-platform-theme'); ?></h1>
    <p><?php esc_html_e('Try searching for your destination or trek.', 'trekking-platform-theme'); ?></p>
    <?php get_search_form(); ?>
</div>
<?php get_footer(); ?>
