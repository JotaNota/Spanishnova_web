<?php
// CLI-only bridge. Never exposed as an HTTP importer.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function sn_result($value) {
    echo "SN_UPLOAD_RESULT " . json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . PHP_EOL;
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

function sn_find_post($row) {
    global $wpdb;
    $type = $row['cpt'];
    $matches = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND (post_name = %s OR post_name = %s OR post_title = %s)",
        $type, $row['wp_slug'], $row['base_slug'], $row['title']
    ));
    $matches = array_values(array_unique(array_map('intval', $matches)));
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

foreach ($input['posts'] as $row) {
    $base = $row['base_slug'];
    try {
        if (!in_array($row['cpt'], ['grammar', 'vocabulary'], true) || !post_type_exists($row['cpt'])
            || trim($row['title']) === '' || trim($row['content']) === '') {
            throw new RuntimeException("Invalid content or missing CPT.");
        }
        $post = sn_find_post($row);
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
                       'modified_gmt' => $post->post_modified_gmt, 'action' => 'unchanged']);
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
        if (!$saved || $saved->post_status !== 'draft' || trim($saved->post_content) !== trim($row['content'])) {
            throw new RuntimeException("Saved post could not be verified; inspect ID " . $id);
        }
        sn_result(['base_slug' => $base, 'id' => $id, 'slug' => $saved->post_name,
                   'modified_gmt' => $saved->post_modified_gmt, 'action' => $post ? 'updated' : 'created']);
    } catch (Throwable $e) {
        sn_result(['base_slug' => $base, 'error' => $e->getMessage()]);
    }
}
