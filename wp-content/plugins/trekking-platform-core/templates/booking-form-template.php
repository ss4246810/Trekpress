<?php
/**
 * Booking form template.
 *
 * Can be overridden in a theme by creating <theme-root>/trek-templates/booking-form-template.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$trek_id = isset($trek_id) ? (int)$trek_id : 0;
$all_treks = array();
if ($trek_id <= 0) {
    $all_treks = get_posts(array(
        'post_type' => 'trek',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
    ));
} else {
    $trek_title = get_the_title($trek_id);
}
?>
<div class="trekking-booking-container" id="booking">
    <h3 class="trekking-booking-title"><?php esc_html_e('Request your adventure', 'trekking-platform-core'); ?></h3>
    <p><?php esc_html_e('Send a request for operator confirmation. Prices are estimates in USD; no payment is taken here.', 'trekking-platform-core'); ?></p>
    <form id="trekking-booking-ajax-form" class="trekking-booking-form">
        <div hidden aria-hidden="true"><label>Leave empty<input type="text" name="booking_website" tabindex="-1" autocomplete="off" /></label></div>
        <!-- Form Feedback -->
        <div class="trekking-booking-message" role="status" aria-live="polite" style="display:none;"></div>

        <!-- Trek Selection -->
        <div class="trekking-form-group">
            <label for="booking_trek_id"><?php esc_html_e('Selected Trek', 'trekking-platform-core'); ?></label>
            <?php if ($trek_id > 0) : ?>
                <input type="text" class="trekking-input" readonly value="<?php echo esc_attr($trek_title); ?>" />
                <input type="hidden" name="booking_trek_id" id="booking_trek_id" value="<?php echo esc_attr($trek_id); ?>" />
            <?php else : ?>
                <select name="booking_trek_id" id="booking_trek_id" class="trekking-select" required>
                    <option value=""><?php esc_html_e('-- Choose a Trek --', 'trekking-platform-core'); ?></option>
                    <?php foreach ($all_treks as $item) : ?>
                        <option value="<?php echo esc_attr($item->ID); ?>"><?php echo esc_html($item->post_title); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <!-- Departure Date Selection -->
        <div class="trekking-form-group" id="trekking-departure-group" <?php echo ($trek_id <= 0) ? 'style="display:none;"' : ''; ?>>
            <label for="booking_departure_id"><?php esc_html_e('Departure Date', 'trekking-platform-core'); ?></label>
            <select name="booking_departure_id" id="booking_departure_id" class="trekking-select">
                <option value=""><?php esc_html_e('-- Choose a Date --', 'trekking-platform-core'); ?></option>
                <?php
                if ($trek_id > 0) {
                    $deps = trekking_get_upcoming_departures($trek_id);
                    foreach ($deps as $dep) {
                        $start_date_formatted = date_i18n(get_option('date_format'), strtotime($dep['start_date']));
                        echo '<option value="' . esc_attr($dep['id']) . '" data-start-date="' . esc_attr($dep['start_date']) . '">' . esc_html($start_date_formatted) . ' (' . esc_html(ucfirst($dep['status'])) . ')</option>';
                    }
                }
                ?>
                <option value="custom"><?php esc_html_e('Custom Date Request', 'trekking-platform-core'); ?></option>
            </select>
        </div>

        <!-- Custom Date input (if custom chosen) -->
        <div class="trekking-form-group" id="trekking-custom-date-group" style="display:none;">
            <label for="booking_date"><?php esc_html_e('Preferred Start Date', 'trekking-platform-core'); ?></label>
            <input type="date" name="booking_date" id="booking_date" class="trekking-input" min="<?php echo esc_attr(current_time('Y-m-d')); ?>" />
        </div>

        <!-- Personal Info -->
        <div class="trekking-form-row">
            <div class="trekking-form-group">
                <label for="booking_name"><?php esc_html_e('Full Name', 'trekking-platform-core'); ?></label>
                <input type="text" name="booking_name" id="booking_name" class="trekking-input" required />
            </div>
            <div class="trekking-form-group">
                <label for="booking_email"><?php esc_html_e('Email Address', 'trekking-platform-core'); ?></label>
                <input type="email" name="booking_email" id="booking_email" class="trekking-input" required />
            </div>
        </div>

        <div class="trekking-form-row">
            <div class="trekking-form-group">
                <label for="booking_phone"><?php esc_html_e('Phone Number', 'trekking-platform-core'); ?></label>
                <input type="tel" name="booking_phone" id="booking_phone" class="trekking-input" required />
            </div>
            <div class="trekking-form-group">
                <label for="booking_travelers"><?php esc_html_e('Number of Travelers', 'trekking-platform-core'); ?></label>
                <input type="number" name="booking_travelers" id="booking_travelers" class="trekking-input" value="1" min="1" max="25" required />
            </div>
        </div>

        <!-- Companion Repeater Container -->
        <div id="trekking-companions-container" class="trekking-companions-container" style="display:none;">
            <h4 class="trekking-companions-title"><?php esc_html_e('Companion Travelers Details', 'trekking-platform-core'); ?></h4>
            <div id="trekking-companions-list"></div>
        </div>

        <!-- Real-time Pricing Summary -->
        <div class="trekking-booking-price-summary" id="trekking-price-summary" style="display:none;">
            <div class="trekking-price-summary-row">
                <span><?php esc_html_e('Base Price (Per Person):', 'trekking-platform-core'); ?></span>
                <span id="trekking-base-price-display">$0</span>
            </div>
            <div class="trekking-price-summary-row" id="trekking-group-discount-row" style="display:none;">
                <span><?php esc_html_e('Group Rate (Per Person):', 'trekking-platform-core'); ?></span>
                <span id="trekking-group-price-display">$0</span>
            </div>
            <div class="trekking-price-summary-total-wrapper">
                <div class="trekking-price-summary-row trekking-price-summary-total">
                    <span><?php esc_html_e('Total Price:', 'trekking-platform-core'); ?></span>
                    <span id="trekking-total-price-display">$0</span>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit" id="trekking-booking-submit" class="trekking-button trekking-button-primary trekking-button-block">
            <span class="trekking-btn-text"><?php esc_html_e('Send booking request', 'trekking-platform-core'); ?></span>
            <span class="trekking-loading-spinner" style="display:none;"></span>
        </button>
    </form>
</div>
