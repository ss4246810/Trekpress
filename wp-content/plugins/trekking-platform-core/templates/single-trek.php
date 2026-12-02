<?php
/**
 * Single Trek Template.
 *
 * Can be overridden in a theme by creating <theme-root>/single-trek.php or <theme-root>/trek-templates/single-trek.php
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$post_id = get_the_ID();
$price = trekking_get_trek_price($post_id);
$duration = trekking_get_trek_duration($post_id);
$difficulty = trekking_get_trek_difficulty($post_id);
$regions = trekking_get_trek_regions($post_id);

$overview = trekking_get_trek_meta($post_id, 'trek_overview');
$highlights_title = trekking_get_trek_meta($post_id, 'trek_highlights_title', __('Trek Highlights', 'trekking-platform-core'));
$highlights_intro = trekking_get_trek_meta($post_id, 'trek_highlights_intro');
$highlights = trekking_get_trek_meta($post_id, 'trek_highlights');
$includes = trekking_get_trek_meta($post_id, 'trek_cost_includes');
$excludes = trekking_get_trek_meta($post_id, 'trek_cost_excludes');
$map_embed = trekking_get_trek_meta($post_id, 'trek_map_embed');
$video_url = trekking_get_trek_meta($post_id, 'trek_video_url');

// Data structures
$itinerary = trekking_get_itinerary($post_id);
$altitude_profile = trekking_get_altitude_profile($post_id);
$equipment_sections = trekking_get_equipment_sections($post_id);
$gallery_images = trekking_get_gallery_images($post_id);
$faqs = trekking_get_trek_faqs($post_id);
$group_pricing = trekking_get_group_pricing($post_id);
$trip_facts = trekking_get_trip_facts($post_id);
$hero_trip_facts = array_slice($trip_facts, 0, 4);

// Hero background image
$hero_bg = get_the_post_thumbnail_url($post_id, 'full');
if (!$hero_bg && !empty($gallery_images)) {
    $hero_bg = wp_get_attachment_image_url($gallery_images[0], 'full');
}
if (!$hero_bg) {
    $hero_bg = TREKKING_URL . 'assets/images/placeholder.svg';
}

// Generate JSON-LD Schema for SEO
$raw_price = trekking_get_trek_price($post_id, false);
$schema_data = array(
    '@context' => 'https://schema.org',
    '@type'    => 'Product',
    'name'     => get_the_title($post_id),
    'image'    => esc_url($hero_bg),
    'description' => esc_attr(wp_strip_all_tags($overview ? $overview : get_the_excerpt($post_id))),
    'offers'   => array(
        '@type'         => 'Offer',
        'price'         => $raw_price,
        'priceCurrency' => 'USD',
        'url'           => esc_url(get_permalink($post_id)),
    )
);
if ($raw_price <= 0) {
    unset($schema_data['offers']);
}
// Allow an SEO integration to replace or disable framework schema.
$schema_data = apply_filters('trekking_trek_schema', $schema_data, $post_id);
?>
<?php if (is_array($schema_data) && !empty($schema_data)) : ?>
<script type="application/ld+json">
<?php echo wp_json_encode($schema_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES); ?>
</script>
<?php endif; ?>


<div class="trekking-single-wrapper">
    <!-- Hero Banner -->
    <header class="trekking-hero" style="background-image: linear-gradient(180deg, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.7) 100%), url('<?php echo esc_url($hero_bg); ?>');">
        <div class="trekking-container">
            <div class="trekking-hero-content">
                <?php if ($regions) : ?>
                    <span class="trekking-hero-region"><?php echo esc_html($regions); ?></span>
                <?php endif; ?>
                <h1 class="trekking-hero-title"><?php the_title(); ?></h1>

                <?php if (!empty($hero_trip_facts)) : ?>
                    <!-- Quick Info Ribbon -->
                    <div class="trekking-hero-ribbon">
                        <?php foreach ($hero_trip_facts as $fact) : ?>
                            <?php $icon_class = !empty($fact['icon_class']) ? (string) $fact['icon_class'] : ''; ?>
                            <div class="trekking-ribbon-item">
                                <?php if ($icon_class !== '') : ?>
                                    <i class="trekking-ribbon-icon <?php echo esc_attr($icon_class); ?>" aria-hidden="true"></i>
                                <?php endif; ?>
                                <span class="trekking-ribbon-label"><?php echo esc_html($fact['label']); ?></span>
                                <span class="trekking-ribbon-val"><?php echo esc_html($fact['value']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Sticky Navigation Tabs -->
    <nav class="trekking-sticky-nav" id="trekking-sticky-navbar">
        <div class="trekking-container">
            <ul class="trekking-nav-links">
                <li><a href="#overview" class="active"><?php esc_html_e('Overview', 'trekking-platform-core'); ?></a></li>
                <?php if (!empty($itinerary)) : ?>
                    <li><a href="#itinerary"><?php esc_html_e('Itinerary', 'trekking-platform-core'); ?></a></li>
                <?php endif; ?>
                <?php if (!empty($group_pricing) || !empty(trekking_get_upcoming_departures($post_id))) : ?>
                    <li><a href="#departures"><?php esc_html_e('Dates & Pricing', 'trekking-platform-core'); ?></a></li>
                <?php endif; ?>
                <?php if (!empty($equipment_sections)) : ?>
                    <li><a href="#equipment"><?php esc_html_e('Gear List', 'trekking-platform-core'); ?></a></li>
                <?php endif; ?>
                <?php if (!empty($faqs)) : ?>
                    <li><a href="#faqs"><?php esc_html_e('FAQs', 'trekking-platform-core'); ?></a></li>
                <?php endif; ?>
                <?php if ($map_embed || $video_url) : ?>
                    <li><a href="#media"><?php esc_html_e('Map & Video', 'trekking-platform-core'); ?></a></li>
                <?php endif; ?>
                <li><a href="#booking" class="trekking-nav-book-btn"><?php esc_html_e('Book Now', 'trekking-platform-core'); ?></a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content & Sidebar Layout -->
    <div class="trekking-content-area">
        <div class="trekking-container">
            <div class="trekking-layout-grid">

                <!-- Left Main Content Column -->
                <div class="trekking-main-col">

                    <!-- Overview Section -->
                    <section id="overview" class="trekking-section">
                        <h2 class="trekking-section-title"><?php esc_html_e('Overview & Details', 'trekking-platform-core'); ?></h2>
                        <?php if (!empty($gallery_images)) : ?>
                            <div class="trekking-overview-slider" aria-label="<?php esc_attr_e('Trek image gallery', 'trekking-platform-core'); ?>">
                                <div class="trekking-overview-slider-track">
                                    <?php foreach ($gallery_images as $image_id) : ?>
                                        <?php
                                        $image_url = wp_get_attachment_image_url((int) $image_id, 'large');
                                        if (!$image_url) {
                                            continue;
                                        }
                                        ?>
                                        <figure class="trekking-overview-slide">
                                            <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr(get_the_title($post_id)); ?>" loading="lazy" />
                                        </figure>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="trekking-overview-content">
                            <?php if ($overview) : ?>
                                <div class="trekking-text-block">
                                    <?php echo wp_kses_post(wpautop($overview)); ?>
                                </div>
                            <?php else : ?>
                                <div class="trekking-text-block">
                                    <?php the_content(); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($highlights) : ?>
                            <div class="trekking-highlights-box">
                                <h3 class="trekking-highlights-title"><?php echo esc_html($highlights_title); ?></h3>
                                <?php if ($highlights_intro) : ?>
                                    <p class="trekking-highlights-intro"><?php echo esc_html($highlights_intro); ?></p>
                                <?php endif; ?>
                                <ul class="trekking-highlights-list">
                                    <?php
                                    $highlight_items = explode("\n", $highlights);
                                    foreach ($highlight_items as $item) {
                                        $item = trim($item);
                                        if (!empty($item)) {
                                            echo '<li>' . esc_html($item) . '</li>';
                                        }
                                    }
                                    ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($trip_facts)) : ?>
                            <!-- Logistics Facts Grid -->
                            <div class="trekking-logistics-grid">
                                <h3 class="trekking-sub-title"><?php esc_html_e('Trip Facts', 'trekking-platform-core'); ?></h3>
                                <div class="trekking-logistics-cards">
                                    <?php foreach ($trip_facts as $fact) : ?>
                                        <?php $icon_class = !empty($fact['icon_class']) ? (string) $fact['icon_class'] : ''; ?>
                                        <div class="trekking-logistics-card">
                                            <?php if ($icon_class !== '') : ?>
                                                <i class="trek-logistics-icon <?php echo esc_attr($icon_class); ?>" aria-hidden="true"></i>
                                            <?php endif; ?>
                                            <span class="trek-logistics-label"><?php echo esc_html($fact['label']); ?></span>
                                            <span class="trek-logistics-val"><?php echo esc_html($fact['value']); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </section>

                    <!-- Itinerary Section -->
                    <?php if (!empty($itinerary)) : ?>
                        <section id="itinerary" class="trekking-section">
                            <h2 class="trekking-section-title"><?php esc_html_e('Day-to-Day Itinerary', 'trekking-platform-core'); ?></h2>
	                            <div class="trekking-accordion-wrapper">
	                                <?php foreach ($itinerary as $index => $day) : ?>
	                                    <?php
	                                    $day_label = isset($day['day']) ? (string) $day['day'] : '';
	                                    $day_title = isset($day['title']) ? (string) $day['title'] : '';
	                                    $day_subtitle = isset($day['subtitle']) ? (string) $day['subtitle'] : '';
	                                    $day_description = isset($day['description']) ? (string) $day['description'] : '';
	                                    $day_altitude = !empty($day['altitude_m']) ? (int) $day['altitude_m'] : 0;
	                                    $day_facts = isset($day['facts']) && is_array($day['facts']) ? $day['facts'] : array();
	                                    $day_tags = isset($day['tags']) && is_array($day['tags']) ? $day['tags'] : array();
	                                    $day_image_url = !empty($day['image_id']) ? wp_get_attachment_image_url((int) $day['image_id'], 'medium_large') : '';
	                                    $day_gallery_ids = isset($day['gallery_ids']) && is_array($day['gallery_ids']) ? array_map('absint', $day['gallery_ids']) : array();
	                                    ?>
	                                    <div class="trekking-accordion-item <?php echo $index === 0 ? 'active' : ''; ?>">
		                                        <button type="button" class="trekking-accordion-header">
	                                            <span class="trekking-accordion-day"><?php echo esc_html($day_label); ?></span>
	                                            <span class="trekking-accordion-heading">
	                                                <span class="trekking-accordion-title"><?php echo esc_html($day_title); ?></span>
	                                                <?php if ($day_subtitle) : ?>
	                                                    <span class="trekking-accordion-subtitle"><?php echo esc_html($day_subtitle); ?></span>
	                                                <?php endif; ?>
	                                            </span>
	                                            <?php if ($day_altitude > 0) : ?>
	                                                <span class="trekking-itinerary-altitude"><?php echo esc_html(number_format_i18n($day_altitude)); ?>m</span>
	                                            <?php endif; ?>
	                                            <span class="trekking-accordion-icon"></span>
	                                        </button>
	                                        <div class="trekking-accordion-body" style="<?php echo $index === 0 ? 'display:block;' : 'display:none;'; ?>">
	                                            <div class="trekking-itinerary-detail-grid">
	                                                <div class="trekking-itinerary-detail-main">
	                                                    <?php if (!empty($day_facts)) : ?>
	                                                        <div class="trekking-itinerary-facts">
	                                                            <?php foreach ($day_facts as $fact) : ?>
	                                                                <?php
	                                                                $fact_label = isset($fact['label']) ? (string) $fact['label'] : '';
	                                                                $fact_value = isset($fact['value']) ? (string) $fact['value'] : '';
	                                                                $fact_icon = !empty($fact['icon_class']) ? (string) $fact['icon_class'] : '';
	                                                                if ($fact_label === '' || $fact_value === '') {
	                                                                    continue;
	                                                                }
	                                                                ?>
		                                                                <div class="trekking-itinerary-fact <?php echo $fact_icon === '' ? 'no-icon' : ''; ?>">
	                                                                    <?php if ($fact_icon !== '') : ?>
	                                                                        <i class="trekking-itinerary-fact-icon <?php echo esc_attr($fact_icon); ?>" aria-hidden="true"></i>
	                                                                    <?php endif; ?>
	                                                                    <span class="trekking-itinerary-fact-label"><?php echo esc_html($fact_label); ?></span>
	                                                                    <span class="trekking-itinerary-fact-value"><?php echo esc_html($fact_value); ?></span>
	                                                                </div>
	                                                            <?php endforeach; ?>
	                                                        </div>
	                                                    <?php endif; ?>

	                                                    <?php if ($day_description) : ?>
	                                                        <div class="trekking-itinerary-description">
	                                                            <?php echo wp_kses_post(wpautop($day_description)); ?>
	                                                        </div>
	                                                    <?php endif; ?>

	                                                    <?php if (!empty($day_tags)) : ?>
	                                                        <div class="trekking-itinerary-tags">
	                                                            <?php foreach ($day_tags as $tag) : ?>
	                                                                <span><?php echo esc_html($tag); ?></span>
	                                                            <?php endforeach; ?>
	                                                        </div>
	                                                    <?php endif; ?>
	                                                </div>

	                                                <?php if ($day_image_url || !empty($day_gallery_ids)) : ?>
	                                                    <div class="trekking-itinerary-media">
	                                                        <?php if ($day_image_url) : ?>
	                                                            <img class="trekking-itinerary-main-image" src="<?php echo esc_url($day_image_url); ?>" alt="<?php echo esc_attr($day_title); ?>" loading="lazy" />
	                                                        <?php endif; ?>

	                                                        <?php if (!empty($day_gallery_ids)) : ?>
	                                                            <div class="trekking-itinerary-gallery">
	                                                                <?php foreach ($day_gallery_ids as $gallery_id) : ?>
	                                                                    <?php $gallery_url = wp_get_attachment_image_url((int) $gallery_id, 'thumbnail'); ?>
	                                                                    <?php if ($gallery_url) : ?>
	                                                                        <img src="<?php echo esc_url($gallery_url); ?>" alt="<?php echo esc_attr($day_title); ?>" loading="lazy" />
	                                                                    <?php endif; ?>
	                                                                <?php endforeach; ?>
	                                                            </div>
	                                                        <?php endif; ?>
	                                                    </div>
	                                                <?php endif; ?>
	                                            </div>
	                                        </div>
	                                    </div>
	                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endif; ?>

                    <!-- Altitude Profile Chart -->
                    <?php if (!empty($altitude_profile)) : ?>
                        <section class="trekking-section">
                            <h3 class="trekking-sub-title"><?php esc_html_e('Altitude Profile (Elevation Chart)', 'trekking-platform-core'); ?></h3>
                            <div class="trekking-altitude-chart">
                                <div class="trekking-altitude-bars">
                                    <?php
                                    $altitudes = wp_list_pluck($altitude_profile, 'altitude_m');
                                    $max_alt = !empty($altitudes) ? max(1, max($altitudes)) : 1000;
                                    foreach ($altitude_profile as $point) :
                                        $height_pct = min(100, max(15, round(((int)$point['altitude_m'] / $max_alt) * 100)));
                                    ?>
                                        <div class="trekking-altitude-bar-item">
                                            <div class="trekking-altitude-bar-col" style="height: <?php echo esc_attr($height_pct); ?>%;">
                                                <span class="trekking-altitude-tooltip"><?php echo esc_html($point['altitude_m']); ?> m</span>
                                            </div>
                                            <span class="trekking-altitude-day"><?php echo esc_html($point['day']); ?></span>
                                            <span class="trekking-altitude-place"><?php echo esc_html($point['place']); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </section>
                    <?php endif; ?>

                    <!-- Group Pricing & Departures Section -->
                    <section id="departures" class="trekking-section">
                        <h2 class="trekking-section-title"><?php esc_html_e('Upcoming Group Departures', 'trekking-platform-core'); ?></h2>
                        <?php echo do_shortcode('[trek_departures]'); ?>

                        <?php if (!empty($group_pricing)) : ?>
                            <div class="trekking-group-pricing-box">
                                <h3 class="trekking-sub-title"><?php esc_html_e('Group Rates (Discounts)', 'trekking-platform-core'); ?></h3>
                                <p class="description"><?php esc_html_e('Save money by booking together in a group!', 'trekking-platform-core'); ?></p>
                                <div class="trekking-group-pricing-grid">
                                    <?php foreach ($group_pricing as $row) :
                                        $max_people_display = !empty($row['max_people']) ? esc_html($row['max_people']) : '30+';
                                        $min_people = esc_html($row['min_people']);
                                        $people_range = ($min_people === $max_people_display) ? $min_people : $min_people . ' - ' . $max_people_display;
                                    ?>
                                        <div class="trekking-group-pricing-card">
                                            <span class="trekking-group-size"><?php echo sprintf(__('%s People', 'trekking-platform-core'), $people_range); ?></span>
                                            <span class="trekking-group-price">$<?php echo esc_html(number_format($row['price_per_person'], 0)); ?> <small>/ pax</small></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Cost Inclusions / Exclusions -->
                        <?php if ($includes || $excludes) : ?>
                            <div class="trekking-cost-details">
                                <div class="trekking-cost-col">
                                    <h4 class="trekking-cost-title trekking-cost-includes-title"><?php esc_html_e('What\'s Included', 'trekking-platform-core'); ?></h4>
                                    <ul class="trekking-cost-list trekking-includes-list">
                                        <?php
                                        $inc_items = explode("\n", $includes);
                                        foreach ($inc_items as $item) {
                                            $item = trim($item);
                                            if (!empty($item)) {
                                                echo '<li>' . esc_html($item) . '</li>';
                                            }
                                        }
                                        ?>
                                    </ul>
                                </div>
                                <div class="trekking-cost-col">
                                    <h4 class="trekking-cost-title trekking-cost-excludes-title"><?php esc_html_e('What\'s Excluded', 'trekking-platform-core'); ?></h4>
                                    <ul class="trekking-cost-list trekking-excludes-list">
                                        <?php
                                        $exc_items = explode("\n", $excludes);
                                        foreach ($exc_items as $item) {
                                            $item = trim($item);
                                            if (!empty($item)) {
                                                echo '<li>' . esc_html($item) . '</li>';
                                            }
                                        }
                                        ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>
                    </section>

                    <!-- Equipment List Section -->
                    <?php if (!empty($equipment_sections)) : ?>
                        <section id="equipment" class="trekking-section">
                            <h2 class="trekking-section-title"><?php esc_html_e('Equipment & Gear Guide', 'trekking-platform-core'); ?></h2>
                            <div class="trekking-equipment-grid">
                                <?php foreach ($equipment_sections as $sec) :
                                    $image_url = !empty($sec['image_id']) ? wp_get_attachment_image_url($sec['image_id'], 'thumbnail') : '';
                                ?>
                                    <div class="trekking-equipment-card">
                                        <?php if ($image_url) : ?>
                                            <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($sec['heading']); ?>" class="trekking-equipment-icon" />
                                        <?php endif; ?>
                                        <h3 class="trekking-equipment-card-title"><?php echo esc_html($sec['heading']); ?></h3>
                                        <ul class="trekking-equipment-card-list">
                                            <?php foreach ($sec['items'] as $item) : ?>
                                                <li><?php echo esc_html($item); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endif; ?>

                    <!-- FAQs Section -->
                    <?php if (!empty($faqs)) : ?>
                        <section id="faqs" class="trekking-section">
                            <h2 class="trekking-section-title"><?php esc_html_e('Frequently Asked Questions', 'trekking-platform-core'); ?></h2>
                            <div class="trekking-accordion-wrapper">
                                <?php foreach ($faqs as $index => $faq) : ?>
                                    <div class="trekking-accordion-item">
	                                        <button type="button" class="trekking-accordion-header">
                                            <span class="trekking-faq-topic-badge"><?php echo esc_html($faq['topic']); ?></span>
                                            <span class="trekking-accordion-title"><?php echo esc_html($faq['question']); ?></span>
                                            <span class="trekking-accordion-icon"></span>
                                        </button>
                                        <div class="trekking-accordion-body" style="display:none;">
                                            <p><?php echo wp_kses_post($faq['answer']); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endif; ?>

                    <!-- Media (Map & Video) -->
                    <?php if ($map_embed || $video_url) : ?>
                        <section id="media" class="trekking-section">
                            <h2 class="trekking-section-title"><?php esc_html_e('Route Map & Video Tour', 'trekking-platform-core'); ?></h2>

                            <?php if ($map_embed) : ?>
                                <div class="trekking-map-wrapper">
                                    <h3 class="trekking-sub-title"><?php esc_html_e('Trekking Route Map', 'trekking-platform-core'); ?></h3>
                                    <div class="trekking-embed-container">
                                        <?php
                                        if (stripos($map_embed, '<iframe') !== false) {
                                            echo $map_embed;
                                        } else {
                                            echo '<iframe src="' . esc_url($map_embed) . '" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($video_url) : ?>
                                <div class="trekking-video-wrapper">
                                    <h3 class="trekking-sub-title"><?php esc_html_e('Watch Trek Experience', 'trekking-platform-core'); ?></h3>
                                    <div class="trekking-embed-container">
                                        <?php
                                        if (stripos($video_url, '<iframe') !== false) {
                                            echo $video_url;
                                        } else {
                                            // Extract YouTube ID if link
                                            preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $video_url, $match);
                                            $youtube_id = isset($match[1]) ? $match[1] : '';
                                            if ($youtube_id) {
                                                echo '<iframe src="https://www.youtube.com/embed/' . esc_attr($youtube_id) . '" width="100%" height="450" style="border:0;" allowfullscreen=""></iframe>';
                                            } else {
                                                echo '<video src="' . esc_url($video_url) . '" controls style="width:100%;max-height:450px;"></video>';
                                            }
                                        }
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>

                </div>

                <!-- Right Sidebar Column -->
                <aside class="trekking-sidebar-col">
                    <div class="trekking-sidebar-sticky">
                        <!-- Sidebar Pricing & Details Widget -->
                        <div class="trekking-sidebar-widget trekking-booking-widget">
                            <div class="trekking-widget-price">
                                <span class="label"><?php esc_html_e('Price Per Person', 'trekking-platform-core'); ?></span>
                                <span class="val"><?php echo esc_html($price); ?></span>
                            </div>

                            <!-- Embed the Booking Form -->
                            <?php echo do_shortcode('[trek_booking_form trek_id="' . $post_id . '"]'); ?>
                        </div>
                    </div>
                </aside>

            </div>
        </div>
    </div>

    <!-- Related Treks Section -->
    <?php
    $related = trekking_get_related_treks($post_id, 3);
    if (!empty($related)) :
    ?>
        <section class="trekking-related-section">
            <div class="trekking-container">
                <h2 class="trekking-section-title"><?php esc_html_e('You May Also Like', 'trekking-platform-core'); ?></h2>
                <div class="trekking-grid">
                    <?php
                    foreach ($related as $rel) :
                        $rel_id = $rel->ID;
                        $rel_price = trekking_get_trek_price($rel_id);
                        $rel_duration = trekking_get_trek_duration($rel_id);
                        $rel_difficulty = trekking_get_trek_difficulty($rel_id);
                        $rel_image = get_the_post_thumbnail_url($rel_id, 'medium_large');
                        if (!$rel_image) {
                            $rel_image = TREKKING_URL . 'assets/images/placeholder.svg';
                        }
                    ?>
                        <article class="trekking-card">
                            <div class="trekking-card-image" style="background-image: url('<?php echo esc_url($rel_image); ?>');">
                                <?php trekking_render_trek_badges($rel_id); ?>
                            </div>
                            <div class="trekking-card-content">
                                <h3 class="trekking-card-title"><a href="<?php echo esc_url(get_permalink($rel_id)); ?>"><?php echo esc_html($rel->post_title); ?></a></h3>
                                <div class="trekking-card-meta">
                                    <?php if ($rel_duration) : ?>
                                        <span class="trekking-card-meta-item"><?php echo esc_html($rel_duration); ?></span>
                                    <?php endif; ?>
                                    <?php if ($rel_difficulty) : ?>
                                        <span class="trekking-card-meta-item"><?php echo esc_html($rel_difficulty); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="trekking-card-footer">
                                    <div class="trekking-card-price">
                                        <span class="trekking-price-label"><?php esc_html_e('From', 'trekking-platform-core'); ?></span>
                                        <span class="trekking-price-amount"><?php echo esc_html($rel_price); ?></span>
                                    </div>
                                    <a href="<?php echo esc_url(get_permalink($rel_id)); ?>" class="trekking-button trekking-button-outline"><?php esc_html_e('View Details', 'trekking-platform-core'); ?></a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

</div>

<?php
get_footer();
