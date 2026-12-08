<?php
if (!defined('ABSPATH')) { exit; }

function spanishnova_register_taxonomies() {
    $post_types = ['grammar', 'vocabulary', 'readings', 'conversations', 'practice', 'resources'];
    $grammar_post_types = ['grammar', 'readings', 'conversations', 'practice'];
    $topic_post_types = ['vocabulary', 'readings', 'conversations', 'practice', 'resources'];

    register_taxonomy('level_tax', $post_types, [
        'labels' => [
            'name' => __('Levels', 'spanishnova'),
            'singular_name' => __('Level', 'spanishnova'),
        ],
        'public' => true,
        'show_in_rest' => true,
        'hierarchical' => true,
        'rewrite' => ['slug' => 'level'],
    ]);

    register_taxonomy('grammar_tax', $grammar_post_types, [
        'labels' => [
            'name' => __('Grammar', 'spanishnova'),
            'singular_name' => __('Grammar term', 'spanishnova'),
        ],
        'public' => true,
        'show_in_rest' => true,
        'hierarchical' => true,
        'rewrite' => ['slug' => 'grammar-topic'],
    ]);

    register_taxonomy('topic_tax', $topic_post_types, [
        'labels' => [
            'name' => __('Topics', 'spanishnova'),
            'singular_name' => __('Topic', 'spanishnova'),
        ],
        'public' => true,
        'show_in_rest' => true,
        'hierarchical' => true,
        'rewrite' => ['slug' => 'topic'],
    ]);

    register_taxonomy('route_tax', $post_types, [
        'labels' => [
            'name' => __('Routes', 'spanishnova'),
            'singular_name' => __('Route', 'spanishnova'),
        ],
        'public' => true,
        'show_in_rest' => true,
        'hierarchical' => true,
        'rewrite' => ['slug' => 'route'],
    ]);

    foreach ($post_types as $post_type) {
        register_taxonomy_for_object_type('post_tag', $post_type);
    }
}
add_action('init', 'spanishnova_register_taxonomies');

function spanishnova_register_route_meta() {
    $post_types = ['grammar', 'vocabulary', 'readings', 'conversations', 'practice', 'resources'];

    foreach ($post_types as $post_type) {
        register_post_meta($post_type, 'route_block', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            },
        ]);

        register_post_meta($post_type, 'route_step', [
            'type' => 'integer',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            },
        ]);
    }
}
add_action('init', 'spanishnova_register_route_meta');

function spanishnova_register_level_editorial_meta() {
    add_post_type_support('grammar', 'custom-fields');

    register_post_meta('grammar', 'level_module', [
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function () {
            return current_user_can('edit_posts');
        },
    ]);

    register_post_meta('grammar', 'level_order', [
        'type' => 'integer',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function () {
            return current_user_can('edit_posts');
        },
    ]);

    register_post_meta('grammar', 'level_global_order', [
        'type' => 'integer',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function () {
            return current_user_can('edit_posts');
        },
    ]);

    register_post_meta('grammar', 'level_roadmap_source', [
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function () {
            return current_user_can('edit_posts');
        },
    ]);
}
add_action('init', 'spanishnova_register_level_editorial_meta');


// Order Grammar in wp-admin using the same curriculum as Levels.
add_action('pre_get_posts', function ($query) {
    global $pagenow, $wpdb;
    if (!is_admin() || $pagenow !== 'edit.php' || !$query->is_main_query()
        || $query->get('post_type') !== 'grammar' || !empty($_GET['orderby'])) {
        return;
    }

    require_once get_template_directory() . '/inc/level-route-curriculum.php';
    $posts = $wpdb->get_results($wpdb->prepare(
        "SELECT ID, post_name, post_title FROM {$wpdb->posts}
         WHERE post_type = %s AND post_status NOT IN ('trash', 'auto-draft', 'inherit')",
        'grammar'
    ));
    $by_slug = [];
    $by_title = [];
    foreach ($posts as $post) {
        if ($post->post_name !== '') $by_slug[$post->post_name][] = (int) $post->ID;
        $by_title[sanitize_title($post->post_title)][] = (int) $post->ID;
    }

    $ranked = [];
    foreach (spanishnova_level_curriculum() as $modules) {
        foreach ($modules as $module) {
            foreach ($module['units'] as $unit) {
                foreach ($unit['lessons'] as $entry) {
                    if (strtolower(trim($entry['type'] ?? '')) !== 'grammar') continue;
                    $slug = trim((string) ($entry['slug'] ?? ''));
                    $title = sanitize_title($entry['title'] ?? '');
                    $key = $slug !== '' ? $slug : $title;
                    $matches = $by_slug[$key] ?? [];
                    if (!$matches && $title !== '') {
                        // Drafts can have an empty post_name; use an unambiguous title.
                        $matches = $by_title[$title] ?? [];
                    }
                    if (count($matches) === 1) $ranked[$matches[0]] = $matches[0];
                }
            }
        }
    }
    if ($ranked) $query->set('sn_grammar_roadmap_ids', array_values($ranked));
});

add_filter('posts_orderby', function ($orderby, $query) {
    $ids = $query->get('sn_grammar_roadmap_ids');
    if (!$ids) return $orderby;
    global $wpdb;
    $list = implode(',', array_map('absint', $ids));
    $rank = "FIELD({$wpdb->posts}.ID, $list)";
    return "CASE WHEN $rank = 0 THEN 1 ELSE 0 END ASC, $rank DESC,
        {$wpdb->posts}.post_date DESC, {$wpdb->posts}.ID ASC";
}, 10, 2);
