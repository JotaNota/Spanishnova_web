<?php
if (!defined('ABSPATH')) { exit; }

require_once get_template_directory() . '/inc/setup.php';
require_once get_template_directory() . '/inc/classes-page.php';
require_once get_template_directory() . '/inc/donations-page.php';
require_once get_template_directory() . '/inc/contact-page.php';
require_once get_template_directory() . '/inc/engagement.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/old-addresses.php';
require_once get_template_directory() . '/inc/lesson-navigation.php';
require_once get_template_directory() . '/inc/study-account.php';
require_once get_template_directory() . '/inc/account-access.php';
require_once get_template_directory() . '/inc/account-google.php';
require_once get_template_directory() . '/inc/account-profile.php';
require_once get_template_directory() . '/inc/account-emails.php';
require_once get_template_directory() . '/inc/newsletter.php';
require_once get_template_directory() . '/inc/newsletter-campaign.php';
require_once get_template_directory() . '/inc/level-test.php';
require_once get_template_directory() . '/inc/publish-tool.php';
require_once get_template_directory() . '/inc/enqueue.php';
require_once get_template_directory() . '/inc/cpt.php';
require_once get_template_directory() . '/inc/lesson-meta.php';
require_once get_template_directory() . '/inc/taxonomies.php';
require_once get_template_directory() . '/inc/taxonomy-seeds.php';
require_once get_template_directory() . '/inc/topic-catalog.php';
require_once get_template_directory() . '/inc/grammar-meta.php';
require_once get_template_directory() . '/inc/grammar-editor-template.php';

if (!function_exists('spanishnova_get_card_excerpt')) {
    function spanishnova_get_card_excerpt($post_id = null) {
        $post_id = $post_id ?: get_the_ID();
        $content = get_post_field('post_content', $post_id);

        if ($content && preg_match('/<p[^>]*class=["\'][^"\']*\bsn-intro\b[^"\']*["\'][^>]*>(.*?)<\/p>/is', $content, $matches)) {
            return wp_strip_all_tags($matches[1]);
        }

        $excerpt = get_the_excerpt($post_id);

        if (!$excerpt) {
            $excerpt = wp_trim_words(wp_strip_all_tags($content), 18);
        }

        return $excerpt;
    }
}

/**
 * Redirect legacy Explore type filters to canonical CPT archives.
 * Keep topic filters and leave /explore/ as the cross-type search.
 */
add_action('template_redirect', function () {
    if (!is_page('explore') || !isset($_GET['type']) || !is_string($_GET['type']) || is_admin()) {
        return;
    }
    $type = sanitize_key(wp_unslash($_GET['type']));
    if (!in_array($type, ['vocabulary', 'readings', 'conversations'], true)) {
        return;
    }
    $url = get_post_type_archive_link($type);
    if (!$url) {
        return;
    }
    $raw_topic = $_GET['sn_topic'] ?? ($_GET['topic'] ?? '');
    if (is_string($raw_topic)) {
        $topic = sanitize_title(wp_unslash($raw_topic));
        if ($topic) {
            $url = add_query_arg('sn_topic', $topic, $url);
        }
    }
    foreach (['sn_level', 'sn_search', 'sn_page'] as $key) {
        if (isset($_GET[$key]) && is_string($_GET[$key])) {
            $value = sanitize_text_field(wp_unslash($_GET[$key]));
            if ($value !== '') $url = add_query_arg($key, $value, $url);
        }
    }
    wp_safe_redirect($url, 301);
    exit;
});

/** Filter selected topic within the vocabulary, readings and conversations archives. */
function spanishnova_filter_topic_archive($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive()) return;
    $post_type = $query->get('post_type');
    if (!in_array($post_type, ['vocabulary', 'readings', 'conversations'], true)) return;
    $raw_topic = $_GET['sn_topic'] ?? ($_GET['topic'] ?? null);
    if (!is_string($raw_topic)) return;
    $slug = sanitize_title(wp_unslash($raw_topic));
    if (!$slug || !term_exists($slug, 'topic_tax')) return;
    $filters = (array) $query->get('tax_query');
    $filters[] = [
        'taxonomy' => 'topic_tax',
        'field' => 'slug',
        'terms' => $slug,
        'include_children' => true,
    ];
    $query->set('tax_query', $filters);
}
add_action('pre_get_posts', 'spanishnova_filter_topic_archive');

/** The header search finds published lessons and supports the result filters. */
function spanishnova_filter_lesson_search($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_search()) return;
    $types = ['grammar', 'vocabulary', 'readings', 'conversations', 'practice', 'resource'];
    $raw_type = $_GET['sn_type'] ?? '';
    $type = is_string($raw_type) ? sanitize_key(wp_unslash($raw_type)) : '';
    $query->set('post_type', in_array($type, $types, true) ? $type : $types);
    $query->set('post_status', 'publish');
    $query->set('posts_per_page', 12);
    $raw_level = $_GET['sn_level'] ?? '';
    $level = is_string($raw_level) ? sanitize_title(wp_unslash($raw_level)) : '';
    if ($level && term_exists($level, 'level_tax')) {
        $filters = ['relation' => 'AND'];
        $existing = $query->get('tax_query');
        if ($existing) $filters[] = $existing;
        $filters[] = ['taxonomy' => 'level_tax', 'field' => 'slug', 'terms' => $level];
        $query->set('tax_query', $filters);
    }
}
add_action('pre_get_posts', 'spanishnova_filter_lesson_search');

/** Validate and send both the existing widget and class inquiry forms. */
function spanishnova_contact_result($inquiry = null, $message_override = null) {
    if (!check_ajax_referer('spanishnova_contact', 'nonce', false)) {
        return ['message'=>'Please refresh the page and try again.', 'status'=>403];
    }
    if (!empty($_POST['website'])) return ['message'=>'Message could not be sent.', 'status'=>400];

    $name = isset($_POST['name']) && is_string($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $message = is_string($message_override) ? sanitize_textarea_field($message_override) :
        (isset($_POST['message']) && is_string($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '');
    if ((!$inquiry && !$name) || strlen($name) > 120 || !is_email($email) ||
        strlen($email) > 254 || !$message || strlen($message) > 3000) {
        return ['message'=>'Please check the required fields.', 'status'=>400];
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $key = 'sn_contact_' . md5($ip . wp_salt('nonce'));
    if (get_transient($key)) return ['message'=>'Please wait a minute before sending another message.', 'status'=>429];

    $body = ($name ? "Name: {$name}\n" : '') . "Email: {$email}\n\nMessage:\n{$message}";
    $headers = ['Reply-To: ' . $email];
    $subject = $inquiry ? $inquiry['subject'] : 'SpanishNova contact form';
    if (!wp_mail('info@spanishnova.com', $subject, $body, $headers)) {
        return ['message'=>'Message could not be sent. Please try again later.', 'status'=>500];
    }
    set_transient($key, 1, MINUTE_IN_SECONDS);
    return ['message'=>'Message sent. Thank you!', 'status'=>200];
}
function spanishnova_handle_contact() {
    $result = spanishnova_contact_result();
    if ($result['status'] !== 200) wp_send_json_error(['message'=>$result['message']], $result['status']);
    wp_send_json_success(['message'=>$result['message']]);
}
add_action('wp_ajax_spanishnova_contact', 'spanishnova_handle_contact');
add_action('wp_ajax_nopriv_spanishnova_contact', 'spanishnova_handle_contact');

function spanishnova_handle_class_inquiry() {
    $key = isset($_POST['sn_inquiry_key']) && is_string($_POST['sn_inquiry_key']) ? sanitize_key(wp_unslash($_POST['sn_inquiry_key'])) : '';
    $preset = spanishnova_class_inquiry($key);
    if (!$preset) {
        wp_safe_redirect(home_url('/contact/'), 303);
        exit;
    }
    $result = spanishnova_contact_result($preset);
    wp_safe_redirect(add_query_arg(array_merge($preset['args'], [
        'sn_contact_status' => $result['status'] === 200 ? 'sent' : 'error',
    ]), home_url('/contact/')), 303);
    exit;
}
add_action('admin_post_spanishnova_class_inquiry', 'spanishnova_handle_class_inquiry');
add_action('admin_post_nopriv_spanishnova_class_inquiry', 'spanishnova_handle_class_inquiry');
