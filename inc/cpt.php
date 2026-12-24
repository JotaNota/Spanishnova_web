<?php
if (!defined('ABSPATH')) { exit; }

function spanishnova_register_cpts() {
    $post_types = [
        'grammar' => ['Grammar', 'Grammar'],
        'vocabulary' => ['Vocabulary', 'Vocabulary'],
        'readings' => ['Readings', 'Reading'],
        'conversations' => ['Conversations', 'Conversation'],
        'practice' => ['Practice', 'Practice'],
        'resource' => ['Resources', 'Resource'],
    ];

    foreach ($post_types as $slug => $labels) {
        $supports = ['title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'comments'];

        if ($slug === 'grammar') {
            $supports[] = 'page-attributes';
        }

        register_post_type($slug, [
            'labels' => [
                'name' => __($labels[0], 'spanishnova'),
                'singular_name' => __($labels[1], 'spanishnova'),
            ],
            'public' => true,
            'has_archive' => true,
            'show_in_rest' => true,
            'menu_position' => 20,
            'supports' => $supports,
            'rewrite' => ['slug' => $slug === 'resource' ? 'resources' : $slug],
        ]);
    }
}
add_action('init', 'spanishnova_register_cpts');

function spanishnova_register_resource_taxonomies() {
    foreach (['level_tax', 'topic_tax', 'route_tax', 'post_tag'] as $taxonomy) {
        register_taxonomy_for_object_type($taxonomy, 'resource');
    }
}
add_action('init', 'spanishnova_register_resource_taxonomies', 11);
