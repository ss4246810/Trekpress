<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
if (have_posts()) :
    while (have_posts()) :
        the_post();
        get_template_part('template-parts/content');
    endwhile;
    the_posts_pagination();
else :
    echo '<p>' . esc_html__('No content found.', 'trekking-platform-theme') . '</p>';
endif;
get_footer();
