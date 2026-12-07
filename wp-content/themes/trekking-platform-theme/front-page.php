<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<div class="mx-auto max-w-6xl px-5">
    <?php
    $sections = function_exists('trekpress_get_homepage_sections') ? trekpress_get_homepage_sections() : array('intro', 'treks');
    foreach ($sections as $section) :
        if ($section === 'intro') :
            while (have_posts()) : the_post(); ?>
                <section class="max-w-3xl py-8 sm:py-16">
                    <h1 class="text-4xl font-bold sm:text-5xl"><?php echo esc_html(get_the_title()); ?></h1>
                    <div class="mt-6"><?php the_content(); ?></div>
                </section>
            <?php endwhile;
            rewind_posts();
        elseif ($section === 'treks' && shortcode_exists('trek_list')) : ?>
            <section class="py-8" aria-labelledby="trekpress-treks">
                <h2 id="trekpress-treks" class="mb-6 text-3xl font-bold"><?php echo esc_html(get_theme_mod('trekpress_home_treks_title', __('Explore our treks', 'trekking-platform-theme'))); ?></h2>
                <?php echo do_shortcode('[trek_list limit="' . trekpress_sanitize_trek_count(get_theme_mod('trekpress_home_treks_count', 6)) . '"]'); ?>
                <?php $link_label = get_theme_mod('trekpress_home_treks_link_label', __('View all treks', 'trekking-platform-theme')); ?>
                <?php if ($link_label !== '') : ?>
                    <p class="mt-6"><a href="<?php echo esc_url(get_post_type_archive_link('trek')); ?>"><?php echo esc_html($link_label); ?></a></p>
                <?php endif; ?>
            </section>
        <?php endif;
    endforeach;
    ?>
</div>
<?php get_footer(); ?>
