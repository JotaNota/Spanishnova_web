<?php
if (!defined('ABSPATH')) { exit; }

/**
 * A lesson's own description: the excerpt written by the editor or, without one,
 * its opening paragraph. Returns '' when the lesson has neither, so the caller can choose a fallback.
 */
function spanishnova_lesson_description($post, $words = 30) {
    $text = trim((string) $post->post_excerpt);
    if ($text === '') {
        $content = (string) $post->post_content;
        $opening = preg_split('/<h2\b/i', $content, 2)[0];
        $patterns = [
            [$content, '/<p[^>]*class=["\'][^"\']*\b(?:sn-intro|sv-intro|intro)\b[^"\']*["\'][^>]*>(.*?)<\/p>/is'],
            [$opening, '/<p\b[^>]*>(.*?)<\/p>/is'],
            [$content, '/<section[^>]*id=["\']overview["\'][^>]*>\s*<h2[^>]*>.*?<\/h2>\s*<p\b[^>]*>(.*?)<\/p>/is'],
        ];
        foreach ($patterns as [$source, $pattern]) {
            if (!preg_match($pattern, $source, $match)) continue;
            $text = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(strip_shortcodes(str_ireplace('<br', ' <br', $match[1])))));
            if (str_word_count($text) >= 4) break;
            $text = '';
        }
    }
    // The templates escape on output, so entities such as &#8211; are decoded here.
    $text = html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return $text === '' ? '' : wp_trim_words($text, $words, '…');
}
