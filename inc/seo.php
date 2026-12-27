<?php
if (!defined('ABSPATH')) exit;

/**
 * SEO policy for the shared lesson catalog and home tools.
 * The catalog supplies validated selections before get_header(); a normal WordPress
 * post/page remains under its native canonical/title handling.
 */
function spanishnova_seo_catalog_context() {
    return isset($GLOBALS['spanishnova_catalog_seo']) && is_array($GLOBALS['spanishnova_catalog_seo'])
        ? $GLOBALS['spanishnova_catalog_seo'] : [];
}

/** Preserve the existing archive destination of a /grammar-topic/ redirect. */
function spanishnova_seo_topic_args($topic, $topic_key) {
    if (!($topic instanceof WP_Term) || !$topic_key) return [];
    if ($topic_key === 'sn_category' && $topic->taxonomy === 'grammar_tax') {
        $ancestors = get_ancestors($topic->term_id, 'grammar_tax', 'taxonomy');
        if ($ancestors) {
            $root = get_term(end($ancestors), 'grammar_tax');
            if ($root instanceof WP_Term) {
                return ['sn_category' => $root->slug, 'sn_subtopic' => $topic->slug];
            }
        }
    }
    return [$topic_key => $topic->slug];
}

function spanishnova_seo_noindex() {
    if (is_404() || is_search()) return true;
    if (function_exists('spanishnova_is_donations_page') && spanishnova_is_donations_page() && isset($_GET['sn_donation_status'])) return true;
    if (function_exists('spanishnova_requested_class_inquiry') && is_page('contact') && (spanishnova_requested_class_inquiry() || isset($_GET['sn_contact_status']))) return true;
    if (in_array(spanishnova_active_tool(), ['my-study', 'account', 'profile', 'newsletter'], true)) return true;

    $ctx = spanishnova_seo_catalog_context();
    if (!$ctx) return false;

    // Category landings and their valid pagination remain indexable so that
    // existing taxonomy redirects and internal navigation retain a destination.
    return !empty($ctx['global_search']) || $ctx['keyword'] !== '' ||
        !empty($ctx['level']) || !empty($ctx['invalid_page']) ||
        (int) $ctx['total'] === 0 ||
        (!empty($ctx['topic']) && empty($ctx['type']));
}

add_filter('wp_robots', function ($robots) {
    if (spanishnova_seo_noindex()) {
        unset($robots['index']);
        $robots['noindex'] = true;
    }
    return $robots;
});

/**
 * Also cover noindex pages if an SEO plugin replaces the core robots tag.
 * Adding a header does not remove an existing robots restriction.
 */
add_action('get_header', function () {
    if (spanishnova_seo_noindex() && !headers_sent()) {
        header('X-Robots-Tag: noindex', false);
    }
});

function spanishnova_seo_catalog_url($ctx) {
    if (!$ctx || !empty($ctx['invalid_page']) || !empty($ctx['global_search'])) return '';

    $base = $ctx['base'];
    $args = [];
    $type = $ctx['type'];
    // A type selected in Explore is another view of its CPT archive.
    // Consolidate without creating new redirects or changing permalinks.
    if (empty($ctx['fixed']) && $type) {
        $archive = get_post_type_archive_link($type);
        if ($archive) $base = $archive;
        else $args['sn_type'] = $type;
    }
    if ($ctx['keyword'] !== '') $args['sn_search'] = $ctx['keyword'];
    $args = array_merge($args, spanishnova_seo_topic_args($ctx['topic'], $ctx['topic_key']));
    if ($ctx['level'] !== '') $args['sn_level'] = $ctx['level'];
    if ((int) $ctx['page'] > 1) $args['sn_page'] = (int) $ctx['page'];
    return $args ? add_query_arg($args, $base) : $base;
}

function spanishnova_seo_canonical_url() {
    if (is_404() || is_search()) return '';
    $tool = spanishnova_active_tool();
    if ($tool) return spanishnova_tool($tool);
    return spanishnova_seo_catalog_url(spanishnova_seo_catalog_context());
}

/**
 * Do not emit parallel metadata when a known SEO plugin owns the document head.
 * Deploy validation must check the active plugin's rendered canonicals, metadata
 * and sitemap. The filter also lets a site-specific integration declare ownership.
 */
function spanishnova_seo_external_provider() {
    $detected = defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') ||
        defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION') ||
        defined('THE_SEO_FRAMEWORK_VERSION');
    return (bool) apply_filters('spanishnova_seo_external_provider', $detected);
}

add_action('wp_head', function () {
    if (spanishnova_seo_external_provider()) return;
    $canonical = spanishnova_seo_canonical_url();
    if ($canonical) {
        // Core emits rel_canonical at priority 10 on singular pages.
        remove_action('wp_head', 'rel_canonical');
        echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
    }

    if (spanishnova_seo_noindex()) return;
    $tool = spanishnova_active_tool();
    $ctx = spanishnova_seo_catalog_context();
    $description = '';
    if ($tool === 'level-test') {
        $description = 'Find your Spanish level with the SpanishNova level test and choose lessons to continue learning.';
    } elseif ($ctx) {
        $labels = [
            'grammar' => 'grammar lessons', 'vocabulary' => 'vocabulary lessons',
            'readings' => 'readings', 'conversations' => 'conversations',
            'practice' => 'practice exercises', 'resource' => 'teaching resources',
        ];
        $label = $labels[$ctx['type']] ?? 'lessons';
        $description = !empty($ctx['topic']) ? 'Explore Spanish ' . $label . ' on ' . $ctx['topic']->name . '.'
            : 'Explore Spanish ' . $label . ' on SpanishNova.';
    } elseif (is_front_page()) {
        $description = 'Learn Spanish by level with grammar, vocabulary, readings, conversations and practice on SpanishNova.';
    } elseif (is_singular(spanishnova_lesson_types()) && !post_password_required()) {
        $description = wp_trim_words(wp_strip_all_tags(get_the_excerpt(get_queried_object_id())), 25, '…');
    }
    if ($description) {
        echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
    }
}, 1);

add_filter('document_title_parts', function ($parts) {
    $ctx = spanishnova_seo_catalog_context();
    if (!$ctx || !empty($ctx['global_search']) || !empty($ctx['invalid_page'])) return $parts;

    $labels = [
        'grammar' => 'Spanish Grammar', 'vocabulary' => 'Spanish Vocabulary',
        'readings' => 'Spanish Readings', 'conversations' => 'Spanish Conversations',
        'practice' => 'Spanish Practice', 'resource' => 'Spanish Resources',
    ];
    $parts['title'] = $labels[$ctx['type']] ?? 'Explore Spanish lessons';
    if ($ctx['topic'] instanceof WP_Term) $parts['title'] .= ': ' . $ctx['topic']->name;
    if ((int) $ctx['page'] > 1) $parts['page'] = sprintf(__('Page %s'), $ctx['page']);
    return $parts;
});

/**
 * grammar_tax term URLs intentionally redirect to a catalog landing. They must
 * not appear as redirect responses in the native XML sitemap.
 */
add_filter('wp_sitemaps_taxonomies', function ($taxonomies) {
    unset($taxonomies['grammar_tax']);
    return $taxonomies;
});
