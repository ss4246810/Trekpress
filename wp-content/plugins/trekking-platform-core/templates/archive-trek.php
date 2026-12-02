<?php
/**
 * Archive Trek Template.
 *
 * Can be overridden in a theme by creating <theme-root>/archive-trek.php or <theme-root>/trek-templates/archive-trek.php
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

// Get filter terms
$regions = get_terms(array('taxonomy' => 'trek_region', 'hide_empty' => true));
$difficulties = get_terms(array('taxonomy' => 'trek_difficulty', 'hide_empty' => true));
?>

<div class="trekking-archive-wrapper">
    <!-- Header Banner -->
    <header class="trekking-archive-header">
        <div class="trekking-container">
            <h1 class="trekking-archive-title"><?php esc_html_e('Explore Trekking Adventures', 'trekking-platform-core'); ?></h1>
            <p class="trekking-archive-subtitle"><?php esc_html_e('Choose from our curated range of treks across the Himalayas and beyond.', 'trekking-platform-core'); ?></p>
        </div>
    </header>

    <div class="trekking-container">
        <div class="trekking-layout-grid">
            <!-- Left Main Column (Treks Grid) -->
            <div class="trekking-main-col">
                <?php if (have_posts()) : ?>
                    <div class="trekking-grid">
                        <?php while (have_posts()) : the_post();
                            $post_id = get_the_ID();
                            $price = trekking_get_trek_price($post_id);
                            $duration = trekking_get_trek_duration($post_id);
                            $difficulty = trekking_get_trek_difficulty($post_id);
                            $image = get_the_post_thumbnail_url($post_id, 'medium_large');
                            if (!$image) {
                                $image = TREKKING_URL . 'assets/images/placeholder.svg';
                            }
                        ?>
                            <article class="trekking-card">
                                <div class="trekking-card-image" style="background-image: url('<?php echo esc_url($image); ?>');">
                                    <?php trekking_render_trek_badges($post_id); ?>
                                </div>
                                <div class="trekking-card-content">
                                    <h3 class="trekking-card-title"><a href="<?php echo esc_url(get_permalink()); ?>"><?php the_title(); ?></a></h3>
                                    <div class="trekking-card-meta">
                                        <?php if ($duration) : ?>
                                            <span class="trekking-card-meta-item"><i class="trek-icon-duration"></i> <?php echo esc_html($duration); ?></span>
                                        <?php endif; ?>
                                        <?php if ($difficulty) : ?>
                                            <span class="trekking-card-meta-item"><i class="trek-icon-difficulty"></i> <?php echo esc_html($difficulty); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="trekking-card-footer">
                                        <div class="trekking-card-price">
                                            <span class="trekking-price-label"><?php esc_html_e('From', 'trekking-platform-core'); ?></span>
                                            <span class="trekking-price-amount"><?php echo esc_html($price); ?></span>
                                        </div>
                                        <a href="<?php echo esc_url(get_permalink()); ?>" class="trekking-button trekking-button-outline"><?php esc_html_e('View Details', 'trekking-platform-core'); ?></a>
                                    </div>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    </div>

                    <!-- Pagination -->
                    <div class="trekking-pagination">
                        <?php
                        echo paginate_links(array(
                            'prev_text' => '&laquo; ' . __('Previous', 'trekking-platform-core'),
                            'next_text' => __('Next', 'trekking-platform-core') . ' &raquo;',
                        ));
                        ?>
                    </div>

                <?php else : ?>
                    <p class="trekking-no-posts"><?php esc_html_e('No treks found.', 'trekking-platform-core'); ?></p>
                <?php endif; ?>
            </div>

            <!-- Right Sidebar Column (Filter/Widget list) -->
            <aside class="trekking-sidebar-col">
                <div class="trekking-sidebar-sticky">
                    <!-- Regions filter widget -->
                    <?php if (!is_wp_error($regions) && !empty($regions)) : ?>
                        <div class="trekking-sidebar-widget">
                            <h3 class="widget-title"><?php esc_html_e('Filter by Region', 'trekking-platform-core'); ?></h3>
                            <ul class="trekking-filter-list">
                                <?php foreach ($regions as $term) : ?>
                                    <li>
                                        <a href="<?php echo esc_url(get_term_link($term)); ?>">
                                            <?php echo esc_html($term->name); ?>
                                            <span class="count">(<?php echo esc_html($term->count); ?>)</span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- Difficulty filter widget -->
                    <?php if (!is_wp_error($difficulties) && !empty($difficulties)) : ?>
                        <div class="trekking-sidebar-widget">
                            <h3 class="widget-title"><?php esc_html_e('Filter by Difficulty', 'trekking-platform-core'); ?></h3>
                            <ul class="trekking-filter-list">
                                <?php foreach ($difficulties as $term) : ?>
                                    <li>
                                        <a href="<?php echo esc_url(get_term_link($term)); ?>">
                                            <?php echo esc_html($term->name); ?>
                                            <span class="count">(<?php echo esc_html($term->count); ?>)</span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
</div>

<?php
get_footer();
