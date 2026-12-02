<?php
/**
 * Single Destination Template.
 *
 * Can be overridden in a theme by creating <theme-root>/single-destination.php or <theme-root>/trek-templates/single-destination.php
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$post_id = get_the_ID();
$country = get_post_meta($post_id, 'destination_country', true);
$image = get_the_post_thumbnail_url($post_id, 'full');
if (!$image) {
    $image = TREKKING_URL . 'assets/images/placeholder.svg';
}

// Query treks linked to this destination
$args = array(
    'post_type' => 'trek',
    'posts_per_page' => -1,
    'post_status' => 'publish',
    'no_found_rows' => true,
    'meta_query' => array(
        array(
            'key' => 'trek_destination_ids',
            'value' => 'i:' . $post_id . ';',
            'compare' => 'LIKE',
        ),
    ),
);

$query = new WP_Query($args);
?>

<div class="trekking-single-destination-wrapper">
    <!-- Hero Banner -->
    <header class="trekking-hero trekking-destination-hero" style="background-image: linear-gradient(180deg, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.7) 100%), url('<?php echo esc_url($image); ?>');">
        <div class="trekking-container">
            <div class="trekking-hero-content">
                <?php if ($country) : ?>
                    <span class="trekking-hero-region"><?php echo esc_html($country); ?></span>
                <?php endif; ?>
                <h1 class="trekking-hero-title"><?php the_title(); ?></h1>
            </div>
        </div>
    </header>

    <div class="trekking-content-area">
        <div class="trekking-container">
            <div class="trekking-destination-details">
                <div class="trekking-text-block">
                    <?php the_content(); ?>
                </div>

                <!-- Treks in this destination -->
                <div class="trekking-destination-treks-section">
                    <h2 class="trekking-section-title"><?php echo sprintf(__('Trekking Packages in %s', 'trekking-platform-core'), get_the_title()); ?></h2>

                    <?php if ($query->have_posts()) : ?>
                        <div class="trekking-grid">
                            <?php while ($query->have_posts()) : $query->the_post();
                                $trek_id = get_the_ID();
                                $price = trekking_get_trek_price($trek_id);
                                $duration = trekking_get_trek_duration($trek_id);
                                $difficulty = trekking_get_trek_difficulty($trek_id);
                                $trek_image = get_the_post_thumbnail_url($trek_id, 'medium_large');
                                if (!$trek_image) {
                                    $trek_image = TREKKING_URL . 'assets/images/placeholder.svg';
                                }
                            ?>
                                <article class="trekking-card">
                                    <div class="trekking-card-image" style="background-image: url('<?php echo esc_url($trek_image); ?>');">
                                        <?php trekking_render_trek_badges($trek_id); ?>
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
                        <?php wp_reset_postdata(); ?>
                    <?php else : ?>
                        <p class="trekking-no-posts"><?php echo sprintf(__('No trekking packages registered in %s yet. Check back soon!', 'trekking-platform-core'), get_the_title()); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
get_footer();
