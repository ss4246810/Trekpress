<?php

if (!defined('ABSPATH')) {
    exit;
}

class Trekking_Trek_Pages
{
    public static function create_core_pages()
    {
        $pages = array(
            'home' => 'Homepage',
            'treks' => 'Trek Listing',
            'destination' => 'Destination Page',
            'about' => 'About',
            'blog' => 'Blog',
            'contact' => 'Contact',
            'booking' => 'Booking System',
        );

        $created = array();

        foreach ($pages as $slug => $title) {
            $page = get_page_by_path($slug);

            if (!$page) {
                $page_id = wp_insert_post(array(
                    'post_title' => $title,
                    'post_name' => $slug,
                    'post_status' => 'publish',
                    'post_type' => 'page',
                    'post_content' => '',
                ), true);

                if (!is_wp_error($page_id) && $page_id > 0) {
                    $created[$slug] = $page_id;
                }
            } else {
                $created[$slug] = $page->ID;
            }
        }

        if (!get_option('page_on_front') && !empty($created['home'])) {
            update_option('show_on_front', 'page');
            update_option('page_on_front', (int) $created['home']);
        }

        if (!get_option('page_for_posts') && !empty($created['blog'])) {
            update_option('page_for_posts', (int) $created['blog']);
        }
    }
}
