<?php
if (!defined('ABSPATH')) {
    exit;
}

class Trekking_Trek_Demo_Importer
{
    private const DEMO_META_KEY = '_trekking_demo_data';
    private const DEMO_VERSION_META_KEY = '_trekking_demo_version';
    private const DEMO_VERSION = '2026-07-real-image-demo';
    private const DEMO_IMPORTED_OPTION = 'trekking_demo_data_imported';

    public static function register()
    {
        add_action('admin_post_trekking_import_demo', array(__CLASS__, 'handle_import'));
        add_action('admin_post_trekking_remove_demo', array(__CLASS__, 'handle_remove'));
    }

    public static function has_demo_data()
    {
        $counts = self::get_demo_counts();
        return isset($counts['total']) && (int) $counts['total'] > 0;
    }

    public static function get_demo_counts()
    {
        $post_types = array(
            'trek' => 'Treks',
            'destination' => 'Destinations',
            'departure' => 'Departures',
            'trek_faq' => 'FAQ Sets',
            'testimonial' => 'Testimonials',
            'trek_booking' => 'Bookings',
            'attachment' => 'Media',
        );

        $counts = array(
            'total' => 0,
            'posts' => array(),
            'terms' => 0,
        );

        foreach ($post_types as $post_type => $label) {
            $count = self::count_demo_posts($post_type);
            $counts['posts'][$post_type] = array(
                'label' => $label,
                'count' => $count,
            );
            $counts['total'] += $count;
        }

        $counts['terms'] = self::count_demo_terms();
        $counts['total'] += $counts['terms'];

        return $counts;
    }

    public static function handle_import()
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'trekking-platform-core'));
        }

        check_admin_referer('trekking_import_demo_action', 'trekking_import_demo_nonce');

        $images = self::get_demo_images();
        $destinations = self::create_destinations($images);
        $terms = self::create_terms();
        $treks = self::create_treks($destinations, $terms, $images);
        $departures = self::create_departures($treks);

        self::create_faqs($treks, $terms);
        self::create_testimonials($treks, $images);
        self::create_bookings($treks, $departures);

        update_option(self::DEMO_IMPORTED_OPTION, '1', false);
        wp_safe_redirect(admin_url('admin.php?page=trekking-framework&demo_imported=1'));
        exit;
    }

    public static function handle_remove()
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'trekking-platform-core'));
        }

        check_admin_referer('trekking_remove_demo_action', 'trekking_remove_demo_nonce');

        $deleted = self::delete_demo_posts();
        $deleted += self::delete_demo_terms();

        delete_option(self::DEMO_IMPORTED_OPTION);

        wp_safe_redirect(admin_url('admin.php?page=trekking-framework&demo_removed=' . absint($deleted)));
        exit;
    }

    private static function create_destinations($images)
    {
        $items = array(
            'nepal' => array(
                'title' => 'Nepal',
                'country' => 'Nepal',
                'featured' => '1',
                'image' => 'nepal',
                'content' => 'Nepal is a high-Himalayan trekking hub with classic teahouse trails, remote camping routes, deep cultural valleys, and access to the Everest, Annapurna, Langtang, Manaslu, Mustang, and Dolpo regions.',
            ),
            'bhutan' => array(
                'title' => 'Bhutan',
                'country' => 'Bhutan',
                'featured' => '1',
                'image' => 'bhutan',
                'content' => 'Bhutan combines forested Himalayan trails, fortress monasteries, quiet villages, and carefully managed cultural travel across routes such as Druk Path and the Bumthang valleys.',
            ),
            'tibet' => array(
                'title' => 'Tibet',
                'country' => 'China',
                'featured' => '0',
                'image' => 'tibet',
                'content' => 'Tibet offers high plateau journeys, sacred kora routes, ancient monasteries, and overland Himalayan crossings for travelers prepared for altitude and wide-open landscapes.',
            ),
            'india-himalaya' => array(
                'title' => 'India Himalaya',
                'country' => 'India',
                'featured' => '0',
                'image' => 'india',
                'content' => 'The Indian Himalaya includes alpine meadows, glacier valleys, old trade routes, and distinctive mountain cultures across Ladakh, Sikkim, Uttarakhand, and Himachal Pradesh.',
            ),
        );

        $destinations = array();

        foreach ($items as $key => $item) {
            $image_id = isset($images[$item['image']]) ? (int) $images[$item['image']] : 0;
            $destinations[$key] = self::get_or_create_post('destination', $item['title'], array(
                'post_content' => $item['content'],
                'post_status' => 'publish',
            ), array(
                'destination_country' => $item['country'],
                'destination_featured' => $item['featured'],
                '_thumbnail_id' => $image_id,
            ));
        }

        return $destinations;
    }

    private static function create_terms()
    {
        $term_groups = array(
            'trek_region' => array(
                'Khumbu',
                'Annapurna',
                'Langtang',
                'Manaslu',
                'Mustang',
                'Mardi Himal',
                'Bhutan Himalaya',
                'Tibet Kailash',
            ),
            'trek_difficulty' => array(
                'Easy',
                'Moderate',
                'Challenging',
                'Strenuous',
            ),
            'trek_season' => array(
                'Spring',
                'Summer',
                'Monsoon',
                'Autumn',
                'Winter',
            ),
            'faq_topic' => array(
                'Safety & Health',
                'Logistics',
                'Permits',
                'Gear & Packing',
                'Booking',
            ),
        );

        $terms = array();

        foreach ($term_groups as $taxonomy => $names) {
            foreach ($names as $name) {
                $terms[$taxonomy][self::term_key($name)] = self::get_or_create_term($name, $taxonomy);
            }
        }

        return $terms;
    }

    private static function create_treks($destinations, $terms, $images)
    {
        $trek_data = self::get_trek_data($destinations, $images);
        $treks = array();

        foreach ($trek_data as $key => $trek) {
            $meta = $trek['meta'];
            $meta['trek_destination_ids'] = array((int) $trek['destination_id']);
            $meta['_thumbnail_id'] = isset($images[$trek['image']]) ? (int) $images[$trek['image']] : 0;
            $meta['trek_slider_image_ids'] = self::image_ids($images, $trek['gallery']);
            $meta['trek_gallery_ids'] = $meta['trek_slider_image_ids'];
            $meta['trek_itinerary'] = self::add_itinerary_media($meta['trek_itinerary'], $meta['trek_slider_image_ids']);

            $trek_id = self::get_or_create_post('trek', $trek['title'], array(
                'post_content' => $trek['content'],
                'post_excerpt' => $trek['excerpt'],
                'post_status' => 'publish',
            ), $meta);

            $treks[$key] = array(
                'id' => $trek_id,
                'title' => $trek['title'],
                'duration' => (int) $meta['trek_duration'],
                'price' => (float) $meta['trek_price'],
            );

            if ($trek_id > 0) {
                self::set_trek_terms($trek_id, $trek, $terms);
            }
        }

        return $treks;
    }

    private static function get_trek_data($destinations, $images)
    {
        return array(
            'everest-base-camp' => array(
                'title' => 'Everest Base Camp Trek',
                'destination_id' => isset($destinations['nepal']) ? (int) $destinations['nepal'] : 0,
                'image' => 'everest',
                'gallery' => array('everest', 'khumbu', 'gokyo'),
                'region' => 'Khumbu',
                'difficulty' => 'Challenging',
                'seasons' => array('Spring', 'Autumn'),
                'excerpt' => 'A classic high-altitude journey to the base of the world highest mountain through Sherpa villages and glacier valleys.',
                'content' => 'The Everest Base Camp Trek follows the Dudh Koshi valley into the heart of the Khumbu. The route connects Lukla, Namche Bazaar, Tengboche, Dingboche, Lobuche, Gorak Shep, Everest Base Camp, and Kala Patthar with strong acclimatization pacing and rich Sherpa culture throughout the trail.',
                'meta' => array(
                    'trek_display_order' => 1,
                    'trek_duration' => 14,
                    'trek_duration_nights' => 13,
                    'trek_max_altitude' => 5545,
                    'trek_price' => 1295,
                    'trek_group_size' => 12,
                    'trek_start_location' => 'Lukla',
                    'trek_end_location' => 'Lukla',
                    'trek_transport' => 'Kathmandu airport transfers, domestic flights, and private vehicles',
                    'trek_accommodation' => 'teahouse',
                    'trek_meal_plan' => 'full-board',
                    'trek_booking_url' => '',
                    'trek_featured' => '1',
                    'trek_overview' => 'A fully paced Everest route with acclimatization in Namche and Dingboche, monastery visits, glacier walking, and sunrise from Kala Patthar.',
                    'trek_highlights_title' => 'Everest Base Camp Highlights',
                    'trek_highlights_intro' => 'Designed for travelers who want the famous Khumbu experience with enough time to adapt to altitude.',
                    'trek_highlights' => "Stand at Everest Base Camp\nSunrise from Kala Patthar\nNamche Bazaar and Tengboche Monastery\nSherpa villages, suspension bridges, and Himalayan panoramas\nGuided acclimatization walks",
                    'trek_cost_includes' => self::default_includes(),
                    'trek_cost_excludes' => self::default_excludes(),
                    'trek_reviews' => 'Best for fit first-time Nepal trekkers who want the iconic Everest experience and a strong support system.',
                    'trek_map_embed' => '',
                    'trek_video_url' => '',
                    'trek_itinerary' => self::build_itinerary(array(
                        'Arrival in Kathmandu and trek briefing',
                        'Fly to Lukla and trek to Phakding',
                        'Trek to Namche Bazaar',
                        'Acclimatization walk above Namche',
                        'Trek to Tengboche Monastery',
                        'Trek to Dingboche',
                        'Dingboche acclimatization hike',
                        'Trek to Lobuche via the memorial trail',
                        'Gorak Shep and Everest Base Camp',
                        'Kala Patthar sunrise and descend to Pheriche',
                        'Return to Namche Bazaar',
                        'Trek back to Lukla',
                        'Fly to Kathmandu',
                        'Final departure',
                    )),
                    'trek_altitude_profile' => array(
                        array('day' => 'Day 1', 'place' => 'Kathmandu', 'altitude_m' => 1400),
                        array('day' => 'Day 2', 'place' => 'Phakding', 'altitude_m' => 2610),
                        array('day' => 'Day 3', 'place' => 'Namche Bazaar', 'altitude_m' => 3440),
                        array('day' => 'Day 5', 'place' => 'Tengboche', 'altitude_m' => 3860),
                        array('day' => 'Day 7', 'place' => 'Dingboche', 'altitude_m' => 4410),
                        array('day' => 'Day 8', 'place' => 'Lobuche', 'altitude_m' => 4940),
                        array('day' => 'Day 9', 'place' => 'Everest Base Camp', 'altitude_m' => 5364),
                        array('day' => 'Day 10', 'place' => 'Kala Patthar', 'altitude_m' => 5545),
                    ),
                    'trek_group_pricing' => self::group_prices(array(
                        array(1, 3, 1295),
                        array(4, 7, 1195),
                        array(8, 12, 1095),
                    )),
                    'trek_equipment_sections' => self::equipment_sections($images, 'everest'),
                ),
            ),
            'annapurna-circuit' => array(
                'title' => 'Annapurna Circuit Trek',
                'destination_id' => isset($destinations['nepal']) ? (int) $destinations['nepal'] : 0,
                'image' => 'annapurna',
                'gallery' => array('annapurna', 'mardi', 'mustang'),
                'region' => 'Annapurna',
                'difficulty' => 'Challenging',
                'seasons' => array('Spring', 'Autumn'),
                'excerpt' => 'A varied Himalayan circuit crossing Thorong La Pass from green valleys into the dry trans-Himalayan plateau.',
                'content' => 'The Annapurna Circuit is a complete mountain journey through forests, old villages, high desert, and the Thorong La Pass. It is ideal for trekkers who want changing landscapes, cultural variety, and a classic pass crossing.',
                'meta' => array(
                    'trek_display_order' => 2,
                    'trek_duration' => 12,
                    'trek_duration_nights' => 11,
                    'trek_max_altitude' => 5416,
                    'trek_price' => 995,
                    'trek_group_size' => 12,
                    'trek_start_location' => 'Dharapani',
                    'trek_end_location' => 'Jomsom',
                    'trek_transport' => 'Private jeep, local mountain transport, and flight or road return',
                    'trek_accommodation' => 'teahouse',
                    'trek_meal_plan' => 'full-board',
                    'trek_booking_url' => '',
                    'trek_featured' => '1',
                    'trek_overview' => 'A compact Annapurna itinerary with Manang acclimatization and the Thorong La crossing as the main objective.',
                    'trek_highlights_title' => 'Annapurna Circuit Highlights',
                    'trek_highlights_intro' => 'A balanced route for trekkers who want both scenery and a major pass crossing.',
                    'trek_highlights' => "Thorong La Pass at 5,416m\nManang village and Gangapurna views\nApple orchards, pine forests, and dry Mustang valleys\nMuktinath temple and Kali Gandaki gorge\nFlexible road/flight return options",
                    'trek_cost_includes' => self::default_includes(),
                    'trek_cost_excludes' => self::default_excludes(),
                    'trek_reviews' => 'Best for trekkers who want a varied route with a high pass and changing terrain every few days.',
                    'trek_map_embed' => '',
                    'trek_video_url' => '',
                    'trek_itinerary' => self::build_itinerary(array(
                        'Drive to Dharapani',
                        'Trek to Chame',
                        'Trek to Upper Pisang',
                        'Trek to Manang via Ghyaru',
                        'Acclimatization in Manang',
                        'Trek to Yak Kharka',
                        'Trek to Thorong Phedi',
                        'Cross Thorong La and descend to Muktinath',
                        'Trek to Jomsom via Kagbeni',
                        'Fly or drive to Pokhara',
                        'Return to Kathmandu',
                        'Final departure',
                    )),
                    'trek_altitude_profile' => array(
                        array('day' => 'Day 1', 'place' => 'Dharapani', 'altitude_m' => 1860),
                        array('day' => 'Day 2', 'place' => 'Chame', 'altitude_m' => 2670),
                        array('day' => 'Day 3', 'place' => 'Upper Pisang', 'altitude_m' => 3300),
                        array('day' => 'Day 4', 'place' => 'Manang', 'altitude_m' => 3540),
                        array('day' => 'Day 6', 'place' => 'Yak Kharka', 'altitude_m' => 4050),
                        array('day' => 'Day 7', 'place' => 'Thorong Phedi', 'altitude_m' => 4450),
                        array('day' => 'Day 8', 'place' => 'Thorong La Pass', 'altitude_m' => 5416),
                        array('day' => 'Day 9', 'place' => 'Muktinath', 'altitude_m' => 3760),
                    ),
                    'trek_group_pricing' => self::group_prices(array(
                        array(1, 3, 995),
                        array(4, 7, 925),
                        array(8, 12, 850),
                    )),
                    'trek_equipment_sections' => self::equipment_sections($images, 'annapurna'),
                ),
            ),
            'langtang-valley' => array(
                'title' => 'Langtang Valley Trek',
                'destination_id' => isset($destinations['nepal']) ? (int) $destinations['nepal'] : 0,
                'image' => 'langtang',
                'gallery' => array('langtang', 'nepal', 'mardi'),
                'region' => 'Langtang',
                'difficulty' => 'Moderate',
                'seasons' => array('Spring', 'Autumn', 'Winter'),
                'excerpt' => 'A shorter Himalayan trek through forests, yak pastures, Tamang villages, and the Kyanjin Gompa alpine basin.',
                'content' => 'The Langtang Valley Trek is a strong choice for travelers with limited time. The trail climbs from subtropical forest to the glacier basin of Kyanjin Gompa, with excellent day hikes toward Kyanjin Ri or Tserko Ri.',
                'meta' => array(
                    'trek_display_order' => 3,
                    'trek_duration' => 8,
                    'trek_duration_nights' => 7,
                    'trek_max_altitude' => 4773,
                    'trek_price' => 695,
                    'trek_group_size' => 10,
                    'trek_start_location' => 'Syabrubesi',
                    'trek_end_location' => 'Syabrubesi',
                    'trek_transport' => 'Private jeep from Kathmandu and return',
                    'trek_accommodation' => 'teahouse',
                    'trek_meal_plan' => 'full-board',
                    'trek_booking_url' => '',
                    'trek_featured' => '1',
                    'trek_overview' => 'A compact route with big mountain views, village culture, and optional high viewpoints from Kyanjin Gompa.',
                    'trek_highlights_title' => 'Langtang Valley Highlights',
                    'trek_highlights_intro' => 'A shorter Nepal trek with excellent altitude gain and strong cultural character.',
                    'trek_highlights' => "Kyanjin Gompa alpine settlement\nOptional Kyanjin Ri viewpoint\nTamang village culture\nLangtang National Park forests\nGood choice for shorter holidays",
                    'trek_cost_includes' => self::default_includes(),
                    'trek_cost_excludes' => self::default_excludes(),
                    'trek_reviews' => 'Best for travelers who want a rewarding trek without committing to two full weeks in the mountains.',
                    'trek_map_embed' => '',
                    'trek_video_url' => '',
                    'trek_itinerary' => self::build_itinerary(array(
                        'Drive to Syabrubesi',
                        'Trek to Lama Hotel',
                        'Trek to Langtang Village',
                        'Trek to Kyanjin Gompa',
                        'Kyanjin Ri acclimatization hike',
                        'Return to Lama Hotel',
                        'Trek to Syabrubesi',
                        'Drive back to Kathmandu',
                    )),
                    'trek_altitude_profile' => array(
                        array('day' => 'Day 1', 'place' => 'Syabrubesi', 'altitude_m' => 1503),
                        array('day' => 'Day 2', 'place' => 'Lama Hotel', 'altitude_m' => 2470),
                        array('day' => 'Day 3', 'place' => 'Langtang Village', 'altitude_m' => 3430),
                        array('day' => 'Day 4', 'place' => 'Kyanjin Gompa', 'altitude_m' => 3865),
                        array('day' => 'Day 5', 'place' => 'Kyanjin Ri', 'altitude_m' => 4773),
                    ),
                    'trek_group_pricing' => self::group_prices(array(
                        array(1, 3, 695),
                        array(4, 7, 625),
                        array(8, 10, 575),
                    )),
                    'trek_equipment_sections' => self::equipment_sections($images, 'langtang'),
                ),
            ),
            'manaslu-circuit' => array(
                'title' => 'Manaslu Circuit Trek',
                'destination_id' => isset($destinations['nepal']) ? (int) $destinations['nepal'] : 0,
                'image' => 'manaslu',
                'gallery' => array('manaslu', 'annapurna', 'nepal'),
                'region' => 'Manaslu',
                'difficulty' => 'Strenuous',
                'seasons' => array('Spring', 'Autumn'),
                'excerpt' => 'A remote circuit around Manaslu with Tibetan-influenced villages and the dramatic Larkya La crossing.',
                'content' => 'The Manaslu Circuit Trek is a remote and powerful route for experienced trekkers. It follows the Budhi Gandaki valley into high Buddhist villages before crossing Larkya La and joining the Annapurna side.',
                'meta' => array(
                    'trek_display_order' => 4,
                    'trek_duration' => 16,
                    'trek_duration_nights' => 15,
                    'trek_max_altitude' => 5106,
                    'trek_price' => 1395,
                    'trek_group_size' => 10,
                    'trek_start_location' => 'Machha Khola',
                    'trek_end_location' => 'Dharapani',
                    'trek_transport' => 'Private jeep transfers and mountain road transport',
                    'trek_accommodation' => 'teahouse',
                    'trek_meal_plan' => 'full-board',
                    'trek_booking_url' => '',
                    'trek_featured' => '1',
                    'trek_overview' => 'A longer remote trek with restricted-area permits, quieter trails, and a major pass crossing.',
                    'trek_highlights_title' => 'Manaslu Circuit Highlights',
                    'trek_highlights_intro' => 'A strong option for trekkers who want a less crowded alternative to the classic circuits.',
                    'trek_highlights' => "Larkya La Pass at 5,106m\nViews of Manaslu, Himalchuli, and Ganesh Himal\nTibetan-influenced villages around Samagaon\nRestricted-area trekking experience\nRemote valleys and quieter trails",
                    'trek_cost_includes' => self::default_includes("Restricted-area permit support\nConservation area permits"),
                    'trek_cost_excludes' => self::default_excludes(),
                    'trek_reviews' => 'Best for experienced trekkers who want remoteness, culture, and a demanding pass.',
                    'trek_map_embed' => '',
                    'trek_video_url' => '',
                    'trek_itinerary' => self::build_itinerary(array(
                        'Drive to Machha Khola',
                        'Trek to Jagat',
                        'Trek to Deng',
                        'Trek to Namrung',
                        'Trek to Lho',
                        'Trek to Samagaon',
                        'Acclimatization around Samagaon',
                        'Trek to Samdo',
                        'Acclimatization walk near Samdo',
                        'Trek to Dharamsala',
                        'Cross Larkya La and descend to Bimthang',
                        'Rest and explore Bimthang',
                        'Trek to Tilije',
                        'Trek to Dharapani',
                        'Drive to Kathmandu',
                        'Final departure',
                    )),
                    'trek_altitude_profile' => array(
                        array('day' => 'Day 1', 'place' => 'Machha Khola', 'altitude_m' => 930),
                        array('day' => 'Day 4', 'place' => 'Namrung', 'altitude_m' => 2630),
                        array('day' => 'Day 6', 'place' => 'Samagaon', 'altitude_m' => 3530),
                        array('day' => 'Day 8', 'place' => 'Samdo', 'altitude_m' => 3860),
                        array('day' => 'Day 10', 'place' => 'Dharamsala', 'altitude_m' => 4460),
                        array('day' => 'Day 11', 'place' => 'Larkya La', 'altitude_m' => 5106),
                        array('day' => 'Day 12', 'place' => 'Bimthang', 'altitude_m' => 3720),
                    ),
                    'trek_group_pricing' => self::group_prices(array(
                        array(1, 2, 1395),
                        array(3, 6, 1295),
                        array(7, 10, 1195),
                    )),
                    'trek_equipment_sections' => self::equipment_sections($images, 'manaslu'),
                ),
            ),
            'upper-mustang' => array(
                'title' => 'Upper Mustang Trek',
                'destination_id' => isset($destinations['nepal']) ? (int) $destinations['nepal'] : 0,
                'image' => 'mustang',
                'gallery' => array('mustang', 'annapurna', 'tibet'),
                'region' => 'Mustang',
                'difficulty' => 'Moderate',
                'seasons' => array('Spring', 'Monsoon', 'Autumn'),
                'excerpt' => 'A dry trans-Himalayan trek into walled villages, cave monasteries, and the old kingdom of Lo Manthang.',
                'content' => 'Upper Mustang is a cultural trek through the rain-shadow region north of the Annapurna range. It suits travelers looking for dry landscapes, Tibetan Buddhist heritage, and village-to-village walking with strong permit planning.',
                'meta' => array(
                    'trek_display_order' => 5,
                    'trek_duration' => 15,
                    'trek_duration_nights' => 14,
                    'trek_max_altitude' => 4230,
                    'trek_price' => 1695,
                    'trek_group_size' => 10,
                    'trek_start_location' => 'Jomsom',
                    'trek_end_location' => 'Jomsom',
                    'trek_transport' => 'Pokhara transfers and Jomsom flight or road connection',
                    'trek_accommodation' => 'teahouse',
                    'trek_meal_plan' => 'full-board',
                    'trek_booking_url' => '',
                    'trek_featured' => '0',
                    'trek_overview' => 'A cultural route into the former kingdom of Mustang with dry trails that can work well during the summer monsoon.',
                    'trek_highlights_title' => 'Upper Mustang Highlights',
                    'trek_highlights_intro' => 'A high-desert Himalayan journey focused on culture, history, and unique landscapes.',
                    'trek_highlights' => "Lo Manthang walled city\nAncient caves and monasteries\nKali Gandaki and Mustang desert landscapes\nGood monsoon-season option\nRestricted-area cultural trekking",
                    'trek_cost_includes' => self::default_includes("Upper Mustang restricted-area permit support\nAnnapurna conservation permit"),
                    'trek_cost_excludes' => self::default_excludes(),
                    'trek_reviews' => 'Best for culture-focused travelers and photographers who want a dry Himalayan route.',
                    'trek_map_embed' => '',
                    'trek_video_url' => '',
                    'trek_itinerary' => self::build_itinerary(array(
                        'Fly or drive to Pokhara',
                        'Fly to Jomsom and trek to Kagbeni',
                        'Trek to Chele',
                        'Trek to Syangboche',
                        'Trek to Ghami',
                        'Trek to Tsarang',
                        'Trek to Lo Manthang',
                        'Explore Lo Manthang',
                        'Visit Chhoser caves',
                        'Trek to Yara',
                        'Trek to Tangge',
                        'Trek to Chhusang',
                        'Trek to Jomsom',
                        'Return to Pokhara',
                        'Return to Kathmandu',
                    )),
                    'trek_altitude_profile' => array(
                        array('day' => 'Day 2', 'place' => 'Kagbeni', 'altitude_m' => 2800),
                        array('day' => 'Day 4', 'place' => 'Syangboche', 'altitude_m' => 3800),
                        array('day' => 'Day 6', 'place' => 'Tsarang', 'altitude_m' => 3560),
                        array('day' => 'Day 7', 'place' => 'Lo Manthang', 'altitude_m' => 3840),
                        array('day' => 'Day 10', 'place' => 'Yara', 'altitude_m' => 3650),
                        array('day' => 'Day 12', 'place' => 'Chhusang', 'altitude_m' => 2980),
                    ),
                    'trek_group_pricing' => self::group_prices(array(
                        array(1, 2, 1695),
                        array(3, 6, 1575),
                        array(7, 10, 1450),
                    )),
                    'trek_equipment_sections' => self::equipment_sections($images, 'mustang'),
                ),
            ),
            'mardi-himal' => array(
                'title' => 'Mardi Himal Trek',
                'destination_id' => isset($destinations['nepal']) ? (int) $destinations['nepal'] : 0,
                'image' => 'mardi',
                'gallery' => array('mardi', 'annapurna', 'nepal'),
                'region' => 'Mardi Himal',
                'difficulty' => 'Easy',
                'seasons' => array('Spring', 'Autumn', 'Winter'),
                'excerpt' => 'A short ridge trek near Pokhara with close views of Machhapuchhre, Annapurna South, and Hiunchuli.',
                'content' => 'The Mardi Himal Trek is a compact Annapurna route with forest camps, ridge walking, and close mountain viewpoints. It works well as a first trek or a short add-on from Pokhara.',
                'meta' => array(
                    'trek_display_order' => 6,
                    'trek_duration' => 7,
                    'trek_duration_nights' => 6,
                    'trek_max_altitude' => 4500,
                    'trek_price' => 545,
                    'trek_group_size' => 12,
                    'trek_start_location' => 'Kande',
                    'trek_end_location' => 'Siding',
                    'trek_transport' => 'Pokhara road transfers',
                    'trek_accommodation' => 'teahouse',
                    'trek_meal_plan' => 'full-board',
                    'trek_booking_url' => '',
                    'trek_featured' => '0',
                    'trek_overview' => 'A short and scenic Annapurna route with strong mountain views and less time commitment.',
                    'trek_highlights_title' => 'Mardi Himal Highlights',
                    'trek_highlights_intro' => 'Ideal for a short Nepal trek with good views from a compact route.',
                    'trek_highlights' => "Mardi Himal Base Camp viewpoint\nClose Machhapuchhre views\nForest camps and ridge trails\nQuick access from Pokhara\nGood first Himalayan trek",
                    'trek_cost_includes' => self::default_includes(),
                    'trek_cost_excludes' => self::default_excludes(),
                    'trek_reviews' => 'Best for travelers short on time who still want a real mountain trek.',
                    'trek_map_embed' => '',
                    'trek_video_url' => '',
                    'trek_itinerary' => self::build_itinerary(array(
                        'Drive to Kande and trek to Deurali',
                        'Trek to Forest Camp',
                        'Trek to Low Camp',
                        'Trek to High Camp',
                        'Mardi Base Camp viewpoint and return to Low Camp',
                        'Trek to Siding and drive to Pokhara',
                        'Buffer day or return to Kathmandu',
                    )),
                    'trek_altitude_profile' => array(
                        array('day' => 'Day 1', 'place' => 'Deurali', 'altitude_m' => 2100),
                        array('day' => 'Day 2', 'place' => 'Forest Camp', 'altitude_m' => 2600),
                        array('day' => 'Day 3', 'place' => 'Low Camp', 'altitude_m' => 2970),
                        array('day' => 'Day 4', 'place' => 'High Camp', 'altitude_m' => 3580),
                        array('day' => 'Day 5', 'place' => 'Mardi Viewpoint', 'altitude_m' => 4500),
                    ),
                    'trek_group_pricing' => self::group_prices(array(
                        array(1, 3, 545),
                        array(4, 7, 495),
                        array(8, 12, 450),
                    )),
                    'trek_equipment_sections' => self::equipment_sections($images, 'mardi'),
                ),
            ),
            'gokyo-renjo-la' => array(
                'title' => 'Gokyo Lakes and Renjo La Trek',
                'destination_id' => isset($destinations['nepal']) ? (int) $destinations['nepal'] : 0,
                'image' => 'gokyo',
                'gallery' => array('gokyo', 'everest', 'khumbu'),
                'region' => 'Khumbu',
                'difficulty' => 'Challenging',
                'seasons' => array('Spring', 'Autumn'),
                'excerpt' => 'A quieter Everest-region route through turquoise Gokyo Lakes, Gokyo Ri, and the Renjo La pass.',
                'content' => 'The Gokyo Lakes and Renjo La Trek is a scenic alternative to the main Everest Base Camp trail. It focuses on lake basins, wide views of Everest, Cho Oyu, and Makalu, and a high pass crossing toward Thame.',
                'meta' => array(
                    'trek_display_order' => 7,
                    'trek_duration' => 13,
                    'trek_duration_nights' => 12,
                    'trek_max_altitude' => 5360,
                    'trek_price' => 1245,
                    'trek_group_size' => 10,
                    'trek_start_location' => 'Lukla',
                    'trek_end_location' => 'Lukla',
                    'trek_transport' => 'Domestic flights and Kathmandu transfers',
                    'trek_accommodation' => 'teahouse',
                    'trek_meal_plan' => 'full-board',
                    'trek_booking_url' => '',
                    'trek_featured' => '0',
                    'trek_overview' => 'A lake-focused Khumbu trek with a high pass and a quieter profile than the standard base camp route.',
                    'trek_highlights_title' => 'Gokyo and Renjo La Highlights',
                    'trek_highlights_intro' => 'A strong choice for Everest views, glacial lakes, and a pass crossing.',
                    'trek_highlights' => "Gokyo Lakes and Ngozumpa Glacier\nGokyo Ri sunrise viewpoint\nRenjo La high pass\nQuieter Khumbu villages\nEverest, Cho Oyu, and Makalu views",
                    'trek_cost_includes' => self::default_includes(),
                    'trek_cost_excludes' => self::default_excludes(),
                    'trek_reviews' => 'Best for return visitors or trekkers wanting Everest views away from the busiest trail sections.',
                    'trek_map_embed' => '',
                    'trek_video_url' => '',
                    'trek_itinerary' => self::build_itinerary(array(
                        'Fly to Lukla and trek to Phakding',
                        'Trek to Namche Bazaar',
                        'Acclimatization above Namche',
                        'Trek to Dole',
                        'Trek to Machhermo',
                        'Trek to Gokyo',
                        'Climb Gokyo Ri and explore lakes',
                        'Cross Renjo La to Lungden',
                        'Trek to Thame',
                        'Trek to Namche Bazaar',
                        'Trek to Lukla',
                        'Fly to Kathmandu',
                        'Final departure',
                    )),
                    'trek_altitude_profile' => array(
                        array('day' => 'Day 1', 'place' => 'Phakding', 'altitude_m' => 2610),
                        array('day' => 'Day 2', 'place' => 'Namche Bazaar', 'altitude_m' => 3440),
                        array('day' => 'Day 4', 'place' => 'Dole', 'altitude_m' => 4200),
                        array('day' => 'Day 5', 'place' => 'Machhermo', 'altitude_m' => 4470),
                        array('day' => 'Day 6', 'place' => 'Gokyo', 'altitude_m' => 4790),
                        array('day' => 'Day 7', 'place' => 'Gokyo Ri', 'altitude_m' => 5360),
                        array('day' => 'Day 8', 'place' => 'Renjo La', 'altitude_m' => 5360),
                    ),
                    'trek_group_pricing' => self::group_prices(array(
                        array(1, 3, 1245),
                        array(4, 7, 1150),
                        array(8, 10, 1065),
                    )),
                    'trek_equipment_sections' => self::equipment_sections($images, 'gokyo'),
                ),
            ),
            'druk-path' => array(
                'title' => 'Bhutan Druk Path Trek',
                'destination_id' => isset($destinations['bhutan']) ? (int) $destinations['bhutan'] : 0,
                'image' => 'bhutan',
                'gallery' => array('bhutan', 'india', 'nepal'),
                'region' => 'Bhutan Himalaya',
                'difficulty' => 'Moderate',
                'seasons' => array('Spring', 'Autumn'),
                'excerpt' => 'A short Bhutan trek linking Paro and Thimphu through forests, lakes, ridge camps, and monastery visits.',
                'content' => 'The Druk Path Trek is Bhutan classic short trekking route. It links Paro and Thimphu with high camps, lakes, yak pastures, and cultural stops including the Tiger Nest Monastery.',
                'meta' => array(
                    'trek_display_order' => 8,
                    'trek_duration' => 7,
                    'trek_duration_nights' => 6,
                    'trek_max_altitude' => 4210,
                    'trek_price' => 1895,
                    'trek_group_size' => 10,
                    'trek_start_location' => 'Paro',
                    'trek_end_location' => 'Thimphu',
                    'trek_transport' => 'Private Bhutan vehicle support',
                    'trek_accommodation' => 'mixed',
                    'trek_meal_plan' => 'full-board',
                    'trek_booking_url' => '',
                    'trek_featured' => '0',
                    'trek_overview' => 'A short Bhutan itinerary blending trekking camps with cultural visits in Paro and Thimphu.',
                    'trek_highlights_title' => 'Druk Path Highlights',
                    'trek_highlights_intro' => 'A good Bhutan starter route with culture before and after the trek.',
                    'trek_highlights' => "Tiger Nest Monastery hike\nHigh lakes and yak pasture camps\nParo to Thimphu traverse\nBhutanese fortress and monastery visits\nPrivate guided travel model",
                    'trek_cost_includes' => self::default_includes("Bhutan visa and route permit coordination\nCamping support during trek"),
                    'trek_cost_excludes' => self::default_excludes(),
                    'trek_reviews' => 'Best for travelers seeking a clean mix of trekking and Bhutanese culture in one week.',
                    'trek_map_embed' => '',
                    'trek_video_url' => '',
                    'trek_itinerary' => self::build_itinerary(array(
                        'Arrive Paro and visit local landmarks',
                        'Hike to Tiger Nest Monastery',
                        'Trek from Paro to Jele Dzong',
                        'Trek to Jangchulakha',
                        'Trek to Jimilang Tsho',
                        'Trek to Phajoding and drive to Thimphu',
                        'Thimphu sightseeing and departure',
                    )),
                    'trek_altitude_profile' => array(
                        array('day' => 'Day 1', 'place' => 'Paro', 'altitude_m' => 2200),
                        array('day' => 'Day 3', 'place' => 'Jele Dzong', 'altitude_m' => 3480),
                        array('day' => 'Day 4', 'place' => 'Jangchulakha', 'altitude_m' => 3770),
                        array('day' => 'Day 5', 'place' => 'Jimilang Tsho', 'altitude_m' => 3870),
                        array('day' => 'Day 6', 'place' => 'Phajoding', 'altitude_m' => 3650),
                    ),
                    'trek_group_pricing' => self::group_prices(array(
                        array(1, 2, 1895),
                        array(3, 6, 1795),
                        array(7, 10, 1695),
                    )),
                    'trek_equipment_sections' => self::equipment_sections($images, 'bhutan'),
                ),
            ),
        );
    }

    private static function set_trek_terms($trek_id, $trek, $terms)
    {
        $region_key = self::term_key($trek['region']);
        $difficulty_key = self::term_key($trek['difficulty']);

        if (isset($terms['trek_region'][$region_key])) {
            wp_set_object_terms($trek_id, array((int) $terms['trek_region'][$region_key]), 'trek_region');
        }

        if (isset($terms['trek_difficulty'][$difficulty_key])) {
            wp_set_object_terms($trek_id, array((int) $terms['trek_difficulty'][$difficulty_key]), 'trek_difficulty');
        }

        $season_ids = array();
        foreach ($trek['seasons'] as $season) {
            $season_key = self::term_key($season);
            if (isset($terms['trek_season'][$season_key])) {
                $season_ids[] = (int) $terms['trek_season'][$season_key];
            }
        }

        if (!empty($season_ids)) {
            wp_set_object_terms($trek_id, $season_ids, 'trek_season');
        }
    }

    private static function create_departures($treks)
    {
        $plans = array(
            'everest-base-camp' => array(
                array('09-20', 1295, 'guaranteed'),
                array('10-15', 1245, 'available'),
                array('04-08', 1325, 'limited'),
            ),
            'annapurna-circuit' => array(
                array('09-12', 995, 'available'),
                array('10-22', 945, 'guaranteed'),
                array('03-18', 1025, 'limited'),
            ),
            'langtang-valley' => array(
                array('09-05', 695, 'available'),
                array('11-02', 650, 'guaranteed'),
                array('02-18', 725, 'limited'),
            ),
            'manaslu-circuit' => array(
                array('09-18', 1395, 'guaranteed'),
                array('10-10', 1325, 'available'),
                array('04-12', 1425, 'limited'),
            ),
            'upper-mustang' => array(
                array('08-25', 1695, 'available'),
                array('10-05', 1625, 'guaranteed'),
                array('05-11', 1725, 'limited'),
            ),
            'mardi-himal' => array(
                array('09-08', 545, 'available'),
                array('11-16', 525, 'guaranteed'),
                array('02-20', 575, 'limited'),
            ),
            'gokyo-renjo-la' => array(
                array('09-24', 1245, 'available'),
                array('10-18', 1195, 'guaranteed'),
                array('04-05', 1275, 'limited'),
            ),
            'druk-path' => array(
                array('09-14', 1895, 'available'),
                array('10-28', 1845, 'guaranteed'),
                array('04-18', 1925, 'limited'),
            ),
        );

        $departures = array();

        foreach ($plans as $trek_key => $rows) {
            if (!isset($treks[$trek_key])) {
                continue;
            }

            foreach ($rows as $row) {
                $departures[$trek_key][] = self::create_departure(
                    $treks[$trek_key]['id'],
                    $treks[$trek_key]['title'],
                    $treks[$trek_key]['duration'],
                    $row[0],
                    $row[1],
                    $row[2]
                );
            }
        }

        return $departures;
    }

    private static function create_departure($trek_id, $trek_title, $duration_days, $month_day, $price, $status)
    {
        $start = self::future_date($month_day);
        $end = clone $start;
        $end->modify('+' . max(0, (int) $duration_days - 1) . ' days');

        $title = $trek_title . ' - ' . $start->format('M j, Y') . ' Departure';

        return self::get_or_create_post('departure', $title, array(
            'post_status' => 'publish',
        ), array(
            'trekking_trek_id' => (int) $trek_id,
            'departure_start_date' => $start->format('Y-m-d'),
            'departure_end_date' => $end->format('Y-m-d'),
            'departure_price' => (float) $price,
            'departure_status' => $status,
        ));
    }

    private static function create_faqs($treks, $terms)
    {
        $safety = isset($terms['faq_topic']['safety_health']) ? (int) $terms['faq_topic']['safety_health'] : 0;
        $logistics = isset($terms['faq_topic']['logistics']) ? (int) $terms['faq_topic']['logistics'] : 0;
        $permits = isset($terms['faq_topic']['permits']) ? (int) $terms['faq_topic']['permits'] : 0;
        $gear = isset($terms['faq_topic']['gear_packing']) ? (int) $terms['faq_topic']['gear_packing'] : 0;

        foreach ($treks as $trek) {
            $title = $trek['title'] . ' FAQs';
            self::get_or_create_post('trek_faq', $title, array(
                'post_status' => 'publish',
            ), array(
                'trekking_trek_id' => (int) $trek['id'],
                'trekking_faq_topic_groups' => array(
                    array(
                        'topic_id' => $safety,
                        'faqs' => array(
                            array(
                                'question' => 'How is altitude risk managed on ' . $trek['title'] . '?',
                                'answer' => 'The itinerary is paced with gradual ascent where needed. Guides monitor symptoms, encourage hydration, and can adjust the plan if a traveler needs rest or descent.',
                            ),
                            array(
                                'question' => 'Do guides carry first-aid support?',
                                'answer' => 'Yes. Demo itineraries assume trained local guides, a first-aid kit, basic altitude checks, and coordination for evacuation if required.',
                            ),
                        ),
                    ),
                    array(
                        'topic_id' => $logistics,
                        'faqs' => array(
                            array(
                                'question' => 'What accommodation is used?',
                                'answer' => 'Most Nepal routes use teahouses. Bhutan and special routes may combine hotels, lodges, or camping depending on the itinerary.',
                            ),
                            array(
                                'question' => 'Can departure dates be customized?',
                                'answer' => 'Yes. Fixed departures are imported as examples, but private groups can request custom dates based on guide and permit availability.',
                            ),
                        ),
                    ),
                    array(
                        'topic_id' => $permits,
                        'faqs' => array(
                            array(
                                'question' => 'Are permits included in the package?',
                                'answer' => 'The demo package includes normal trekking permit coordination. Restricted-area routes may require passport details and a minimum group size.',
                            ),
                        ),
                    ),
                    array(
                        'topic_id' => $gear,
                        'faqs' => array(
                            array(
                                'question' => 'What should I pack?',
                                'answer' => 'Pack layered clothing, broken-in boots, rain protection, sun protection, a warm jacket, personal medicine, and a daypack. Use the gear tab on each trek as a starting checklist.',
                            ),
                        ),
                    ),
                ),
            ));
        }
    }

    private static function create_testimonials($treks, $images)
    {
        $rows = array(
            array('everest-base-camp', 'Sarah Jenkins', 'Birmingham, UK', 5, 'The Everest Base Camp route was organized with excellent pacing. Namche and Dingboche acclimatization days made the altitude feel manageable, and Kala Patthar at sunrise was unforgettable.'),
            array('annapurna-circuit', 'Marcus Allen', 'Toronto, Canada', 5, 'The Annapurna Circuit gave us a new landscape almost every day. Crossing Thorong La was demanding, but the team handled timing and safety very well.'),
            array('langtang-valley', 'Priya Menon', 'Bengaluru, India', 5, 'Langtang was perfect for our shorter holiday. The Kyanjin Gompa valley felt remote without needing a very long expedition.'),
            array('manaslu-circuit', 'Daniel Weber', 'Zurich, Switzerland', 5, 'Manaslu felt wild and quiet compared with the popular trails. The villages before Larkya La were the highlight of the trip.'),
            array('upper-mustang', 'Elena Rossi', 'Milan, Italy', 4, 'Upper Mustang was more cultural than I expected. Lo Manthang, the caves, and the dry landscapes were completely different from other Nepal treks.'),
            array('mardi-himal', 'Jack Thompson', 'Sydney, Australia', 5, 'Mardi Himal was short but still felt like a real Himalayan trek. It worked perfectly from Pokhara and had excellent mountain views.'),
            array('gokyo-renjo-la', 'Maya Chen', 'Singapore', 5, 'Gokyo Lakes was quieter than the main Everest trail and the view from Gokyo Ri was incredible. Renjo La made the route feel like a proper adventure.'),
            array('druk-path', 'Hannah Miller', 'Seattle, USA', 5, 'The Druk Path Trek mixed culture and hiking beautifully. Tiger Nest, high camps, and Thimphu made it feel like a complete Bhutan experience.'),
        );

        foreach ($rows as $row) {
            $trek_key = $row[0];
            if (!isset($treks[$trek_key])) {
                continue;
            }

            $image_key = $trek_key === 'druk-path' ? 'bhutan' : 'nepal';
            self::get_or_create_post('testimonial', 'Testimonial by ' . $row[1], array(
                'post_content' => $row[4],
                'post_status' => 'publish',
            ), array(
                'testimonial_location' => $row[2],
                'testimonial_rating' => (string) $row[3],
                'trekking_trek_id' => (int) $treks[$trek_key]['id'],
                '_thumbnail_id' => isset($images[$image_key]) ? (int) $images[$image_key] : 0,
            ));
        }
    }

    private static function create_bookings($treks, $departures)
    {
        $rows = array(
            array('everest-base-camp', 0, 'Sarah Jenkins', 'sarah.jenkins@example.com', '+441214960122', 2, 'confirmed', 'Vegetarian meals requested. Window seats preferred for the Lukla flight.'),
            array('annapurna-circuit', 1, 'Marcus Allen', 'marcus.allen@example.com', '+14165550132', 4, 'confirmed', 'Group wants one extra night in Pokhara after the trek.'),
            array('langtang-valley', 0, 'Priya Menon', 'priya.menon@example.com', '+919876543210', 3, 'pending', 'Travelers are arriving one day early and need airport pickup.'),
            array('manaslu-circuit', 1, 'Daniel Weber', 'daniel.weber@example.com', '+41791234567', 2, 'confirmed', 'Please verify restricted-area permit requirements before final payment.'),
            array('mardi-himal', 2, 'Jack Thompson', 'jack.thompson@example.com', '+61412345678', 5, 'pending', 'Group prefers twin-sharing rooms where possible.'),
            array('druk-path', 0, 'Hannah Miller', 'hannah.miller@example.com', '+12065550145', 2, 'confirmed', 'Interested in a cultural extension after Thimphu.'),
        );

        foreach ($rows as $row) {
            $trek_key = $row[0];
            if (!isset($treks[$trek_key])) {
                continue;
            }

            $departure_id = 0;
            if (isset($departures[$trek_key][$row[1]])) {
                $departure_id = (int) $departures[$trek_key][$row[1]];
            }

            $booking_date = $departure_id > 0 ? (string) get_post_meta($departure_id, 'departure_start_date', true) : '';
            $price_per_person = $departure_id > 0 ? (float) get_post_meta($departure_id, 'departure_price', true) : (float) $treks[$trek_key]['price'];
            $travelers = (int) $row[5];

            self::get_or_create_post('trek_booking', 'Booking - ' . $row[2] . ' - ' . $treks[$trek_key]['title'], array(
                'post_content' => $row[7],
                'post_status' => 'publish',
            ), array(
                'booking_trek_id' => (int) $treks[$trek_key]['id'],
                'booking_departure_id' => $departure_id,
                'booking_name' => $row[2],
                'booking_email' => $row[3],
                'booking_phone' => $row[4],
                'booking_date' => $booking_date,
                'booking_travelers' => $travelers,
                'booking_price_per_person' => $price_per_person,
                'booking_total_price' => $price_per_person * $travelers,
                'booking_price_source' => $departure_id > 0 ? 'departure' : 'trek',
                'booking_status' => $row[6],
                'booking_traveler_details' => self::traveler_details($row[2], $travelers),
            ));
        }
    }

    private static function get_or_create_post($post_type, $title, $post_args = array(), $meta_args = array())
    {
        $query = new WP_Query(array(
            'post_type' => $post_type,
            'title' => $title,
            'post_status' => 'any',
            'posts_per_page' => 1,
            'no_found_rows' => true,
            'ignore_sticky_posts' => true,
            'update_post_term_cache' => false,
            'update_post_meta_cache' => false,
        ));

        $existing = $query->have_posts() ? $query->posts[0] : null;

        if ($existing) {
            $post_id = (int) $existing->ID;
            $post_args['ID'] = $post_id;
            $post_args['post_title'] = $title;
            wp_update_post($post_args);
        } else {
            $default_args = array(
                'post_title' => $title,
                'post_type' => $post_type,
                'post_status' => 'publish',
            );
            $post_id = wp_insert_post(array_merge($default_args, $post_args));
        }

        if (!is_wp_error($post_id) && (int) $post_id > 0) {
            $post_id = (int) $post_id;
            foreach ($meta_args as $key => $val) {
                update_post_meta($post_id, $key, $val);
            }
            self::mark_demo_post($post_id);
            return $post_id;
        }

        return 0;
    }

    private static function get_or_create_term($name, $taxonomy)
    {
        $term = get_term_by('name', $name, $taxonomy);
        if ($term) {
            self::mark_demo_term((int) $term->term_id);
            return (int) $term->term_id;
        }

        $result = wp_insert_term($name, $taxonomy, array(
            'slug' => sanitize_title($name),
        ));

        if (!is_wp_error($result) && isset($result['term_id'])) {
            $term_id = (int) $result['term_id'];
            self::mark_demo_term($term_id);
            return $term_id;
        }

        if (is_wp_error($result) && $result->get_error_code() === 'term_exists') {
            $term_id = (int) $result->get_error_data();
            self::mark_demo_term($term_id);
            return $term_id;
        }

        return 0;
    }

    private static function get_demo_images()
    {
        $image_defs = array(
            'nepal' => array('Nepal Himalaya Demo Image', 'nepal.jpg', '#dbeafe', '#334155', '#0f766e'),
            'everest' => array('Everest Base Camp Demo Image', 'everest.webp', '#bfdbfe', '#475569', '#dc2626'),
            'khumbu' => array('Khumbu Trail Demo Image', 'khumbu.webp', '#cffafe', '#475569', '#2563eb'),
            'annapurna' => array('Annapurna Circuit Demo Image', 'annapurna.webp', '#e0f2fe', '#52525b', '#ea580c'),
            'langtang' => array('Langtang Valley Demo Image', 'langtang.png', '#dcfce7', '#475569', '#16a34a'),
            'manaslu' => array('Manaslu Circuit Demo Image', 'manaslu.png', '#e5e7eb', '#374151', '#7c3aed'),
            'mustang' => array('Upper Mustang Demo Image', 'mustang.jpeg', '#fed7aa', '#7c2d12', '#b45309'),
            'mardi' => array('Mardi Himal Demo Image', 'mardi.png', '#ccfbf1', '#475569', '#0d9488'),
            'gokyo' => array('Gokyo Lakes Demo Image', 'gokyo.png', '#bae6fd', '#334155', '#0284c7'),
            'bhutan' => array('Bhutan Druk Path Demo Image', 'bhutan.webp', '#fef3c7', '#365314', '#ca8a04'),
            'tibet' => array('Tibet Kailash Demo Image', 'tibet.jpg', '#e0e7ff', '#4338ca', '#9333ea'),
            'india' => array('India Himalaya Demo Image', 'india.webp', '#fce7f3', '#475569', '#be185d'),
        );

        $images = array();
        foreach ($image_defs as $key => $def) {
            $images[$key] = self::create_demo_image_attachment($def[0], $def[1], $def[2], $def[3], $def[4]);
        }

        return $images;
    }

    private static function create_demo_image_attachment($title, $source_filename, $sky_hex, $mountain_hex, $accent_hex)
    {
        $existing_id = self::get_existing_attachment_by_title($title);
        if ($existing_id) {
            self::mark_demo_post($existing_id);
            return $existing_id;
        }

        $source_path = self::get_demo_image_source_path($source_filename);
        if ($source_path !== '') {
            $attachment_id = self::create_demo_image_attachment_from_file($title, $source_path);
            if ($attachment_id > 0) {
                return $attachment_id;
            }
        }

        if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            return 0;
        }

        $upload_dir = wp_upload_dir();
        if (!empty($upload_dir['error'])) {
            return 0;
        }

        if (!wp_mkdir_p($upload_dir['path'])) {
            return 0;
        }

        $filename = wp_unique_filename($upload_dir['path'], sanitize_file_name($title) . '.jpg');
        $file_path = trailingslashit($upload_dir['path']) . $filename;

        $width = 1200;
        $height = 800;
        $image = imagecreatetruecolor($width, $height);

        $sky = self::allocate_color($image, $sky_hex);
        $mountain = self::allocate_color($image, $mountain_hex);
        $accent = self::allocate_color($image, $accent_hex);
        $snow = self::allocate_color($image, '#f8fafc');
        $dark = self::allocate_color($image, '#111827');
        $white = self::allocate_color($image, '#ffffff');

        imagefilledrectangle($image, 0, 0, $width, $height, $sky);
        imagefilledellipse($image, 980, 150, 130, 130, $accent);
        imagefilledpolygon($image, array(40, 650, 360, 190, 690, 650), 3, $mountain);
        imagefilledpolygon($image, array(290, 650, 620, 250, 980, 650), 3, $mountain);
        imagefilledpolygon($image, array(610, 650, 880, 300, 1180, 650), 3, $mountain);
        imagefilledpolygon($image, array(310, 265, 360, 190, 420, 265), 3, $snow);
        imagefilledpolygon($image, array(575, 305, 620, 250, 675, 305), 3, $snow);
        imagefilledpolygon($image, array(840, 352, 880, 300, 930, 352), 3, $snow);
        imagefilledrectangle($image, 0, 640, $width, $height, $accent);
        imagefilledrectangle($image, 0, 690, $width, $height, $dark);

        imagestring($image, 5, 48, 712, $title, $white);
        imagestring($image, 3, 50, 746, 'Trekking Platform Core demo media', $white);

        $saved = imagejpeg($image, $file_path, 88);
        imagedestroy($image);

        if (!$saved || !file_exists($file_path)) {
            return 0;
        }

        $filetype = wp_check_filetype($filename, null);
        $attachment_id = wp_insert_attachment(array(
            'post_mime_type' => isset($filetype['type']) ? $filetype['type'] : 'image/jpeg',
            'post_title' => $title,
            'post_content' => '',
            'post_status' => 'inherit',
        ), $file_path);

        if (is_wp_error($attachment_id) || (int) $attachment_id <= 0) {
            return 0;
        }

        require_once ABSPATH . 'wp-admin/includes/image.php';

        $attachment_id = (int) $attachment_id;
        $metadata = wp_generate_attachment_metadata($attachment_id, $file_path);
        wp_update_attachment_metadata($attachment_id, $metadata);
        self::mark_demo_post($attachment_id);

        return $attachment_id;
    }

    private static function get_demo_image_source_path($source_filename)
    {
        $source_filename = sanitize_file_name((string) $source_filename);
        if ($source_filename === '') {
            return '';
        }

        $source_path = trailingslashit(TREKKING_PATH) . 'assets/demo-images/' . $source_filename;
        if (!is_readable($source_path) || !is_file($source_path)) {
            return '';
        }

        return $source_path;
    }

    private static function create_demo_image_attachment_from_file($title, $source_path)
    {
        if (!is_readable($source_path) || !is_file($source_path)) {
            return 0;
        }

        $upload_dir = wp_upload_dir();
        if (!empty($upload_dir['error'])) {
            return 0;
        }

        if (!wp_mkdir_p($upload_dir['path'])) {
            return 0;
        }

        $filename = wp_unique_filename($upload_dir['path'], sanitize_file_name(basename($source_path)));
        $file_path = trailingslashit($upload_dir['path']) . $filename;

        if (!copy($source_path, $file_path) || !file_exists($file_path)) {
            return 0;
        }

        $filetype = wp_check_filetype($filename, null);
        if (empty($filetype['type'])) {
            wp_delete_file($file_path);
            return 0;
        }

        $attachment_id = wp_insert_attachment(array(
            'post_mime_type' => $filetype['type'],
            'post_title' => $title,
            'post_content' => '',
            'post_status' => 'inherit',
        ), $file_path);

        if (is_wp_error($attachment_id) || (int) $attachment_id <= 0) {
            wp_delete_file($file_path);
            return 0;
        }

        require_once ABSPATH . 'wp-admin/includes/image.php';

        $attachment_id = (int) $attachment_id;
        $metadata = wp_generate_attachment_metadata($attachment_id, $file_path);
        if (!is_wp_error($metadata) && is_array($metadata)) {
            wp_update_attachment_metadata($attachment_id, $metadata);
        }

        update_post_meta($attachment_id, '_trekking_demo_source_file', basename($source_path));
        self::mark_demo_post($attachment_id);

        return $attachment_id;
    }

    private static function allocate_color($image, $hex)
    {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) !== 6) {
            $hex = '000000';
        }

        return imagecolorallocate(
            $image,
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2))
        );
    }

    private static function get_existing_attachment_by_title($title)
    {
        $query = new WP_Query(array(
            'post_type' => 'attachment',
            'title' => $title,
            'post_status' => 'inherit',
            'posts_per_page' => 1,
            'no_found_rows' => true,
            'ignore_sticky_posts' => true,
            'update_post_term_cache' => false,
            'update_post_meta_cache' => false,
        ));

        return $query->have_posts() ? (int) $query->posts[0]->ID : 0;
    }

    private static function delete_demo_posts()
    {
        $deleted = 0;
        $post_types = array('trek_booking', 'departure', 'trek_faq', 'testimonial', 'trek', 'destination');

        foreach ($post_types as $post_type) {
            $ids = self::get_demo_post_ids($post_type, 'any');
            foreach ($ids as $post_id) {
                $result = wp_delete_post((int) $post_id, true);
                if ($result) {
                    $deleted++;
                }
            }
        }

        $attachment_ids = self::get_demo_post_ids('attachment', 'inherit');
        foreach ($attachment_ids as $attachment_id) {
            $result = wp_delete_attachment((int) $attachment_id, true);
            if ($result) {
                $deleted++;
            }
        }

        return $deleted;
    }

    private static function delete_demo_terms()
    {
        $deleted = 0;
        $taxonomies = array('trek_region', 'trek_difficulty', 'trek_season', 'faq_topic');

        foreach ($taxonomies as $taxonomy) {
            $terms = get_terms(array(
                'taxonomy' => $taxonomy,
                'hide_empty' => false,
                'meta_query' => array(
                    array(
                        'key' => self::DEMO_META_KEY,
                        'value' => '1',
                    ),
                ),
            ));

            if (is_wp_error($terms) || empty($terms)) {
                continue;
            }

            foreach ($terms as $term) {
                $objects = get_objects_in_term((int) $term->term_id, $taxonomy);
                if (!is_wp_error($objects) && !empty($objects)) {
                    continue;
                }

                $result = wp_delete_term((int) $term->term_id, $taxonomy);
                if (!is_wp_error($result) && $result) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    private static function count_demo_posts($post_type)
    {
        $post_status = $post_type === 'attachment' ? 'inherit' : 'any';
        return count(self::get_demo_post_ids($post_type, $post_status));
    }

    private static function get_demo_post_ids($post_type, $post_status)
    {
        return get_posts(array(
            'post_type' => $post_type,
            'post_status' => $post_status,
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'meta_query' => array(
                array(
                    'key' => self::DEMO_META_KEY,
                    'value' => '1',
                ),
            ),
        ));
    }

    private static function count_demo_terms()
    {
        $total = 0;
        foreach (array('trek_region', 'trek_difficulty', 'trek_season', 'faq_topic') as $taxonomy) {
            $terms = get_terms(array(
                'taxonomy' => $taxonomy,
                'hide_empty' => false,
                'fields' => 'ids',
                'meta_query' => array(
                    array(
                        'key' => self::DEMO_META_KEY,
                        'value' => '1',
                    ),
                ),
            ));

            if (!is_wp_error($terms) && is_array($terms)) {
                $total += count($terms);
            }
        }

        return $total;
    }

    private static function mark_demo_post($post_id)
    {
        update_post_meta((int) $post_id, self::DEMO_META_KEY, '1');
        update_post_meta((int) $post_id, self::DEMO_VERSION_META_KEY, self::DEMO_VERSION);
    }

    private static function mark_demo_term($term_id)
    {
        update_term_meta((int) $term_id, self::DEMO_META_KEY, '1');
        update_term_meta((int) $term_id, self::DEMO_VERSION_META_KEY, self::DEMO_VERSION);
    }

    private static function future_date($month_day)
    {
        $timezone = wp_timezone();
        $today = new DateTime(current_time('Y-m-d'), $timezone);
        $year = (int) current_time('Y');
        $date = DateTime::createFromFormat('!Y-m-d', sprintf('%04d-%s', $year, $month_day), $timezone);

        if (!$date) {
            $date = clone $today;
            $date->modify('+60 days');
            return $date;
        }

        if ($date <= $today) {
            $date->modify('+1 year');
        }

        return $date;
    }

    private static function build_itinerary($titles)
    {
        $rows = array();

        foreach ($titles as $index => $title) {
            $day = (int) $index + 1;
            $is_first_day = $day === 1;
            $location = self::itinerary_location_from_title($title);

            $rows[] = array(
                'day' => str_pad((string) $day, 2, '0', STR_PAD_LEFT),
                'title' => $title,
                'subtitle' => $is_first_day ? 'Meet the team, settle in, and prepare for the route ahead.' : 'Follow the trail with guided pacing, rest stops, and local context.',
                'altitude_m' => min(5500, 1400 + (($day - 1) * 350)),
                'description' => 'Guided day for ' . strtolower($title) . '. The schedule balances walking time, meals, rest, scenery, and local trail conditions.',
                'facts' => array(
                    array(
                        'label' => 'Location',
                        'value' => $location,
                        'icon_class' => 'dashicons dashicons-location-alt',
                    ),
                    array(
                        'label' => 'Accommodation',
                        'value' => $is_first_day ? 'Hotel in Kathmandu' : 'Mountain lodge',
                        'icon_class' => 'dashicons dashicons-building',
                    ),
                    array(
                        'label' => 'Meals',
                        'value' => $is_first_day ? 'Welcome dinner' : 'Breakfast, lunch, dinner',
                        'icon_class' => 'dashicons dashicons-food',
                    ),
                    array(
                        'label' => 'Duration',
                        'value' => $is_first_day ? 'Arrival day' : '4-6 hrs walk',
                        'icon_class' => 'dashicons dashicons-clock',
                    ),
                ),
                'tags' => $is_first_day
                    ? array('Airport transfer', 'Trip briefing')
                    : array('Guided walk', 'Mountain views'),
                'image_id' => 0,
                'gallery_ids' => array(),
            );
        }

        return $rows;
    }

    private static function itinerary_location_from_title($title)
    {
        $title = (string) $title;
        $known_locations = array(
            'Kathmandu',
            'Lukla',
            'Phakding',
            'Namche Bazaar',
            'Tengboche',
            'Dingboche',
            'Lobuche',
            'Gorak Shep',
            'Pheriche',
            'Dharapani',
            'Chame',
            'Pisang',
            'Manang',
            'Yak Kharka',
            'Thorong Phedi',
            'Muktinath',
            'Jomsom',
            'Syabrubesi',
            'Lama Hotel',
            'Langtang Village',
            'Kyanjin Gompa',
            'Machha Khola',
            'Jagat',
            'Deng',
            'Namrung',
            'Samagaon',
            'Samdo',
            'Dharamsala',
            'Bimthang',
            'Pokhara',
            'Kagbeni',
            'Chele',
            'Syangboche',
            'Ghami',
            'Tsarang',
            'Lo Manthang',
            'Kande',
            'Deurali',
            'Forest Camp',
            'Low Camp',
            'High Camp',
            'Gokyo',
            'Dole',
            'Machhermo',
            'Lungden',
            'Thame',
            'Paro',
            'Thimphu',
            'Jele Dzong',
            'Jangchulakha',
            'Jimilang Tsho',
            'Phajoding',
        );

        foreach ($known_locations as $location) {
            if (stripos($title, $location) !== false) {
                return $location;
            }
        }

        if (preg_match('/\\bto\\s+([A-Z][A-Za-z\\s]+)$/', $title, $matches)) {
            return trim($matches[1]);
        }

        return 'Trail route';
    }

    private static function add_itinerary_media($rows, $image_ids)
    {
        if (!is_array($rows)) {
            return array();
        }

        $image_ids = is_array($image_ids) ? array_map('absint', $image_ids) : array();
        $image_ids = array_values(array_filter($image_ids));
        if (empty($image_ids)) {
            return $rows;
        }

        $image_count = count($image_ids);

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $row['image_id'] = $image_ids[$index % $image_count];
            $row['gallery_ids'] = array();

            for ($offset = 0; $offset < min(3, $image_count); $offset++) {
                $row['gallery_ids'][] = $image_ids[($index + $offset) % $image_count];
            }

            $rows[$index] = $row;
        }

        return $rows;
    }

    private static function group_prices($rows)
    {
        $prices = array();

        foreach ($rows as $row) {
            $prices[] = array(
                'min_people' => (int) $row[0],
                'max_people' => (int) $row[1],
                'price_per_person' => (float) $row[2],
            );
        }

        return $prices;
    }

    private static function equipment_sections($images, $image_key)
    {
        $image_id = isset($images[$image_key]) ? (int) $images[$image_key] : 0;

        return array(
            array(
                'heading' => 'Clothing Layers',
                'image_id' => $image_id,
                'items' => array(
                    'Moisture-wicking base layers',
                    'Fleece or light insulated mid-layer',
                    'Waterproof shell jacket and pants',
                    'Warm down or synthetic jacket',
                    'Trekking trousers and thermal sleepwear',
                ),
            ),
            array(
                'heading' => 'Footwear and Trail Gear',
                'image_id' => $image_id,
                'items' => array(
                    'Broken-in trekking boots',
                    'Wool trekking socks',
                    'Light camp shoes or sandals',
                    'Adjustable trekking poles',
                    'Daypack with rain cover',
                ),
            ),
            array(
                'heading' => 'Personal Essentials',
                'image_id' => $image_id,
                'items' => array(
                    'Headlamp with spare batteries',
                    'Sunglasses and sun cream',
                    'Reusable water bottles or hydration bladder',
                    'Personal medication and blister care',
                    'Dry bags for electronics and documents',
                ),
            ),
        );
    }

    private static function default_includes($extra = '')
    {
        $items = array(
            'Licensed English-speaking trekking guide',
            'Assistant guide or porter support based on group size',
            'Trekking accommodation during the route',
            'Meals during trekking days as listed',
            'Required standard trekking permits',
            'Ground transport required by the itinerary',
            'Basic first-aid kit carried by guide',
        );

        if ($extra !== '') {
            $extra_items = preg_split("/\r\n|\n|\r/", $extra);
            foreach ($extra_items as $item) {
                $item = trim((string) $item);
                if ($item !== '') {
                    $items[] = $item;
                }
            }
        }

        return implode("\n", $items);
    }

    private static function default_excludes()
    {
        return implode("\n", array(
            'International flights',
            'Travel insurance and emergency evacuation coverage',
            'Nepal visa or destination visa fees where applicable',
            'Personal snacks, drinks, hot showers, charging, and wifi',
            'Tips for guides, porters, and drivers',
            'Extra nights caused by weather, flight delay, or personal itinerary changes',
        ));
    }

    private static function image_ids($images, $keys)
    {
        $ids = array();

        foreach ($keys as $key) {
            if (isset($images[$key]) && (int) $images[$key] > 0) {
                $ids[] = (int) $images[$key];
            }
        }

        return array_values(array_unique($ids));
    }

    private static function traveler_details($lead_name, $travelers)
    {
        $first_names = array('Asha', 'Milan', 'Nima', 'Tara', 'Ravi', 'Leah', 'Owen', 'Maya');
        $rows = array();

        for ($i = 0; $i < $travelers; $i++) {
            $rows[] = array(
                'full_name' => $i === 0 ? $lead_name : $first_names[$i % count($first_names)] . ' Traveler',
                'age' => (string) (29 + $i),
                'gender' => $i % 2 === 0 ? 'female' : 'male',
                'passport_number' => 'DEMO' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
            );
        }

        return $rows;
    }

    private static function term_key($name)
    {
        $key = preg_replace('/[^a-z0-9]+/', '_', strtolower((string) $name));
        $key = trim((string) $key, '_');
        return sanitize_key($key);
    }
}
