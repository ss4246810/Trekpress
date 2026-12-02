<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<h1><?php printf(esc_html__('Search results for: %s', 'trekking-platform-theme'), esc_html(get_search_query())); ?></h1>
<?php
if (have_posts()) :
    while (have_posts()) :
        the_post();
        get_template_part('template-parts/content');
    endwhile;
    the_posts_pagination();
else :
    echo '<p>' . esc_html__('No results found.', 'trekking-platform-theme') . '</p>';
endif;
get_footer();
