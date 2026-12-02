<?php
/** Replace this file with your design, retaining the plugin template-tag data contract. */
if (!defined('ABSPATH')) {
    exit;
}
if (defined('TREKKING_PATH')) {
    require TREKKING_PATH . 'templates/single-destination.php';
} else {
    get_template_part('single');
}
