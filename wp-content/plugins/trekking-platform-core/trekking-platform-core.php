<?php
/**
 * Plugin Name: TrekPress Core
 * Description: Reusable trekking website framework architecture for WordPress agencies.
 * Version: 0.4.4
 * Author: suresh shrestha
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: trekking-platform-core
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('TREKKING_VERSION')) {
    define('TREKKING_VERSION', '0.4.4');
}

if (!defined('TREKKING_FILE')) {
    define('TREKKING_FILE', __FILE__);
}

if (!defined('TREKKING_PATH')) {
    define('TREKKING_PATH', plugin_dir_path(__FILE__));
}

if (!defined('TREKKING_URL')) {
    define('TREKKING_URL', plugin_dir_url(__FILE__));
}

require_once TREKKING_PATH . 'includes/class-trekking-platform-core.php';

Trekking_Framework::boot();
