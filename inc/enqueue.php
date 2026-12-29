<?php
if (!defined('ABSPATH')) { exit; }

function spanishnova_enqueue_assets() {
    wp_enqueue_style('spanishnova-main', get_template_directory_uri() . '/assets/css/main.css', [], filemtime(get_template_directory() . '/assets/css/main.css'));
    wp_enqueue_style('spanishnova-header', get_template_directory_uri() . '/assets/css/header.css', ['spanishnova-main'], filemtime(get_template_directory() . '/assets/css/header.css'));
    wp_enqueue_style('spanishnova-footer', get_template_directory_uri() . '/assets/css/footer.css', ['spanishnova-main'], filemtime(get_template_directory() . '/assets/css/footer.css'));

    if (is_front_page() || is_home()) {
        wp_enqueue_style('spanishnova-home', get_template_directory_uri() . '/assets/css/home.css', ['spanishnova-main'], filemtime(get_template_directory() . '/assets/css/home.css'));
    }

    if (is_singular(['post', 'grammar', 'vocabulary', 'readings', 'conversations', 'practice', 'resource'])) {
        wp_enqueue_style('spanishnova-singles', get_template_directory_uri() . '/assets/css/singles.css', ['spanishnova-main'], filemtime(get_template_directory() . '/assets/css/singles.css'));
    }

    if (is_singular('readings')) {
        $reading_css = '/assets/css/reading-article.css';
        $reading_js = '/assets/js/reading-article.js';
        wp_enqueue_style('spanishnova-reading-article', get_template_directory_uri() . $reading_css, ['spanishnova-singles'], filemtime(get_template_directory() . $reading_css));
        wp_enqueue_script('spanishnova-reading-article', get_template_directory_uri() . $reading_js, [], filemtime(get_template_directory() . $reading_js), true);
    }

    if (is_singular('grammar')) {
        wp_enqueue_style('spanishnova-grammar-lesson', get_template_directory_uri() . '/assets/css/grammar-lesson.css', ['spanishnova-singles'], filemtime(get_template_directory() . '/assets/css/grammar-lesson.css'));
        wp_enqueue_script('spanishnova-grammar-lesson', get_template_directory_uri() . '/assets/js/grammar-lesson.js', [], filemtime(get_template_directory() . '/assets/js/grammar-lesson.js'), true);
    }

    // Verb lesson model: load its assets only when the lesson uses the model.
    if (is_singular('grammar')) {
        $grammar_post = get_queried_object();
        if ($grammar_post instanceof WP_Post && strpos($grammar_post->post_content, 'sn-grammar-verb-lesson') !== false) {
            $verb_css = get_template_directory() . '/assets/css/grammar-lesson-types/grammar-verbs.css';
            $verb_js = get_template_directory() . '/assets/js/grammar-lesson-types/grammar-verbs.js';
            if (is_file($verb_css)) {
                wp_enqueue_style('spanishnova-grammar-verbs', get_template_directory_uri() . '/assets/css/grammar-lesson-types/grammar-verbs.css', ['spanishnova-grammar-lesson'], filemtime($verb_css));
            }
            if (is_file($verb_js)) {
                wp_enqueue_script('spanishnova-grammar-verbs', get_template_directory_uri() . '/assets/js/grammar-lesson-types/grammar-verbs.js', ['spanishnova-grammar-lesson'], filemtime($verb_js), true);
            }
        }
    }

    if (is_singular('vocabulary')) {
        $vocabulary_css = get_template_directory() . '/assets/css/vocabulary-lesson.css';
        $vocabulary_js = get_template_directory() . '/assets/js/vocabulary-lesson.js';
        wp_enqueue_style('spanishnova-vocabulary-lesson', get_template_directory_uri() . '/assets/css/vocabulary-lesson.css', ['spanishnova-singles'], filemtime($vocabulary_css));
        wp_enqueue_script('spanishnova-vocabulary-lesson', get_template_directory_uri() . '/assets/js/vocabulary-lesson.js', [], filemtime($vocabulary_js), true);
    }

    // Shared card and exercise components for opted-in grammar and practice lessons.
    if (is_singular(['grammar', 'practice'])) {
        $lesson_post = get_queried_object();
        if ($lesson_post instanceof WP_Post && strpos($lesson_post->post_content, 'sn-practice-lesson') !== false) {
            $lesson_css = get_template_directory() . '/assets/css/practice.css';
            if (is_file($lesson_css)) {
                wp_enqueue_style(
                    'spanishnova-lesson-components',
                    get_template_directory_uri() . '/assets/css/practice.css',
                    ['spanishnova-main'],
                    filemtime($lesson_css)
                );
            }
            $practice_js = get_template_directory() . '/assets/js/practice.js';
            if (is_file($practice_js)) {
                wp_enqueue_script(
                    'spanishnova-practice-interactions',
                    get_template_directory_uri() . '/assets/js/practice.js',
                    [],
                    filemtime($practice_js),
                    true
                );
            }
        }
    }

    // Notes after tables. Loaded after the vocabulary script, which builds the word tables.
    if (is_singular(['grammar', 'vocabulary', 'practice'])) {
        $notes_js = '/assets/js/lesson-notes.js';
        wp_enqueue_script('spanishnova-lesson-notes', get_template_directory_uri() . $notes_js, [], filemtime(get_template_directory() . $notes_js), true);
    }

    // Tappable numbers over a picture, for any lesson that uses them.
    if (is_singular(['grammar', 'vocabulary', 'practice', 'conversations', 'readings'])) {
        $photo_post = get_queried_object();
        if ($photo_post instanceof WP_Post && strpos($photo_post->post_content, 'sn-photo-words') !== false) {
            $photo_css = '/assets/css/photo-words.css';
            $photo_js = '/assets/js/photo-words.js';
            wp_enqueue_style('spanishnova-photo-words', get_template_directory_uri() . $photo_css, ['spanishnova-singles'], filemtime(get_template_directory() . $photo_css));
            wp_enqueue_script('spanishnova-photo-words', get_template_directory_uri() . $photo_js, [], filemtime(get_template_directory() . $photo_js), true);
        }
    }

    // Conversations: chat format, voice, translation and role practice.
    if (is_singular('conversations')) {
        $chat_css = '/assets/css/conversation-lesson.css';
        $chat_js = '/assets/js/conversation-lesson.js';
        wp_enqueue_style('spanishnova-conversation-lesson', get_template_directory_uri() . $chat_css, ['spanishnova-singles'], filemtime(get_template_directory() . $chat_css));
        wp_enqueue_script('spanishnova-conversation-lesson', get_template_directory_uri() . $chat_js, [], filemtime(get_template_directory() . $chat_js), true);
    }

    // Donations-specific styles retained alongside the shared info-page assets.
    if (spanishnova_is_donations_page()) {
        $donations_css = get_template_directory() . '/assets/css/donations.css';
        if (is_file($donations_css)) {
            wp_enqueue_style('spanishnova-donations', get_template_directory_uri() . '/assets/css/donations.css', ['spanishnova-main'], filemtime($donations_css));
        }
    }

    if (is_archive() || is_tax() || is_search()) {
        wp_enqueue_style('spanishnova-archives', get_template_directory_uri() . '/assets/css/archives.css', ['spanishnova-main'], filemtime(get_template_directory() . '/assets/css/archives.css'));
    }

    if (is_tax('level_tax')) {
        wp_enqueue_style('spanishnova-level-route', get_template_directory_uri() . '/assets/css/level-route.css', ['spanishnova-archives'], filemtime(get_template_directory() . '/assets/css/level-route.css'));
    }

    if (spanishnova_is_classes_page() || is_page(['donations', 'donate', 'contact'])) {
        $info_css = get_template_directory() . '/assets/css/info-pages.css';
        $info_js = get_template_directory() . '/assets/js/info-pages.js';
        wp_enqueue_style(
            'spanishnova-info-pages',
            get_template_directory_uri() . '/assets/css/info-pages.css',
            ['spanishnova-main'],
            file_exists($info_css) ? filemtime($info_css) : '0.1.0'
        );
        wp_enqueue_script(
            'spanishnova-info-pages',
            get_template_directory_uri() . '/assets/js/info-pages.js',
            [],
            file_exists($info_js) ? filemtime($info_js) : '0.1.0',
            true
        );
    }

    wp_enqueue_script('spanishnova-main', get_template_directory_uri() . '/assets/js/main.js', [], filemtime(get_template_directory() . '/assets/js/main.js'), true);
}
add_action('wp_enqueue_scripts', 'spanishnova_enqueue_assets');
