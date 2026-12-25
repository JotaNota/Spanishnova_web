<?php
if (!defined('ABSPATH')) { exit; }

function spanishnova_seed_taxonomy_terms() {
    spanishnova_seed_flat_taxonomy_terms('level_tax', [
        ['name' => 'Starter', 'slug' => 'starter'],
        ['name' => 'Beginner', 'slug' => 'beginner'],
        ['name' => 'Intermediate', 'slug' => 'intermediate'],
        ['name' => 'Upper-Intermediate', 'slug' => 'upper-intermediate'],
        ['name' => 'Advanced', 'slug' => 'advanced'],
        ['name' => 'Proficiency', 'slug' => 'proficiency'],
    ]);

    spanishnova_seed_hierarchical_taxonomy_terms('grammar_tax', [
        [
            'name' => 'Tenses',
            'slug' => 'tenses',
            'children' => [
                ['name' => 'Present', 'slug' => 'present'],
                [
                    'name' => 'Past',
                    'slug' => 'past',
                    'children' => [
                        ['name' => 'Preterite', 'slug' => 'preterite'],
                        ['name' => 'Imperfect', 'slug' => 'imperfect'],
                    ],
                ],
                ['name' => 'Future', 'slug' => 'future'],
                ['name' => 'Conditional', 'slug' => 'conditional'],
                ['name' => 'Progressive', 'slug' => 'progressive'],
                ['name' => 'Perfect Tenses', 'slug' => 'perfect-tenses'],
            ],
        ],
        [
            'name' => 'Verbs',
            'slug' => 'verbs',
            'children' => [
                ['name' => 'Ser', 'slug' => 'ser'],
                ['name' => 'Estar', 'slug' => 'estar'],
                ['name' => 'Tener', 'slug' => 'tener'],
                ['name' => 'Ir', 'slug' => 'ir'],
                ['name' => 'Haber', 'slug' => 'haber'],
                ['name' => 'Gustar-Type Verbs', 'slug' => 'gustar-type-verbs'],
                ['name' => 'Reflexive Verbs', 'slug' => 'reflexive-verbs'],
                ['name' => 'Irregular Verbs', 'slug' => 'irregular-verbs'],
            ],
        ],
        [
            'name' => 'Moods',
            'slug' => 'moods',
            'children' => [
                ['name' => 'Indicative', 'slug' => 'indicative'],
                ['name' => 'Subjunctive', 'slug' => 'subjunctive'],
                ['name' => 'Imperative', 'slug' => 'imperative'],
            ],
        ],
        [
            'name' => 'Parts of Speech',
            'slug' => 'parts-of-speech',
            'children' => [
                ['name' => 'Articles', 'slug' => 'articles'],
                ['name' => 'Nouns', 'slug' => 'nouns'],
                ['name' => 'Adjectives', 'slug' => 'adjectives'],
                ['name' => 'Pronouns', 'slug' => 'pronouns'],
                ['name' => 'Adverbs', 'slug' => 'adverbs'],
                ['name' => 'Prepositions', 'slug' => 'prepositions'],
                ['name' => 'Conjunctions', 'slug' => 'conjunctions'],
            ],
        ],
        [
            'name' => 'Sentence Structure',
            'slug' => 'sentence-structure',
            'children' => [
                ['name' => 'Questions', 'slug' => 'questions'],
                ['name' => 'Negation', 'slug' => 'negation'],
                ['name' => 'Comparisons', 'slug' => 'comparisons'],
                ['name' => 'Word Order', 'slug' => 'word-order'],
                ['name' => 'Direct and Indirect Speech', 'slug' => 'direct-and-indirect-speech'],
            ],
        ],
    ]);

    spanishnova_seed_hierarchical_taxonomy_terms('topic_tax', [
        [
            'name' => 'Daily Life',
            'slug' => 'daily-life',
            'children' => [
                ['name' => 'Home', 'slug' => 'home'],
                ['name' => 'Routine', 'slug' => 'routine'],
                ['name' => 'Relationships', 'slug' => 'relationships'],
                ['name' => 'Health', 'slug' => 'health'],
                ['name' => 'Hobbies', 'slug' => 'hobbies'],
                ['name' => 'Leisure', 'slug' => 'leisure'],
            ],
        ],
        ['name' => 'Travel', 'slug' => 'travel'],
        ['name' => 'Food', 'slug' => 'food'],
        ['name' => 'Work', 'slug' => 'work'],
        ['name' => 'Culture', 'slug' => 'culture'],
        ['name' => 'Entertainment', 'slug' => 'entertainment'],
        ['name' => 'Education', 'slug' => 'education'],
        ['name' => 'Society', 'slug' => 'society'],
        ['name' => 'Science & Nature', 'slug' => 'science-nature'],
    ]);

    $route_terms = [
        ['name' => 'Starter', 'slug' => 'starter'],
        ['name' => 'Beginner', 'slug' => 'beginner'],
        ['name' => 'Intermediate', 'slug' => 'intermediate'],
        ['name' => 'Upper-Intermediate', 'slug' => 'upper-intermediate'],
        ['name' => 'Advanced', 'slug' => 'advanced'],
        ['name' => 'Proficiency', 'slug' => 'proficiency'],
    ];

    spanishnova_seed_flat_taxonomy_terms('route_tax', $route_terms);
    spanishnova_prune_taxonomy_terms('route_tax', array_column($route_terms, 'slug'));
}
add_action('init', 'spanishnova_seed_taxonomy_terms', 20);

function spanishnova_seed_flat_taxonomy_terms($taxonomy, array $terms) {
    if (!taxonomy_exists($taxonomy)) {
        return;
    }

    foreach ($terms as $term) {
        spanishnova_ensure_taxonomy_term($taxonomy, $term);
    }
}

function spanishnova_seed_hierarchical_taxonomy_terms($taxonomy, array $terms, $parent_id = 0) {
    if (!taxonomy_exists($taxonomy)) {
        return;
    }

    foreach ($terms as $term) {
        $term_id = spanishnova_ensure_taxonomy_term($taxonomy, $term, $parent_id);

        if ($term_id && !empty($term['children'])) {
            spanishnova_seed_hierarchical_taxonomy_terms($taxonomy, $term['children'], $term_id);
        }
    }
}

function spanishnova_prune_taxonomy_terms($taxonomy, array $allowed_slugs) {
    if (!taxonomy_exists($taxonomy)) {
        return;
    }

    $terms = get_terms([
        'taxonomy' => $taxonomy,
        'hide_empty' => false,
    ]);

    if (empty($terms) || is_wp_error($terms)) {
        return;
    }

    foreach ($terms as $term) {
        if (!in_array($term->slug, $allowed_slugs, true)) {
            wp_delete_term((int) $term->term_id, $taxonomy);
        }
    }
}

function spanishnova_ensure_taxonomy_term($taxonomy, array $term, $parent_id = 0) {
    if (empty($term['name']) || empty($term['slug']) || !taxonomy_exists($taxonomy)) {
        return 0;
    }

    $existing = term_exists($term['slug'], $taxonomy);

    if (!$existing) {
        $existing = term_exists($term['name'], $taxonomy, (int) $parent_id);
    }

    if (is_array($existing) && !empty($existing['term_id'])) {
        return (int) $existing['term_id'];
    }

    if ((int) $existing > 0) {
        return (int) $existing;
    }

    $inserted = wp_insert_term($term['name'], $taxonomy, [
        'slug' => $term['slug'],
        'parent' => (int) $parent_id,
    ]);

    if (is_wp_error($inserted) || empty($inserted['term_id'])) {
        return 0;
    }

    return (int) $inserted['term_id'];
}

/**
 * Exact public slugs recorded in grammar-roadmap.csv for lessons whose primary
 * subject is an indicative form. No substring/title matching: that would also
 * catch subjunctive, mixed-mood and unrelated grammar lessons.
 */
function spanishnova_indicative_lesson_slugs() {
    return [
        'ser-presente',
        'estar-presente',
        'tener-presente',
        'hacer-presente',
        'ir-presente',
        'poder-presente',
        'presente-indicativo-regulares',
        'presente-indicativo-irregulares',
        'preterito-indefinido-regulares',
        'preterite-hacer-ir',
        'preterito-irregular-raiz-u-1',
        'regular-imperfect',
        'imperfecto-irregular-verbos-accion',
        'imperfecto-ser-ir-ver',
        'imperfecto-iba-a-infinitivo',
        'imperfecto-verbos-estado',
        'pasado-imperfecto',
        'pluscuamperfecto-indicativo',
        'simple-future',
        'futuro-simple-irregular',
        'condicional-regular',
        'condicional-irregular',
        'condicional-real-presente',
        'condicional-real-presente-futuro',
    ];
}

function spanishnova_indicative_term_id() {
    $moods = get_term_by('slug', 'moods', 'grammar_tax');
    $indicative = get_term_by('slug', 'indicative', 'grammar_tax');
    if (!$moods || !$indicative || is_wp_error($moods) || is_wp_error($indicative)) {
        return 0;
    }

    // Older installations may already have the seeded slug at the wrong depth.
    // Restore only this documented parent relationship, retaining existing terms.
    if ((int) $indicative->parent !== (int) $moods->term_id) {
        $updated = wp_update_term((int) $indicative->term_id, 'grammar_tax', [
            'parent' => (int) $moods->term_id,
        ]);
        if (is_wp_error($updated)) {
            return 0;
        }
    }

    return (int) $indicative->term_id;
}

function spanishnova_add_indicative_term($post, $term_id) {
    if (!$post || $post->post_type !== 'grammar' || $post->post_status !== 'publish'
        || $post->post_password !== '' || !in_array($post->post_name, spanishnova_indicative_lesson_slugs(), true)) {
        return true;
    }
    if (!$term_id) {
        return false;
    }
    if (has_term($term_id, 'grammar_tax', $post->ID)) {
        return true;
    }
    // Append: the original Tenses and other classifications remain intact.
    return !is_wp_error(wp_set_object_terms($post->ID, [$term_id], 'grammar_tax', true));
}

function spanishnova_backfill_indicative_v1() {
    $option = 'spanishnova_indicative_backfill_v1';
    if (get_option($option) === '1') {
        return;
    }

    $term_id = spanishnova_indicative_term_id();
    if (!$term_id) {
        return;
    }
    $posts = get_posts([
        'post_type' => 'grammar',
        'post_status' => 'publish',
        'has_password' => false,
        'post_name__in' => spanishnova_indicative_lesson_slugs(),
        'numberposts' => -1,
    ]);
    foreach ($posts as $post) {
        if (!spanishnova_add_indicative_term($post, $term_id)) {
            // Leave unmarked so a later request can retry; assignments are idempotent.
            return;
        }
    }

    update_option($option, '1', false);
}
add_action('init', 'spanishnova_backfill_indicative_v1', 21);

function spanishnova_add_indicative_on_save($post_id, $post) {
    if (!$post || $post->post_type !== 'grammar' || $post->post_status !== 'publish'
        || $post->post_password !== '' || !in_array($post->post_name, spanishnova_indicative_lesson_slugs(), true)) {
        return;
    }
    spanishnova_add_indicative_term($post, spanishnova_indicative_term_id());
}
add_action('wp_after_insert_post', 'spanishnova_add_indicative_on_save', 10, 2);

