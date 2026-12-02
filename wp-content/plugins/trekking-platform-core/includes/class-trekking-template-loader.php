<?php

if (!defined('ABSPATH')) {
    exit;
}

class Trekking_Template_Loader
{
    public static function register()
    {
        add_filter('template_include', array(__CLASS__, 'locate_templates'));
    }

    public static function locate_templates($template)
    {
        if (is_singular('trek')) {
            $new_template = self::find_template('single-trek.php');
            if ($new_template) {
                return $new_template;
            }
        } elseif (is_post_type_archive('trek')) {
            $new_template = self::find_template('archive-trek.php');
            if ($new_template) {
                return $new_template;
            }
        } elseif (is_singular('destination')) {
            $new_template = self::find_template('single-destination.php');
            if ($new_template) {
                return $new_template;
            }
        } elseif (is_post_type_archive('destination')) {
            $new_template = self::find_template('archive-destination.php');
            if ($new_template) {
                return $new_template;
            }
        }

        return $template;
    }

    public static function find_template($template_name)
    {
        // Only known framework templates may be loaded through this API.
        $allowed = array('single-trek.php', 'archive-trek.php', 'single-destination.php', 'archive-destination.php', 'booking-form-template.php');
        if (!in_array($template_name, $allowed, true)) {
            return false;
        }

        // Search both override paths in the child before searching the parent.
        $directories = array_unique(array(get_stylesheet_directory(), get_template_directory()));
        foreach ($directories as $directory) {
            foreach (array('trek-templates/', '') as $prefix) {
                $candidate = $directory . '/' . $prefix . $template_name;
                if (file_exists($candidate)) {
                    return $candidate;
                }
            }
        }

        $fallback = TREKKING_PATH . 'templates/' . $template_name;
        return file_exists($fallback) ? $fallback : false;
    }
}
