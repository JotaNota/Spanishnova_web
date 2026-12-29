<?php
// CLI-only bridge. Never exposed as an HTTP importer.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function sn_result($value) {
    echo PHP_EOL . "SN_UPLOAD_RESULT " . json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . PHP_EOL;
}

$input = json_decode(file_get_contents('php://stdin'), true, 512, JSON_THROW_ON_ERROR);
$root = realpath($argv[1] ?? '');
if (!$root || basename($root) !== 'public' || basename(dirname($root)) !== 'app' || !is_file($root . '/wp-config.php')) {
    fwrite(STDERR, "Invalid LocalWP root.\n");
    exit(1);
}
$domain = (string) ($input['domain'] ?? '');
if (!preg_match('/^[a-zA-Z0-9.-]+(?::[0-9]+)?$/D', $domain)) {
    fwrite(STDERR, "Invalid registered LocalWP domain.\n");
    exit(1);
}
$_SERVER['HTTP_HOST'] = $domain;
$_SERVER['SERVER_NAME'] = $domain;
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
define('WP_USE_THEMES', false);
chdir($root);
require $root . '/wp-load.php';
global $wpdb;
// The registered site's database port must match the WordPress connection.
$host = (string) DB_HOST;
$port = (int) ($input['port'] ?? 0);
if (!preg_match('/^(?:localhost|127\.0\.0\.1)(?::([0-9]+))?$/D', $host, $m)
    || ($m[1] ?? (string) ini_get('mysqli.default_port')) !== (string) $port
    || (int) $wpdb->get_var('SELECT @@port') !== $port) {
    fwrite(STDERR, "Upload blocked: database does not match registered LocalWP port.\n");
    exit(1);
}
$actual_domain = wp_parse_url(get_option('siteurl'), PHP_URL_HOST);
if (strtolower((string) $actual_domain) !== strtolower(explode(':', $domain)[0])) {
    fwrite(STDERR, "Upload blocked: WordPress URL does not match registered LocalWP domain.\n");
    exit(1);
}
$admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID', 'orderby' => 'ID', 'order' => 'ASC']);
if (!$admins) {
    fwrite(STDERR, "No local WordPress administrator found.\n");
    exit(1);
}
wp_set_current_user((int) $admins[0]);

/* Read-only title inventory for editorial normalization. No content or metadata writes. */
if (!empty($input['export_titles'])) {
    try {
        $types = ['grammar','vocabulary','practice','readings','conversations','resource'];
        $placeholders = implode(',', array_fill(0, count($types), '%s'));
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT ID AS post_id, post_type AS cpt, post_name AS slug, post_title AS current_title
             FROM {$wpdb->posts}
             WHERE post_status = 'publish' AND post_type IN ($placeholders)
             ORDER BY post_type, post_name, ID",
            $types
        ), ARRAY_A);
        if (!is_array($rows)) throw new RuntimeException('Unable to read published titles.');
        sn_result(['titles' => $rows]);
        exit(0);
    } catch (Throwable $error) {
        sn_result(['error' => $error->getMessage()]);
        exit(1);
    }
}

function sn_find_post($row, $ignored_ids = []) {
    global $wpdb;
    $type = $row['cpt'];
    $matches = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND (post_name = %s OR post_name = %s OR post_title = %s)",
        $type, $row['wp_slug'], $row['base_slug'], $row['title']
    ));
    $matches = array_values(array_diff(array_unique(array_map('intval', $matches)), $ignored_ids));
    $id = (int) $row['wp_post_id'];
    if ($id) {
        $post = get_post($id);
        if (!$post || $post->post_type !== $type ||
            !in_array($post->post_name, [$row['wp_slug'], $row['base_slug']], true)) {
            throw new RuntimeException("Recorded WordPress ID does not match the expected post.");
        }
        if (array_diff($matches, [$id])) {
            throw new RuntimeException("Multiple possible WordPress posts.");
        }
        return $post;
    }
    if (count($matches) > 1) {
        throw new RuntimeException("Multiple possible WordPress posts.");
    }
    return $matches ? get_post($matches[0]) : null;
}

function sn_terms($row) {
    $result = [];
    foreach ($row['tax'] as $taxonomy => $names) {
        if (!$names) continue;
        $taxonomy = $taxonomy === 'post_tags' ? 'post_tag' : $taxonomy;
        if (!is_object_in_taxonomy($row['cpt'], $taxonomy)) {
            throw new RuntimeException("Taxonomy not registered for CPT: " . $taxonomy);
        }
        foreach ($names as $name) {
            $term = get_term_by('slug', sanitize_title($name), $taxonomy);
            if (!$term) $term = get_term_by('name', $name, $taxonomy);
            if (!$term && $taxonomy !== 'post_tag') {
                throw new RuntimeException("Unknown taxonomy term: " . $taxonomy . "/" . $name);
            }
            $result[$taxonomy][] = $term ? (int) $term->term_id : $name;
        }
    }
    return $result;
}

function sn_backup($post, $dir) {
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
        throw new RuntimeException("Cannot create local draft backup directory.");
    }
    $terms = [];
    foreach (get_object_taxonomies($post->post_type) as $tax) {
        $ids = wp_get_object_terms($post->ID, $tax, ['fields' => 'ids']);
        if (is_wp_error($ids)) throw new RuntimeException($ids->get_error_message());
        $terms[$tax] = $ids;
    }
    $path = $dir . '/post-' . $post->ID . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.json';
    $data = json_encode(['post' => $post, 'terms' => $terms, 'meta' => get_post_meta($post->ID)],
                        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    if (file_put_contents($path, $data, LOCK_EX) === false) {
        throw new RuntimeException("Cannot save existing draft backup.");
    }
}

/* Scoped correction of the final Questions section in the existing greetings lesson. */
if (!empty($input['remove_greetings_questions'])) {
    try {
        $row = ['cpt' => 'vocabulary', 'wp_slug' => 'a1-vocabulary-greetings-and-introductions',
                'base_slug' => 'greetings-and-introductions', 'wp_post_id' => '8743',
                'title' => 'Greetings and introductions'];
        $post = sn_find_post($row);
        if (!$post || $post->post_name !== $row['wp_slug'] || $post->post_status !== 'publish'
            || !current_user_can('edit_post', $post->ID)) {
            throw new RuntimeException('Expected published greetings lesson not found.');
        }
        require_once __DIR__ . '/greetings_questions.php';
        $updated = sn_remove_greetings_questions($post->post_content);
        if ($updated === $post->post_content) {
            sn_result(['base_slug' => $row['base_slug'], 'action' => 'already-correct', 'id' => $post->ID]);
            exit(0);
        }
        sn_backup($post, $input['backup_dir']);
        clean_post_cache($post->ID);
        $fresh = get_post($post->ID);
        if (!$fresh || $fresh->post_content !== $post->post_content
            || $fresh->post_status !== $post->post_status || $fresh->post_name !== $post->post_name) {
            throw new RuntimeException('Post changed after preflight; left unchanged.');
        }
        $result = wp_update_post(wp_slash(['ID' => $post->ID, 'post_content' => $updated]), true);
        if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
        $saved = get_post($post->ID);
        if (!$saved || $saved->post_content !== $updated || $saved->post_status !== 'publish'
            || $saved->post_name !== $post->post_name || $saved->post_title !== $post->post_title) {
            throw new RuntimeException('Update could not be verified; local backup available.');
        }
        sn_result(['base_slug' => $row['base_slug'], 'action' => 'questions-removed', 'id' => $post->ID]);
        exit(0);
    } catch (Throwable $e) {
        sn_result(['base_slug' => 'greetings-and-introductions', 'error' => $e->getMessage()]);
        exit(1);
    }
}

/* Explicit editorial revision of one existing local lesson; protect local edits. */
if (!empty($input['editorial_revision'])) {
    $revision = $input['editorial_revision'];
    $base = (string) ($revision['base_slug'] ?? '');
    try {
        $type = (string) ($revision['cpt'] ?? '');
        $id = (int) ($revision['wp_post_id'] ?? 0);
        $slug = (string) ($revision['wp_slug'] ?? '');
        if (!$id && !empty($revision['create'])) {
            // A lesson that starts in the repository: the first run creates it, later runs revise it.
            require_once __DIR__ . '/create_lesson.php';
            if (!in_array($type, ['vocabulary', 'grammar', 'practice', 'conversations', 'readings'], true) || $slug === '') {
                throw new RuntimeException('Invalid new lesson.');
            }
            $found = sn_created_lesson($type, $slug);
            if (!$found) {
                sn_result(['base_slug' => $base, 'action' => 'created', 'id' => sn_create_lesson($revision)]);
                exit(0);
            }
            $id = (int) $found->ID;
            $revision['content'] = sn_lesson_with_image((string) ($revision['content'] ?? ''), (int) get_post_thumbnail_id($id));
        }
        $post = $id ? get_post($id) : null;
        if (!$post || !in_array($type, ['vocabulary', 'grammar', 'practice', 'conversations', 'readings'], true)
            || $post->post_type !== $type || $post->post_name !== $slug || $post->post_status !== 'publish'
            || !current_user_can('edit_post', $post->ID)) {
            throw new RuntimeException('Expected published lesson not found.');
        }
        $normalize = static function($body) { return trim(str_replace(["\r\n", "\r"], "\n", $body)); };
        $existing = $normalize($post->post_content);
        $transform = (string) ($revision['transform'] ?? '');
        $new_title = $post->post_title;
        if ($transform === 'adjectives' && $type === 'grammar' && $id === 8625 && $slug === 'adjectives-descriptions') {
            require_once __DIR__ . '/adjectives_revision.php';
            $updated = $normalize(sn_apply_adjectives_revision($post->post_content));
        } elseif ($transform === 'a1-noun-phrases' && $type === 'grammar'
            && ([8621 => 'nouns-definite-articles', 8623 => 'nouns-indefinite-articles',
                 8625 => 'adjectives-descriptions'][$id] ?? '') === $slug) {
            // Explicitly reviewed replacement of these three published A1 lessons.
            $expected_title = (string) ($revision['expected_title'] ?? '');
            $new_title = (string) ($revision['new_title'] ?? $expected_title);
            if ($expected_title === '' || $new_title === ''
                || !in_array($post->post_title, [$expected_title, $new_title], true)) {
                throw new RuntimeException('Local lesson title differs from the approved inventory.');
            }
            $updated = $normalize((string) ($revision['content'] ?? ''));
            if (preg_match('/(?<!-)\b(?:ser|soy|eres|es|somos|sois|son)\b/iu', wp_strip_all_tags($updated))) {
                throw new RuntimeException('A1 noun-phrase lesson contains a form of SER.');
            }
        } elseif ($transform === '') {
            $updated = $normalize((string) ($revision['content'] ?? ''));
            // Optional approved title; the slug, and so the address, never changes.
            if (isset($revision['new_title'])) {
                $new_title = (string) $revision['new_title'];
                if ($new_title === ''
                    || !in_array($post->post_title, [(string) ($revision['expected_title'] ?? ''), $new_title], true)) {
                    throw new RuntimeException('Local lesson title differs from the approved inventory.');
                }
            }
        } else {
            throw new RuntimeException('Unknown or mismatched editorial transform.');
        }
        if ($updated === '') throw new RuntimeException('Empty revision.');
        if ($existing === $updated && $post->post_title === $new_title) {
            sn_result(['base_slug' => $base, 'action' => 'already-correct', 'id' => $id]);
            exit(0);
        }
        if ($transform === '') {
            $approved_hashes = array_merge([(string) ($revision['previous_sha256'] ?? '')],
                (array) ($revision['previous_sha256_alternates'] ?? []));
            require_once __DIR__ . '/lesson_text.php';
            $approved_texts = array_filter(array_merge([(string) ($revision['previous_text_sha256'] ?? '')],
                (array) ($revision['previous_text_sha256_alternates'] ?? [])));
            $same_text = in_array(sn_lesson_text_sha256($existing), $approved_texts, true);
            if (!$same_text && !in_array(hash('sha256', $existing), $approved_hashes, true)) {
                throw new RuntimeException('Local publication differs from the previous repository HTML; no change made.');
            }
        }
        sn_backup($post, $input['backup_dir']);
        clean_post_cache($id);
        $fresh = get_post($id);
        if (!$fresh || $fresh->post_content !== $post->post_content || $fresh->post_status !== 'publish'
            || $fresh->post_name !== $slug || $fresh->post_title !== $post->post_title) {
            throw new RuntimeException('Post changed after preflight; left unchanged.');
        }
        $changes = ['ID' => $id, 'post_content' => $updated];
        if ($new_title !== $post->post_title) $changes['post_title'] = $new_title;
        $result = wp_update_post(wp_slash($changes), true);
        if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
        $saved = get_post($id);
        if (!$saved || $normalize($saved->post_content) !== $updated || $saved->post_status !== 'publish'
            || $saved->post_name !== $slug || $saved->post_title !== $new_title || $saved->post_type !== $type) {
            throw new RuntimeException('Update could not be verified; local backup available.');
        }
        sn_result(['base_slug' => $base, 'action' => 'updated', 'id' => $id]);
        exit(0);
    } catch (Throwable $error) {
        sn_result(['base_slug' => $base, 'error' => $error->getMessage()]);
        exit(1);
    }
}

/* Apply the reviewed title inventory to published LocalWP posts only. */
if (isset($input['title_normalization'])) {
    $rows = $input['title_normalization'];
    $result = ['total' => count($rows), 'planned' => 0, 'unchanged' => 0,
               'updated' => 0, 'blocked' => [], 'backup' => null];
    $plan = [];
    $seen = [];
    $types = ['grammar','vocabulary','practice','readings','conversations','resource'];
    try {
        foreach ($rows as $row) {
            $id = (int) ($row['post_id'] ?? 0);
            $post = $id ? get_post($id) : null;
            if (!$post || isset($seen[$id]) || !in_array($row['cpt'] ?? '', $types, true)
                || $post->post_type !== $row['cpt'] || $post->post_name !== ($row['slug'] ?? '')
                || $post->post_status !== 'publish' || !current_user_can('edit_post', $id)
                || !is_string($row['current_title'] ?? null) || !is_string($row['proposed_title'] ?? null)
                || trim($row['proposed_title']) === '') {
                $result['blocked'][] = ['id' => $id, 'reason' => 'Identity, status, permission or title validation failed.'];
                continue;
            }
            $seen[$id] = true;
            if ($post->post_title === $row['proposed_title']) {
                $result['unchanged']++;
                continue;
            }
            if ($post->post_title !== $row['current_title']) {
                $result['blocked'][] = ['id' => $id, 'reason' => 'Current title differs from exported title.'];
                continue;
            }
            $plan[] = [$post, $row];
        }
        $result['planned'] = count($plan);
        if ($result['blocked'] || empty($input['apply_titles']) || !$plan) {
            sn_result($result);
            exit($result['blocked'] ? 1 : 0);
        }

        // Create a usable reverse manifest before any write.
        $reverse = [];
        foreach ($plan as [$post, $row]) {
            $reverse[] = ['post_id' => (int) $post->ID, 'cpt' => $post->post_type,
                          'slug' => $post->post_name, 'current_title' => $row['proposed_title'],
                          'proposed_title' => $post->post_title];
        }
        $dir = $input['backup_dir'];
        if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
            throw new RuntimeException('Cannot create title backup directory.');
        }
        $path = $dir . '/title-normalization-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.json';
        $data = json_encode($reverse, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if (file_put_contents($path, $data, LOCK_EX) !== strlen($data)) {
            throw new RuntimeException('Cannot save title backup.');
        }
        $result['backup'] = $path;
        foreach ($plan as [$post, $row]) {
            $id = (int) $post->ID;
            clean_post_cache($id);
            $fresh = get_post($id);
            if (!$fresh || $fresh->post_title !== $post->post_title || $fresh->post_content !== $post->post_content
                || $fresh->post_name !== $post->post_name || $fresh->post_status !== 'publish'
                || $fresh->post_type !== $post->post_type) {
                throw new RuntimeException("Post $id changed after preflight; stopped.");
            }
            $saved_id = wp_update_post(wp_slash(['ID' => $id, 'post_title' => $row['proposed_title']]), true);
            if (is_wp_error($saved_id) || (int) $saved_id !== $id) {
                throw new RuntimeException("WordPress update failed for post $id; stopped.");
            }
            $saved = get_post($id);
            if (!$saved || $saved->post_title !== $row['proposed_title'] || $saved->post_content !== $post->post_content
                || $saved->post_name !== $post->post_name || $saved->post_status !== 'publish'
                || $saved->post_type !== $post->post_type) {
                throw new RuntimeException("Post $id could not be verified; stopped.");
            }
            $result['updated']++;
        }
        sn_result($result);
        exit(0);
    } catch (Throwable $error) {
        $result['error'] = $error->getMessage();
        sn_result($result);
        exit(1);
    }
}

/* Title-only review of the named existing lessons; do not alter their identity or content. */
if (!empty($input['study_title_revisions'])) {
    $normalize_title = static function($title) {
        $title = html_entity_decode((string)$title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(str_replace(["–", "—", "“", "”", "’", "\u{FE0F}"], ["-", "-", '"', '"', "'", ""], $title));
    };
    $failed = false;
    foreach ($input['study_title_revisions'] as $row) {
        $slug = (string)($row['wp_slug'] ?? '');
        try {
            $type = (string)($row['cpt'] ?? '');
            $id = (int)($row['wp_post_id'] ?? 0);
            $new_title = trim((string)($row['title'] ?? ''));
            if (!in_array($type, ['grammar', 'vocabulary', 'practice'], true) || !$slug || !$new_title) {
                throw new RuntimeException('Invalid title revision.');
            }
            if ($id) {
                $post = get_post($id);
            } else {
                // The user supplied the exact practice URL; require a unique slug.
                $matches = $wpdb->get_col($wpdb->prepare(
                    "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_name = %s",
                    $type, $slug
                ));
                $post = count($matches) === 1 ? get_post((int)$matches[0]) : null;
            }
            if (!$post || $post->post_type !== $type || $post->post_name !== $slug ||
                $post->post_status !== 'publish' || !current_user_can('edit_post', $post->ID)) {
                throw new RuntimeException('Expected published lesson not found.');
            }
            $id = (int)$post->ID;
            if ($post->post_title === $new_title) {
                sn_result(['base_slug'=>$slug, 'action'=>'already-correct', 'id'=>$id]);
                continue;
            }
            $allowed = array_map($normalize_title, $row['previous_titles'] ?? []);
            if (!in_array($normalize_title($post->post_title), $allowed, true) &&
                !in_array($normalize_title(get_the_title($id)), $allowed, true)) {
                throw new RuntimeException('Current title differs from reviewed title; left unchanged.');
            }
            sn_backup($post, $input['backup_dir']);
            clean_post_cache($id);
            $fresh = get_post($id);
            if (!$fresh || $fresh->post_title !== $post->post_title || $fresh->post_content !== $post->post_content ||
                $fresh->post_name !== $slug || $fresh->post_type !== $type || $fresh->post_status !== 'publish') {
                throw new RuntimeException('Post changed after preflight; left unchanged.');
            }
            $result = wp_update_post(wp_slash(['ID'=>$id, 'post_title'=>$new_title]), true);
            if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
            $saved = get_post($id);
            if (!$saved || $saved->post_title !== $new_title || $saved->post_content !== $post->post_content ||
                $saved->post_name !== $slug || $saved->post_type !== $type || $saved->post_status !== 'publish') {
                throw new RuntimeException('Title update could not be verified; local backup available.');
            }
            sn_result(['base_slug'=>$slug, 'action'=>'title-updated', 'id'=>$id]);
        } catch (Throwable $error) {
            $failed = true;
            sn_result(['base_slug'=>$slug, 'error'=>$error->getMessage()]);
        }
    }
    exit($failed ? 1 : 0);
}

/* Match the level term of the named existing lessons to the curriculum route. No content changes. */
if (!empty($input['level_assignments'])) {
    $failed = false;
    foreach ($input['level_assignments'] as $row) {
        $slug = (string)($row['slug'] ?? '');
        try {
            $type = (string)($row['cpt'] ?? '');
            $level = (string)($row['level'] ?? '');
            if (!in_array($type, ['grammar', 'vocabulary', 'practice', 'readings', 'conversations', 'resource'], true) || !$slug) {
                throw new RuntimeException('Invalid level assignment.');
            }
            $term = get_term_by('slug', $level, 'level_tax');
            if (!$term || is_wp_error($term)) throw new RuntimeException('Level term not found: ' . $level);
            $matches = $wpdb->get_col($wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_name = %s AND post_status = 'publish'",
                $type, $slug
            ));
            $post = count($matches) === 1 ? get_post((int)$matches[0]) : null;
            if (!$post || !current_user_can('edit_post', $post->ID)) {
                throw new RuntimeException('Expected published lesson not found.');
            }
            $id = (int)$post->ID;
            $current = wp_get_object_terms($id, 'level_tax', ['fields' => 'slugs']);
            if (is_wp_error($current)) throw new RuntimeException($current->get_error_message());
            if ($current === [$level]) {
                sn_result(['base_slug' => $slug, 'action' => 'already-correct', 'id' => $id]);
                continue;
            }
            sn_backup($post, $input['backup_dir']);
            $result = wp_set_object_terms($id, [(int)$term->term_id], 'level_tax', false);
            if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
            if (wp_get_object_terms($id, 'level_tax', ['fields' => 'slugs']) !== [$level]) {
                throw new RuntimeException('Level could not be verified; local backup available.');
            }
            sn_result(['base_slug' => $slug, 'action' => 'level-updated: ' . $level, 'id' => $id]);
        } catch (Throwable $error) {
            $failed = true;
            sn_result(['base_slug' => $slug, 'error' => $error->getMessage()]);
        }
    }
    exit($failed ? 1 : 0);
}

/* Explicit publication of the selected local posts. Never create or replace content. */
if (!empty($input['publish_selected'])) {
    $errors = [];
    $selected = [];
    $seen = [];
    foreach ($input['posts'] as $row) {
        $base = $row['base_slug'];
        try {
            if (!in_array($row['cpt'], ['grammar', 'vocabulary', 'practice', 'conversations', 'readings'], true)
                || !post_type_exists($row['cpt'])) {
                throw new RuntimeException("Unexpected post type.");
            }
            $post = sn_find_post($row);
            if (!$post || $post->post_name !== $row['wp_slug']
                || $post->post_title !== $row['title']
                || !in_array($post->post_status, ['draft', 'publish'], true)
                || trim($post->post_content) === '') {
                throw new RuntimeException("Expected draft or published lesson not found.");
            }
            if (isset($seen[$post->ID])) {
                throw new RuntimeException("Duplicate selected post.");
            }
            if (!current_user_can('publish_posts') || !current_user_can('edit_post', $post->ID)) {
                throw new RuntimeException("Insufficient permissions.");
            }
            if (wp_unique_post_slug($post->post_name, $post->ID, 'publish', $post->post_type, $post->post_parent) !== $post->post_name) {
                throw new RuntimeException("Slug would change on publication.");
            }
            $seen[$post->ID] = true;
            $selected[$base] = $post;
        } catch (Throwable $e) {
            $errors[$base] = $e->getMessage();
        }
    }
    if (!$errors) {
        foreach ($selected as $base => $post) {
            if ($post->post_status === 'draft') {
                try {
                    sn_backup($post, $input['backup_dir']);
                } catch (Throwable $e) {
                    $errors[$base] = $e->getMessage();
                }
            }
        }
    }
    if ($errors) {
        foreach ($input['posts'] as $row) {
            $base = $row['base_slug'];
            sn_result(['base_slug' => $base, 'error' => $errors[$base] ?? 'Publication preflight failed; no posts changed.']);
        }
        exit(1);
    }
    $failed = false;
    foreach ($selected as $base => $post) {
        try {
            $fresh = get_post($post->ID);
            if (!$fresh || $fresh->post_type !== $post->post_type || $fresh->post_name !== $post->post_name
                || $fresh->post_status !== $post->post_status || $fresh->post_modified_gmt !== $post->post_modified_gmt) {
                throw new RuntimeException("Post changed after preflight; left unchanged.");
            }
            $action = 'already-published';
            if ($fresh->post_status === 'draft') {
                wp_publish_post($fresh->ID);
                $action = 'published';
            }
            $saved = get_post($post->ID);
            if (!$saved || $saved->post_status !== 'publish' || $saved->post_name !== $post->post_name
                || $saved->post_content !== $post->post_content) {
                throw new RuntimeException("Publication could not be verified for ID " . $post->ID);
            }
            sn_result(['base_slug' => $base, 'action' => $action, 'id' => $post->ID, 'slug' => $saved->post_name, 'modified_gmt' => $saved->post_modified_gmt, 'wp_status' => 'publish']);
        } catch (Throwable $e) {
            $failed = true;
            sn_result(['base_slug' => $base, 'error' => $e->getMessage()]);
        }
    }
    exit($failed ? 1 : 0);
}

/* Reconcile the explicitly selected Starter batch: plan all writes before changing posts. */
$existing = [];
$duplicate_actions = [];
$reconcile = !empty($input['reconcile_starter']);
$create_missing = !empty($input['create_missing_only']);
$preflight = $reconcile || $create_missing;
if ($preflight) {
    $errors = [];
    $selected = [];
    $seen_post_ids = [];
    $seen_slugs = [];
    foreach ($input['posts'] as $row) {
        $base = $row['base_slug'];
        try {
            if (($reconcile && $row['cpt'] !== 'vocabulary') ||
                !in_array($row['cpt'], ['grammar', 'vocabulary', 'practice', 'conversations', 'readings'], true) || !post_type_exists($row['cpt'])
                || trim($row['title']) === '' || trim($row['content']) === '') {
                throw new RuntimeException("Invalid content or missing CPT.");
            }
            if (isset($seen_slugs[$row['wp_slug']])) {
                throw new RuntimeException("Duplicate requested WordPress slug.");
            }
            $seen_slugs[$row['wp_slug']] = true;
            // These two draft IDs were created by the first Starter import; never ignore other matches.
            $duplicate_id = $reconcile ? (int) ($input['duplicate_drafts'][$base] ?? 0) : 0;
            $ignored = [];
            if ($duplicate_id) {
                $canonical = get_post((int) $row['wp_post_id']);
                $duplicate = get_post($duplicate_id);
                if (!$canonical || $canonical->post_type !== 'vocabulary'
                    || $canonical->post_status !== 'publish' || $canonical->post_name !== $row['wp_slug']) {
                    throw new RuntimeException("Cannot verify the canonical published post.");
                }
                if ($duplicate && $duplicate->post_type === 'vocabulary'
                    && $duplicate->post_status === 'trash'
                    && in_array($duplicate->post_name, [$base, $base . '__trashed'], true)) {
                    $ignored[] = $duplicate_id;
                }
                if ($duplicate && $duplicate->post_type === 'vocabulary'
                    && $duplicate->post_status === 'draft' && $duplicate->post_name === $base
                    && $duplicate->ID !== $canonical->ID) {
                    $ignored[] = $duplicate_id;
                    if ($duplicate->post_title === $row['title']
                        && trim($duplicate->post_content) === trim($row['content'])
                        && defined('EMPTY_TRASH_DAYS') && EMPTY_TRASH_DAYS > 0) {
                        $duplicate_actions[$base] = $duplicate;
                    } else {
                        $duplicate_actions[$base] = "Duplicate draft protected (edited or trash disabled).";
                    }
                }
            }
            $post = sn_find_post($row, $ignored);
            if ($post) {
                if (!in_array($post->post_name, [$row['wp_slug'], $base], true)
                    || !in_array($post->post_status, ['draft', 'publish'], true)) {
                    throw new RuntimeException("Existing post has an unexpected slug or status; left unchanged.");
                }
                if (isset($seen_post_ids[$post->ID])) {
                    throw new RuntimeException("Multiple roadmap entries resolve to the same WordPress post.");
                }
                $seen_post_ids[$post->ID] = true;
                $existing[$base] = $post;
            } else {
                if (!in_array($row['status'], ['planned', 'not-created'], true)) {
                    throw new RuntimeException("Recorded post not found; no duplicate created.");
                }
                sn_terms($row); // Validate taxonomies before any insert.
            }
            $selected[$base] = $row;
        } catch (Throwable $e) {
            $errors[$base] = $e->getMessage();
        }
    }
    if ($errors) {
        foreach ($input['posts'] as $row) {
            $base = $row['base_slug'];
            sn_result(['base_slug' => $base, 'error' => $errors[$base] ?? 'Batch preflight failed; no changes made.']);
        }
        exit(1);
    }
}

foreach ($input['posts'] as $row) {
    $base = $row['base_slug'];
    try {
        if (!in_array($row['cpt'], $create_missing ? ['grammar', 'vocabulary', 'practice', 'conversations', 'readings'] : ['grammar', 'vocabulary'], true) || !post_type_exists($row['cpt'])
            || trim($row['title']) === '' || trim($row['content']) === '') {
            throw new RuntimeException("Invalid content or missing CPT.");
        }
        if ($preflight && isset($existing[$base])) {
            $post = $existing[$base];
            $cleanup = '';
            if (isset($duplicate_actions[$base])) {
                $duplicate = $duplicate_actions[$base];
                if (is_string($duplicate)) {
                    $cleanup = $duplicate;
                } else {
                    $fresh = get_post($duplicate->ID);
                    if (defined('EMPTY_TRASH_DAYS') && EMPTY_TRASH_DAYS > 0
                        && $fresh && $fresh->post_status === 'draft' && $fresh->post_name === $base
                        && $fresh->post_title === $row['title']
                        && trim($fresh->post_content) === trim($row['content'])) {
                        sn_backup($fresh, $input['backup_dir']);
                        $trashed = wp_trash_post($fresh->ID);
                        $cleanup = $trashed && get_post_status($fresh->ID) === 'trash'
                            ? 'Duplicate draft ' . $fresh->ID . ' moved to trash.'
                            : 'Duplicate draft could not be trashed; retained.';
                    } else {
                        $cleanup = 'Duplicate draft changed after preflight; retained.';
                    }
                }
            }
            sn_result(['base_slug' => $base, 'id' => $post->ID, 'slug' => $post->post_name,
                       'modified_gmt' => $post->post_modified_gmt, 'wp_status' => $post->post_status,
                       'action' => 'existing', 'cleanup' => $cleanup]);
            continue;
        }
        $post = sn_find_post($row);
        if ($preflight && $post) {
            throw new RuntimeException("Post appeared after preflight; left unchanged.");
        }
        if ($post && $post->post_status !== 'draft') {
            throw new RuntimeException("Existing post is not a draft; left unchanged.");
        }
        if (!$post && $row['status'] === 'draft') {
            throw new RuntimeException("Recorded draft not found; no duplicate created.");
        }
        $unchanged = $post && trim($post->post_content) === trim($row['content']) && $post->post_title === $row['title'];
        if ($post && !$unchanged) {
            if (empty($input['replace_drafts']) || !$row['wp_post_id'] || $row['status'] !== 'draft') {
                throw new RuntimeException("Existing draft is protected; explicit recorded draft replacement required.");
            }
            $baseline = $row['last_upload'] ?: $row['last_seen'];
            if (!$baseline || strtotime($baseline . (preg_match('/Z$|[+-]\d\d:\d\d$/', $baseline) ? '' : ' UTC')) === false
                || strtotime($post->post_modified_gmt . ' UTC') > strtotime($baseline . (preg_match('/Z$|[+-]\d\d:\d\d$/', $baseline) ? '' : ' UTC'))) {
                throw new RuntimeException("Draft has unverified or newer WordPress edits; left unchanged.");
            }
        }
        $terms = sn_terms($row);
        if ($unchanged) {
            sn_result(['base_slug' => $base, 'id' => $post->ID, 'slug' => $post->post_name,
                       'modified_gmt' => $post->post_modified_gmt, 'action' => 'unchanged-identical']);
            continue;
        }
        if ($post) sn_backup($post, $input['backup_dir']);
        $fields = [
            'post_type' => $row['cpt'], 'post_status' => 'draft',
            'post_title' => $row['title'], 'post_content' => $row['content'],
            'post_name' => $post ? $post->post_name : $row['wp_slug'],
        ];
        if ($post) $fields['ID'] = $post->ID;
        else $fields['post_author'] = get_current_user_id();
        $id = wp_insert_post(wp_slash($fields), true);
        if (is_wp_error($id) || !$id) {
            throw new RuntimeException(is_wp_error($id) ? $id->get_error_message() : "WordPress insert failed.");
        }
        foreach ($terms as $taxonomy => $values) {
            $ids = [];
            foreach ($values as $value) {
                if (is_int($value)) { $ids[] = $value; continue; }
                $tag = term_exists($value, $taxonomy);
                if (!$tag) $tag = wp_insert_term($value, $taxonomy);
                if (is_wp_error($tag)) throw new RuntimeException($tag->get_error_message());
                $ids[] = (int) (is_array($tag) ? $tag['term_id'] : $tag);
            }
            $assigned = wp_set_object_terms($id, $ids, $taxonomy, false);
            if (is_wp_error($assigned)) throw new RuntimeException($assigned->get_error_message());
        }
        foreach (['route_block', 'route_step'] as $meta) {
            if ($row[$meta] !== '') update_post_meta($id, $meta, $row[$meta]);
        }
        $saved = get_post($id);
        if (!$saved || $saved->post_status !== 'draft' || $saved->post_name !== $row['wp_slug'] || trim($saved->post_content) !== trim($row['content'])) {
            throw new RuntimeException("Saved post could not be verified; inspect ID " . $id);
        }
        sn_result(['base_slug' => $base, 'id' => $id, 'slug' => $saved->post_name,
                   'modified_gmt' => $saved->post_modified_gmt, 'action' => $post ? 'updated' : 'created']);
    } catch (Throwable $e) {
        sn_result(['base_slug' => $base, 'error' => $e->getMessage()]);
    }
}
