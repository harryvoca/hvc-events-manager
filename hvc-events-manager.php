<?php
/**
 * Plugin Name: HVC Events Manager
 * Plugin URI: https://www.harryvoca.com/wp_plugins/hvc-events-manager
 * Description: Shortcode [hvc_events_display] to show events grouped by year/month, sorted by start date, filterable by event type.
 * Version: 1.0
 * Author: The Harry Voca Co., Ltd.
 * Author URI: https://www.harryvoca.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: hvc-events-manager
*/

// Register Custom Post Type: Event
function hvc_register_event_post_type() {
    $labels = array(
        'name'               => 'Events',
        'singular_name'      => 'Event',
        'menu_name'          => 'Events',
        'name_admin_bar'     => 'Event',
        'add_new'            => 'Add New',
        'add_new_item'       => 'Add New Event',
        'new_item'           => 'New Event',
        'edit_item'          => 'Edit Event',
        'view_item'          => 'View Event',
        'all_items'          => 'All Events',
        'search_items'       => 'Search Events',
        'not_found'          => 'No events found',
        'not_found_in_trash' => 'No events found in Trash'
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'has_archive'        => true,
        'rewrite'            => array('slug' => 'events'),
        'supports'           => array('title', 'editor', 'excerpt', 'thumbnail'),
        'menu_position'      => 5,
        'menu_icon'          => 'dashicons-calendar',
        'show_in_rest'       => true,
    );

    register_post_type('event', $args);
}
add_action('init', 'hvc_register_event_post_type');

// Register Custom Taxonomy: Event Type
function hvc_register_event_taxonomy() {
    $labels = array(
        'name'              => 'Event Types',
        'singular_name'     => 'Event Type',
        'search_items'      => 'Search Event Types',
        'all_items'         => 'All Event Types',
        'edit_item'         => 'Edit Event Type',
        'update_item'       => 'Update Event Type',
        'add_new_item'      => 'Add New Event Type',
        'new_item_name'     => 'New Event Type Name',
        'menu_name'         => 'Event Types',
    );

    $args = array(
        'hierarchical'      => true,
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'rewrite'           => array('slug' => 'event-type'),
        'show_in_rest'      => true,
    );

    register_taxonomy('event_type', 'event', $args);
}
add_action('init', 'hvc_register_event_taxonomy');

// Insert default event types
function hvc_insert_default_event_types() {
    $terms = [
        ['name' => 'Live Sport', 'slug' => 'live-sport-events', 'description' => 'Attend live sports events in Hua Hin and Thailand such as Muay Thai fights, football matches, and local tournaments.'],
        ['name' => 'TV Sport', 'slug' => 'tv-sport-schedule', 'description' => 'Schedule of televised sports events including ONE Championship, MotoGP, and other live broadcasts.'],
        ['name' => 'Active Sport', 'slug' => 'active-sport-activities', 'description' => 'Join active sports like cycling, running events, group workouts, or public yoga sessions in Hua Hin.'],
        ['name' => 'Big Bike Tour', 'slug' => 'hvc-big-bike-tour', 'description' => 'Harry’s Bike Café Big Bike Tours – planned rides with large motorcycles across scenic Thailand routes.'],
        ['name' => 'Market', 'slug' => 'local-markets-events', 'description' => 'Discover upcoming local markets and pop-up events including night bazaars, craft markets, and food fairs.'],
        ['name' => 'Community Event', 'slug' => 'hua-hin-community-events', 'description' => 'Local community events in Hua Hin such as festivals, parades, concerts, and charity gatherings.'],
    ];

    foreach ($terms as $term) {
        if (!term_exists($term['name'], 'event_type')) {
            wp_insert_term($term['name'], 'event_type', [
                'slug'        => $term['slug'],
                'description' => $term['description']
            ]);
        }
    }
}
add_action('init', 'hvc_insert_default_event_types');

// Add Meta Boxes
function hvc_add_event_meta_boxes() {
    add_meta_box(
        'hvc_event_dates',
        'Event Dates',
        'hvc_render_event_date_fields',
        'event',
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'hvc_add_event_meta_boxes');

function hvc_render_event_date_fields($post) {
    wp_nonce_field(basename(__FILE__), 'hvc_event_nonce');
    $start = get_post_meta($post->ID, '_hvc_start_date', true);
    $end   = get_post_meta($post->ID, '_hvc_end_date', true);

    //$start_formatted = $start ? date('Y-m-d', strtotime($start)) : '';
    //$end_formatted   = $end   ? date('Y-m-d', strtotime($end))   : '';

    echo '<label for="hvc_start_date">Start Date:</label><br />';
    echo '<input type="date" id="hvc_start_date" name="hvc_start_date" value="' . esc_attr(date('Y-m-d', strtotime($start))) . '" style="width:100%;">';
    echo '<label for="hvc_end_date">End Date:</label><br />';
    echo '<input type="date" id="hvc_end_date" name="hvc_end_date" value="' . esc_attr(date('Y-m-d', strtotime($end))) . '" style="width:100%;">';
}

function hvc_save_event_meta($post_id) {
    if (!isset($_POST['hvc_event_nonce']) || !wp_verify_nonce($_POST['hvc_event_nonce'], basename(__FILE__))) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['post_type']) || $_POST['post_type'] !== 'event') return;
    if (!current_user_can('edit_post', $post_id)) return;
    
    global $wpdb;
    
error_log('Saving event meta...');
error_log('Start: ' . ($_POST['hvc_start_date'] ?? 'missing'));
error_log('End: ' . ($_POST['hvc_end_date'] ?? 'missing'));

    $start_date = sanitize_text_field($_POST['hvc_start_date'] ?? '');
    $end_date   = sanitize_text_field($_POST['hvc_end_date'] ?? '');
    
// Debug log: check which table is being written to
error_log("HVC DEBUG: Using table: {$wpdb->postmeta}");
error_log("HVC DEBUG: Saving _hvc_start_date = {$start_date} to post ID {$post_id}");
error_log("HVC DEBUG: Saving _hvc_end_date   = {$end_date} to post ID {$post_id}");

    update_post_meta($post_id, '_hvc_start_date', $start_date);
    update_post_meta($post_id, '_hvc_end_date', $end_date);
    
error_log('Saved to DB: ' . $post_id);
}
add_action('save_post_event', 'hvc_save_event_meta');

// Order by start date on archive
function hvc_order_events_by_start_date($query) {
    if (!is_admin() && $query->is_main_query() && is_post_type_archive('event')) {
        $query->set('meta_key', '_hvc_start_date');
        $query->set('orderby', 'meta_value');
        $query->set('order', 'ASC');
    }
}
add_action('pre_get_posts', 'hvc_order_events_by_start_date');

// Grouped Upcoming Events
function hvc_get_upcoming_events_grouped() {
    $args = [
        'post_type'      => 'event',
        'posts_per_page' => -1,
        'meta_key'       => '_hvc_start_date',
        'orderby'        => 'meta_value',
        'order'          => 'ASC',
        'meta_query'     => [[
            'key'     => '_hvc_start_date',
            'value'   => date('Y-m-d'),
            'compare' => '>=',
            'type'    => 'DATE'
        ]]
    ];

    $events = get_posts($args);
    $grouped = [];

    foreach ($events as $event) {
        $start_date = get_post_meta($event->ID, '_hvc_start_date', true);
        if (!$start_date) continue;

        $month_year = date_i18n("F Y", strtotime($start_date));
        $grouped[$month_year][] = $event;
    }

    return $grouped;
}

// Shortcode
function hvc_events_shortcode() {
    ob_start();

    $event_types = get_terms([
        'taxonomy'   => 'event_type',
        'hide_empty' => true,
    ]);

    echo '<div class="hvc-events-shortcode">';

    // FILTER DROPDOWN
    if (!empty($event_types)) {
        echo '<label for="hvc-event-filter"><strong>Filter by Category:</strong></label><br>';
        echo '<select id="hvc-event-filter" style="width: 200px; margin-bottom: 20px;">';
        echo '<option value="all">All Categories</option>';
        foreach ($event_types as $type) {
            echo '<option value="' . esc_attr($type->slug) . '">' . esc_html($type->name) . '</option>';
        }
        echo '</select>';
    }

    $grouped_events = hvc_get_upcoming_events_grouped();

    if (!empty($grouped_events)) {
        foreach ($grouped_events as $month => $events) {
            echo '<h2>' . esc_html($month) . '</h2>';

            foreach ($events as $event) {
                $start = get_post_meta($event->ID, '_hvc_start_date', true);
                $types = wp_get_post_terms($event->ID, 'event_type', ['fields' => 'slugs']);
                $type_classes = implode(' ', array_map('sanitize_html_class', $types));

                echo '<article class="event-entry" data-term="' . esc_attr($type_classes) . '" style="display: flex; margin-bottom: 30px;">';

                if (has_post_thumbnail($event->ID)) {
                    echo '<div class="event-thumb" style="flex: 0 0 120px; margin-right: 20px;">';
                    echo get_the_post_thumbnail($event->ID, 'medium');
                    echo '</div>';
                }

                echo '<div class="event-details" style="flex: 1;">';
                echo '<h3 style="margin: 0;">' . date_i18n('j. M', strtotime($start)) . ' – ' . esc_html(get_the_title($event->ID)) . '</h3>';
                echo '<div class="event-teaser">';
                echo '<div class="event-short" id="short-' . $event->ID . '">' . wp_trim_words(get_the_excerpt($event), 25) . ' <a href="#" class="event-toggle" data-id="' . $event->ID . '">more</a></div>';
                echo '<div class="event-full" id="full-' . $event->ID . '" style="display: none;">' . apply_filters('the_content', $event->post_content) . '<a href="#" class="event-toggle" data-id="' . $event->ID . '">less</a></div>';
                echo '</div></div></article>';
            }
        }
    } else {
        echo '<p>No upcoming events found.</p>';
    }

    echo '</div>';

    // JS for toggle & filter
    echo <<<JS
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Toggle more/less
    document.querySelectorAll('.event-toggle').forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const id = this.dataset.id;
            const shortEl = document.getElementById('short-' + id);
            const fullEl = document.getElementById('full-' + id);
            if (fullEl.style.display === 'none') {
                fullEl.style.display = 'block';
                shortEl.style.display = 'none';
            } else {
                fullEl.style.display = 'none';
                shortEl.style.display = 'block';
            }
        });
    });

    // Filter dropdown
    const filter = document.getElementById('hvc-event-filter');
    if (filter) {
        filter.addEventListener('change', function () {
            const selected = this.value;
            document.querySelectorAll('.event-entry').forEach(entry => {
                const terms = entry.getAttribute('data-term');
                if (selected === 'all' || terms.includes(selected)) {
                    entry.style.display = 'flex';
                } else {
                    entry.style.display = 'none';
                }
            });
        });
    }
});
</script>
JS;

    return ob_get_clean();
}
add_shortcode('hvc_events_display', 'hvc_events_shortcode');