<?php
/** Real WordPress save/render checks; use only a disposable managed local site. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || getenv('TREKPRESS_TESTS') !== '1') {
    throw new RuntimeException('Requires local WordPress, WP-CLI and TREKPRESS_TESTS=1.');
}
function trekpress_editing_assert($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
$original_user = get_current_user_id();
$company_before = get_option(Trekking_Company_Details::OPTION, null);
$mods_option = 'theme_mods_' . get_stylesheet();
$mods_before = get_option($mods_option, null);
$query_before = $GLOBALS['wp_query'];
$post_before = isset($GLOBALS['post']) ? $GLOBALS['post'] : null;
try {
    $administrators = get_users(array('role' => 'administrator', 'number' => 1));
    trekpress_editing_assert(!empty($administrators), 'A disposable administrator is required.');
    wp_set_current_user($administrators[0]->ID);
    require_once ABSPATH . 'wp-admin/includes/template.php';
    Trekking_Company_Details::register_settings();
    update_option(Trekking_Company_Details::OPTION, array(
        'email' => 'public@example.test', 'phone' => '+977 9800000000',
        'address' => "Synthetic office\nTest address", 'hours' => 'Fixture office hours',
        'facebook' => 'javascript:alert(1)', 'instagram' => 'https://example.test/profile',
        'youtube' => array('invalid shape'), 'unexpected' => 'must not be stored',
    ));
    $details = trekking_get_company_details();
    trekpress_editing_assert($details['email'] === 'public@example.test', 'Company email did not persist.');
    trekpress_editing_assert($details['facebook'] === '' && $details['youtube'] === '', 'Unsafe URLs/invalid shapes were accepted.');
    trekpress_editing_assert(!array_key_exists('unexpected', get_option(Trekking_Company_Details::OPTION)), 'Unexpected fields persisted.');
    ob_start();
    Trekking_Company_Details::render_page();
    $admin = ob_get_clean();
    trekpress_editing_assert(strpos($admin, 'name="_wpnonce"') !== false, 'Settings form is missing nonce protection.');
    trekpress_editing_assert(strpos($admin, 'public@example.test') !== false, 'Saved company value did not reload into the editor.');

    require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
    $manager = new WP_Customize_Manager();
    do_action('customize_register', $manager);
    foreach (array('trekpress_header_button_label', 'trekpress_home_sections_order', 'trekpress_home_show_intro', 'trekpress_home_treks_count', 'trekpress_footer_links_title', 'trekpress_brand_color') as $key) {
        $setting = $manager->get_setting($key);
        trekpress_editing_assert($setting && $setting->capability === 'edit_theme_options', 'Missing/protection failure for ' . $key);
        trekpress_editing_assert((bool) $manager->get_control($key), 'Missing visible control for ' . $key);
    }
    trekpress_editing_assert($manager->get_setting('trekpress_home_sections_order')->sanitize('treks, unknown, intro, treks') === 'treks,intro', 'Homepage sections order sanitization failed.');
    trekpress_editing_assert($manager->get_setting('trekpress_home_treks_count')->sanitize(9999) === 12, 'Count exceeded its bound.');
    trekpress_editing_assert($manager->get_setting('trekpress_home_show_treks')->sanitize('false') === false, 'Checkbox sanitization failed.');
    trekpress_editing_assert($manager->get_setting('trekpress_brand_color')->sanitize('red;display:none') === null, 'Invalid CSS color accepted.');
    foreach (array(
        'trekpress_header_button_label' => 'Fixture header button',
        'trekpress_header_button_url' => 'https://example.test/contact',
        'trekpress_footer_links_title' => 'Fixture footer navigation',
        'trekpress_footer_attribution' => 'Fixture footer message',
        'trekpress_brand_color' => '#123456',
    ) as $key => $value) {
        $manager->set_post_value($key, $value);
        trekpress_editing_assert($manager->get_setting($key)->save() !== false, 'Customizer save failed: ' . $key);
        trekpress_editing_assert(get_theme_mod($key) === $value, 'Customizer value did not persist: ' . $key);
    }
    ob_start();
    include get_template_directory() . '/header.php';
    include get_template_directory() . '/footer.php';
    $rendered = ob_get_clean();
    foreach (array('Fixture header button', 'Fixture footer navigation', 'Fixture footer message', 'public@example.test', 'Synthetic office') as $expected) {
        trekpress_editing_assert(strpos($rendered, $expected) !== false, 'Saved value absent from frontend: ' . $expected);
    }
    trekpress_editing_assert(strpos($rendered, 'javascript:') === false, 'Unsafe URL rendered.');
    do_action('wp_enqueue_scripts');
    $inline = wp_styles()->get_data('trekpress-app', 'after');
    trekpress_editing_assert(strpos(implode('', $inline ?: array()), '--color-brand:#123456') !== false, 'Saved color did not reach frontend variables.');
    $GLOBALS['wp_query'] = new WP_Query(array('page_id' => (int) get_option('page_on_front')));
    set_theme_mod('trekpress_home_sections_order', 'treks,intro');
    set_theme_mod('trekpress_home_show_intro', true);
    set_theme_mod('trekpress_home_show_treks', true);
    set_theme_mod('trekpress_home_treks_title', 'Fixture editable trek heading');
    set_theme_mod('trekpress_home_treks_link_label', 'Fixture editable archive link');
    ob_start();
    include get_template_directory() . '/front-page.php';
    $homepage = ob_get_clean();
    trekpress_editing_assert(strpos($homepage, 'Fixture editable trek heading') !== false && strpos($homepage, 'Fixture editable archive link') !== false, 'Homepage settings did not render.');
    $treks_pos = strpos($homepage, 'id="trekpress-treks"');
    $intro_pos = strpos($homepage, '<h1');
    trekpress_editing_assert($treks_pos !== false && $intro_pos !== false && $treks_pos < $intro_pos, 'Homepage section order treks,intro did not take effect.');
    set_theme_mod('trekpress_home_show_treks', false);
    ob_start();
    include get_template_directory() . '/front-page.php';
    $hidden = ob_get_clean();
    trekpress_editing_assert(strpos($hidden, 'Fixture editable trek heading') === false, 'Homepage section visibility did not update.');
    update_option(Trekking_Company_Details::OPTION, array());
    set_theme_mod('trekpress_footer_attribution', '');
    ob_start();
    include get_template_directory() . '/footer.php';
    $empty = ob_get_clean();
    trekpress_editing_assert(strpos($empty, 'public@example.test') === false && strpos($empty, 'Fixture footer message') === false, 'Cleared values still rendered.');
    wp_set_current_user(0);
    trekpress_editing_assert(!$manager->get_setting('trekpress_header_button_label')->check_capabilities(), 'Anonymous user can edit appearance.');
    $blocked = false;
    $die_handler = function () {
        return function () { throw new RuntimeException('Expected denied access'); };
    };
    add_filter('wp_die_handler', $die_handler);
    try {
        Trekking_Company_Details::render_page();
    } catch (RuntimeException $error) {
        $blocked = true;
    } finally {
        remove_filter('wp_die_handler', $die_handler);
    }
    trekpress_editing_assert($blocked, 'Unauthorized company editor access was not denied.');
    WP_CLI::success('Company settings save/reload, field sanitization, admin nonce/access, Customizer controls, rendered header/footer/homepage, visibility, cleared fields and live color variables passed.');
} finally {
    $GLOBALS['wp_query'] = $query_before;
    $GLOBALS['post'] = $post_before;
    wp_set_current_user($original_user);
    if ($company_before === null) {
        delete_option(Trekking_Company_Details::OPTION);
    } else {
        update_option(Trekking_Company_Details::OPTION, $company_before);
    }
    if ($mods_before === null) {
        delete_option($mods_option);
    } else {
        update_option($mods_option, $mods_before);
    }
}
