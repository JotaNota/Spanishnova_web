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


// Default curriculum order for the Grammar admin list, before pagination.
add_action('pre_get_posts', function ($query) {
    global $pagenow;
    if (!is_admin() || $pagenow !== 'edit.php' || !$query->is_main_query()
        || $query->get('post_type') !== 'grammar' || !empty($_GET['orderby'])) {
        return;
    }
    $query->set('sn_grammar_roadmap_order', true);
});

add_filter('posts_orderby', function ($orderby, $query) {
    if (!$query->get('sn_grammar_roadmap_order')) return $orderby;
    global $wpdb;
    $rank = "(SELECT MIN(CAST(sn_order.meta_value AS UNSIGNED))
        FROM {$wpdb->postmeta} sn_order
        WHERE sn_order.post_id = {$wpdb->posts}.ID
        AND sn_order.meta_key = 'level_global_order'
        AND sn_order.meta_value REGEXP '^[0-9]+$')";
    return "CASE WHEN $rank IS NULL THEN 1 ELSE 0 END ASC, $rank ASC,
        {$wpdb->posts}.post_date DESC, {$wpdb->posts}.ID ASC";
}, 10, 2);
