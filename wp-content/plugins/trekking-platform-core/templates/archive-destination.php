<?php
/**
 * Archive Destination Template.
 *
 * Can be overridden in a theme by creating <theme-root>/archive-destination.php or <theme-root>/trek-templates/archive-destination.php
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<div class="trekking-archive-wrapper">
    <!-- Header Banner -->
    <header class="trekking-archive-header">
        <div class="trekking-container">
            <h1 class="trekking-archive-title"><?php esc_html_e('Explore Destinations', 'trekking-platform-core'); ?></h1>
            <p class="trekking-archive-subtitle"><?php esc_html_e('Discover incredible routes across world-class trekking destinations.', 'trekking-platform-core'); ?></p>
        </div>
    </header>

    <div class="trekking-container">
        <?php if (have_posts()) : ?>
            <div class="trekking-grid trekking-destinations-grid">
                <?php while (have_posts()) : the_post();
                    $post_id = get_the_ID();
                    $country = get_post_meta($post_id, 'destination_country', true);
                    $image = get_the_post_thumbnail_url($post_id, 'medium_large');
                    if (!$image) {
                        $image = TREKKING_URL . 'assets/images/placeholder.svg';
                    }

                    // Count treks in this destination (Optimized with Caching & DB Flags)
                    $cache_key = 'destination_trek_count_' . $post_id;
                    $trek_count = wp_cache_get($cache_key, 'trekking_platform');
                    if (false === $trek_count) {
                        $trek_count_query = new WP_Query(array(
                            'post_type' => 'trek',
                            'posts_per_page' => -1,
                            'post_status' => 'publish',
                            'fields' => 'ids',
                            'no_found_rows' => true,
                            'update_post_meta_cache' => false,
                            'update_post_term_cache' => false,
                            'meta_query' => array(
                                array(
                                    'key' => 'trek_destination_ids',
                                    'value' => 'i:' . $post_id . ';',
                                    'compare' => 'LIKE',
                                ),
                            ),
                        ));
                        $trek_count = $trek_count_query->post_count;
                        wp_cache_set($cache_key, $trek_count, 'trekking_platform', 3600);
                    }
                ?>
                    <article class="trekking-destination-card">
                        <div class="trekking-destination-image" style="background-image: linear-gradient(180deg, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.7) 100%), url('<?php echo esc_url($image); ?>');">
                            <div class="trekking-destination-card-content">
                                <?php if ($country) : ?>
                                    <span class="trekking-destination-country"><?php echo esc_html($country); ?></span>
                                <?php endif; ?>
                                <h3 class="trekking-destination-title"><a href="<?php echo esc_url(get_permalink()); ?>"><?php the_title(); ?></a></h3>
                                <span class="trekking-destination-count">
                                    <?php echo sprintf(_n('%d Trek Package', '%d Trek Packages', $trek_count, 'trekking-platform-core'), $trek_count); ?>
                                </span>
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
            <p class="trekking-no-posts"><?php esc_html_e('No destinations found.', 'trekking-platform-core'); ?></p>
        <?php endif; ?>
    </div>
</div>

<?php
get_footer();
