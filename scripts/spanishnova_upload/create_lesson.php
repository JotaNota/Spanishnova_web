<?php
/**
 * Create one approved lesson, with its picture if it has one, in the local WordPress.
 * Lesson HTML may contain {{image_id}} and {{image_url}}; both come from the picture's media entry.
 */

/** The lesson with this type and slug, in any status; null when it does not exist yet. */
function sn_created_lesson($type, $slug) {
    $posts = get_posts(['post_type' => $type, 'name' => $slug, 'numberposts' => 2,
        'post_status' => ['publish', 'draft', 'pending', 'private', 'future', 'trash']]);
    if (count($posts) > 1) throw new RuntimeException('More than one lesson has this address; nothing changed.');
    return $posts ? $posts[0] : null;
}

/** Fill in the picture. The address has no domain, so the lesson works in every copy of the site. */
function sn_lesson_with_image($html, $image_id) {
    if (strpos($html, '{{image_') === false) return $html;
    $url = $image_id ? wp_parse_url((string) wp_get_attachment_url($image_id), PHP_URL_PATH) : '';
    if (!$url) throw new RuntimeException('The picture of this lesson is missing in WordPress.');
    return str_replace(['{{image_id}}', '{{image_url}}'], [(string) $image_id, $url], $html);
}

function sn_add_lesson_image($new, $title, $data) {
    $file = wp_upload_bits(basename((string) $new['image']), null, $data);
    if (!empty($file['error'])) throw new RuntimeException('Picture not saved: ' . $file['error']);
    $type = wp_check_filetype($file['file']);
    $image = wp_insert_attachment(['post_title' => $title, 'post_mime_type' => $type['type'], 'post_status' => 'inherit'],
        $file['file'], 0, true);
    if (is_wp_error($image)) {
        wp_delete_file($file['file']);
        throw new RuntimeException($image->get_error_message());
    }
    require_once ABSPATH . 'wp-admin/includes/image.php';
    wp_update_attachment_metadata($image, wp_generate_attachment_metadata($image, $file['file']));
    update_post_meta($image, '_wp_attachment_image_alt', wp_slash((string) ($new['image_alt'] ?? '')));
    return $image;
}

function sn_create_lesson($revision) {
    $new = $revision['create'];
    $title = trim((string) ($new['title'] ?? ''));
    $html = trim((string) ($revision['content'] ?? ''));
    $level = get_term_by('slug', (string) ($new['level'] ?? ''), 'level_tax');
    $grammar = empty($new['grammar_term']) ? null : get_term_by('slug', $new['grammar_term'], 'grammar_tax');
    $topic = empty($new['topic_term']) ? null : get_term_by('slug', $new['topic_term'], 'topic_tax');
    $data = empty($new['image']) ? null : base64_decode((string) ($new['image_data'] ?? ''), true);
    if ($title === '' || $html === '' || !$level || (!empty($new['image']) && !$data) || (!empty($new['grammar_term']) && !$grammar)
        || (!empty($new['topic_term']) && !$topic)) {
        throw new RuntimeException('Lesson title, content, level, category or picture missing; nothing created.');
    }
    if (!post_type_exists($revision['cpt']) || !current_user_can('publish_posts')) {
        throw new RuntimeException('This lesson type cannot be created here.');
    }
    $image = $data ? sn_add_lesson_image($new, $title, $data) : 0;
    $id = 0;
    try {
        $content = sn_lesson_with_image($html, $image);
        // Draft first: it becomes public only when everything else is in place.
        $id = wp_insert_post(wp_slash(['post_type' => $revision['cpt'], 'post_status' => 'draft', 'post_name' => $revision['wp_slug'],
            'post_title' => $title, 'post_content' => $content, 'post_author' => get_current_user_id()]), true);
        if (is_wp_error($id)) {
            $message = $id->get_error_message();
            $id = 0;
            throw new RuntimeException($message);
        }
        $assigned = wp_set_object_terms($id, [(int) $level->term_id], 'level_tax', false);
        if (is_wp_error($assigned)) throw new RuntimeException($assigned->get_error_message());
        if ($grammar) {
            $assigned = wp_set_object_terms($id, [(int) $grammar->term_id], 'grammar_tax', false);
            if (is_wp_error($assigned)) throw new RuntimeException($assigned->get_error_message());
        }
        if ($topic) {
            $assigned = wp_set_object_terms($id, [(int) $topic->term_id], 'topic_tax', false);
            if (is_wp_error($assigned)) throw new RuntimeException($assigned->get_error_message());
        }
        if ($image) set_post_thumbnail($id, $image);
        $published = wp_update_post(wp_slash(['ID' => $id, 'post_status' => 'publish', 'post_name' => $revision['wp_slug']]), true);
        if (is_wp_error($published)) throw new RuntimeException($published->get_error_message());
        $saved = get_post($id);
        if (!$saved || $saved->post_status !== 'publish' || $saved->post_name !== $revision['wp_slug']
            || trim(str_replace("\r\n", "\n", $saved->post_content)) !== $content) {
            throw new RuntimeException('The new lesson could not be verified.');
        }
        return $id;
    } catch (Throwable $error) {
        // Undo only what this run created.
        if ($id) wp_delete_post($id, true);
        if ($image) wp_delete_attachment($image, true);
        throw $error;
    }
}
