<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Tools > Publicar SpanishNova: moves the theme and the lessons from one
 * SpanishNova site to another (LocalWP to production) without a full import.
 *
 * Lessons are matched by content type and slug, and updated in place, so the
 * destination keeps its post IDs: saved progress and comments depend on them.
 * Users, comments, subscribers, settings and plugins are never read or written,
 * and nothing is deleted from the destination.
 */

const SN_PUBLISH_FORMAT = 'spanishnova-lessons';
const SN_PUBLISH_SECONDS = 15;

function sn_publish_types() {
    return array_merge(spanishnova_lesson_types(), ['page']);
}

function sn_publish_taxonomies() {
    return ['level_tax', 'grammar_tax', 'topic_tax', 'route_tax', 'post_tag'];
}

/** Lesson fields that travel. Any other post meta stays as it is at the destination. */
function sn_publish_meta_keys() {
    return [
        '_sn_lesson_duration', '_sn_lesson_video_url', '_sn_lesson_pdf_url', '_sn_lesson_audio_url',
        '_sn_lesson_slides_url', '_sn_flashcard_word', '_sn_flashcard_meaning',
        '_spanishnova_duration', '_spanishnova_video_url', '_spanishnova_pdf_url',
        '_spanishnova_audio_url', '_spanishnova_slides_url',
        'route_block', 'route_step', 'level_module', 'level_order', 'level_global_order',
        'level_roadmap_source', '_wp_page_template',
    ];
}

/** Fields that hold a post ID. IDs differ between sites, so they travel as type and slug. */
function sn_publish_reference_keys() {
    return ['_sn_next_lesson_id', '_sn_lesson_practice_id'];
}

/* ---------- Theme file ---------- */

/** Only what the site needs to run. Credentials, git data, backups and scripts are never listed. */
function sn_publish_theme_files($root) {
    $root = rtrim(str_replace('\\', '/', $root), '/');
    $files = [];
    foreach (glob($root . '/*.php') ?: [] as $path) $files[] = basename($path);
    foreach (['style.css', 'screenshot.png', 'screenshot.jpg'] as $name) {
        if (is_file($root . '/' . $name)) $files[] = $name;
    }
    $folders = [
        'assets' => null,
        'inc' => null,
        'template-parts' => null,
        'content/wordpress-pages' => null,
        'docs/content-system/route-plan' => 'csv',
        'docs/content-system/roadmaps' => 'csv',
    ];
    foreach ($folders as $folder => $extension) {
        if (!is_dir($root . '/' . $folder)) continue;
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root . '/' . $folder, FilesystemIterator::SKIP_DOTS));
        foreach ($entries as $entry) {
            $relative = substr(str_replace('\\', '/', $entry->getPathname()), strlen($root) + 1);
            if (!$entry->isFile() || preg_match('#(^|/)\.#', $relative)) continue;
            if ($extension && strtolower($entry->getExtension()) !== $extension) continue;
            $files[] = $relative;
        }
    }
    sort($files);
    return $files;
}

/* ---------- Lessons file ---------- */

function sn_publish_reference($id) {
    $post = $id ? get_post($id) : null;
    if (!$post || $post->post_status !== 'publish') return null;
    return ['type' => $post->post_type, 'slug' => $post->post_name];
}

/** One lesson as plain data, independent from the IDs of this site. */
function sn_publish_item($post) {
    $item = [
        'type' => $post->post_type,
        'slug' => $post->post_name,
        'old_slugs' => array_values(array_unique(array_filter((array) get_post_meta($post->ID, '_wp_old_slug')))),
        'title' => $post->post_title,
        'content' => $post->post_content,
        'excerpt' => $post->post_excerpt,
        'date' => $post->post_date,
        'date_gmt' => $post->post_date_gmt,
        'menu_order' => (int) $post->menu_order,
        'terms' => [],
        'meta' => [],
        'references' => [],
        'image' => null,
    ];
    foreach (sn_publish_taxonomies() as $taxonomy) {
        if (!is_object_in_taxonomy($post->post_type, $taxonomy)) continue;
        $terms = get_the_terms($post, $taxonomy);
        $item['terms'][$taxonomy] = [];
        foreach (is_array($terms) ? $terms : [] as $term) {
            $parent = $term->parent ? get_term($term->parent, $taxonomy) : null;
            $item['terms'][$taxonomy][] = [
                'slug' => $term->slug,
                'name' => $term->name,
                'parent' => $parent && !is_wp_error($parent) ? ['slug' => $parent->slug, 'name' => $parent->name] : null,
            ];
        }
    }
    foreach (sn_publish_meta_keys() as $key) {
        $value = get_post_meta($post->ID, $key, true);
        if (is_scalar($value) && (string) $value !== '') $item['meta'][$key] = (string) $value;
    }
    foreach (sn_publish_reference_keys() as $key) {
        $value = get_post_meta($post->ID, $key, true);
        if ($value === '' || $value === false) continue;
        if ((int) $value === 0) $item['references'][$key] = 0;
        elseif ($reference = sn_publish_reference((int) $value)) $item['references'][$key] = $reference;
    }
    $image = get_post_thumbnail_id($post);
    $file = $image ? get_post_meta($image, '_wp_attached_file', true) : '';
    if ($file) {
        $item['image'] = [
            'file' => $file,
            'title' => get_the_title($image),
            'alt' => (string) get_post_meta($image, '_wp_attachment_image_alt', true),
        ];
    }
    return $item;
}

function sn_publish_posts($types) {
    return get_posts([
        'post_type' => $types,
        'post_status' => 'publish',
        'has_password' => false,
        'post_parent' => 0,
        'numberposts' => -1,
        'orderby' => 'ID',
        'order' => 'ASC',
    ]);
}

/** Accept only media paths inside uploads; anything else in the file is ignored. */
function sn_publish_media_path($path) {
    $path = str_replace('\\', '/', (string) $path);
    if ($path === '' || $path[0] === '/' || strpos($path, ':') !== false || strpos($path, "\0") !== false) return '';
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part[0] === '.') return '';
    }
    $type = wp_check_filetype(basename($path));
    if (!$type['type'] || !preg_match('#^(image|audio|video)/|^application/pdf$#', $type['type'])) return '';
    return $path;
}

/** Media files used by a lesson, as paths inside uploads. */
function sn_publish_item_media($item) {
    $paths = $item['image'] ? [$item['image']['file']] : [];
    $text = $item['content'] . ' ' . implode(' ', $item['meta']);
    if (preg_match_all('#/wp-content/uploads/([^"\'\s<>()?\#,\\\\]+)#', $text, $matches)) {
        foreach ($matches[1] as $path) $paths[] = rawurldecode($path);
    }
    return array_values(array_unique(array_filter(array_map('sn_publish_media_path', $paths))));
}

/* ---------- Comparison ---------- */

/** Links and images that point to the origin site must point to this one. */
function sn_publish_localize($value, $source) {
    if (is_array($value)) {
        foreach ($value as $key => $entry) $value[$key] = sn_publish_localize($entry, $source);
        return $value;
    }
    if (!is_string($value) || $source === '') return $value;
    $host = preg_replace('#^https?://#', '', untrailingslashit($source));
    $home = untrailingslashit(home_url());
    if ($host === preg_replace('#^https?://#', '', $home)) return $value;
    $end = '(?![A-Za-z0-9.:-])';
    $value = preg_replace_callback('#https?://' . preg_quote($host, '#') . $end . '#i',
        static function () use ($home) { return $home; }, $value);
    return preg_replace_callback('#https?:\\\\/\\\\/' . preg_quote(str_replace('/', '\\/', $host), '#') . $end . '#i',
        static function () use ($home) { return str_replace('/', '\\/', $home); }, $value);
}

function sn_publish_find($type, $slug) {
    if ($slug === '') return null;
    $posts = get_posts([
        'post_type' => $type,
        'name' => $slug,
        'post_parent' => 0,
        'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
        'numberposts' => 2,
    ]);
    return count($posts) === 1 ? $posts[0] : null;
}

function sn_publish_reference_target($reference) {
    $post = sn_publish_find($reference['type'], $reference['slug']);
    return $post && $post->post_status === 'publish' ? $post : null;
}

/** The lesson at the destination; a lesson renamed at the origin is found by its previous slug. */
function sn_publish_target($item, $known_slugs) {
    $post = sn_publish_find($item['type'], $item['slug']);
    if ($post) return $post;
    foreach ($item['old_slugs'] as $slug) {
        if (isset($known_slugs[$item['type'] . '/' . $slug])) continue;
        $post = sn_publish_find($item['type'], $slug);
        if ($post) return $post;
    }
    return null;
}

function sn_publish_text($value) {
    return trim(str_replace("\r\n", "\n", (string) $value));
}

function sn_publish_term_slugs($terms) {
    $slugs = array_column($terms, 'slug');
    sort($slugs);
    return $slugs;
}

/** What would change at the destination, in words. Empty when both lessons are the same. */
function sn_publish_changes($item, $post) {
    $here = sn_publish_item($post);
    $changes = [];
    if ($post->post_status !== 'publish') $changes[] = 'se publica';
    if (sn_publish_text($item['title']) !== sn_publish_text($here['title'])) $changes[] = 'título';
    if (sn_publish_text($item['content']) !== sn_publish_text($here['content'])
        || sn_publish_text($item['excerpt']) !== sn_publish_text($here['excerpt'])) $changes[] = 'texto';
    if ($item['slug'] !== $here['slug']) $changes[] = 'enlace';
    if ($item['menu_order'] !== $here['menu_order']) $changes[] = 'orden';
    foreach ($item['terms'] as $taxonomy => $terms) {
        if (sn_publish_term_slugs($terms) !== sn_publish_term_slugs($here['terms'][$taxonomy] ?? [])) {
            $changes[] = 'nivel o temas';
            break;
        }
    }
    $details = $item['meta'] != $here['meta'];
    foreach (sn_publish_reference_keys() as $key) {
        $wanted = $item['references'][$key] ?? null;
        // A related lesson that is not here yet cannot be linked, so it is not a pending change.
        if (is_array($wanted) && !sn_publish_reference_target($wanted)) continue;
        if ($wanted !== ($here['references'][$key] ?? null)) $details = true;
    }
    if ($details) $changes[] = 'detalles';
    if (($item['image']['file'] ?? '') !== ($here['image']['file'] ?? '')) $changes[] = 'imagen destacada';
    return $changes;
}

/* ---------- Reading the uploaded file ---------- */

function sn_publish_clean_reference($value) {
    if ($value === 0) return 0;
    if (!is_array($value) || !in_array($value['type'] ?? '', sn_publish_types(), true)) return null;
    $slug = is_string($value['slug'] ?? null) ? sanitize_title($value['slug']) : '';
    return $slug === '' ? null : ['type' => $value['type'], 'slug' => $slug];
}

/** Keep only the known fields, with the expected types. */
function sn_publish_clean_item($raw) {
    if (!is_array($raw) || !in_array($raw['type'] ?? '', sn_publish_types(), true)) return null;
    foreach (['slug', 'title', 'content', 'excerpt', 'date', 'date_gmt'] as $key) {
        if (!is_string($raw[$key] ?? null)) return null;
    }
    $slug = sanitize_title($raw['slug']);
    if ($slug === '') return null;
    $item = [
        'type' => $raw['type'], 'slug' => $slug, 'old_slugs' => [],
        'title' => $raw['title'], 'content' => $raw['content'], 'excerpt' => $raw['excerpt'],
        'date' => $raw['date'], 'date_gmt' => $raw['date_gmt'],
        'menu_order' => (int) ($raw['menu_order'] ?? 0),
        'terms' => [], 'meta' => [], 'references' => [], 'image' => null,
    ];
    foreach ((array) ($raw['old_slugs'] ?? []) as $old) {
        if (is_string($old) && sanitize_title($old) !== '') $item['old_slugs'][] = sanitize_title($old);
    }
    foreach (sn_publish_taxonomies() as $taxonomy) {
        if (!is_array($raw['terms'][$taxonomy] ?? null)) continue;
        $item['terms'][$taxonomy] = [];
        foreach ($raw['terms'][$taxonomy] as $term) {
            if (!is_string($term['slug'] ?? null) || !is_string($term['name'] ?? null)) continue;
            $parent = $term['parent'] ?? null;
            $item['terms'][$taxonomy][] = [
                'slug' => $term['slug'], 'name' => $term['name'],
                'parent' => is_string($parent['slug'] ?? null) && is_string($parent['name'] ?? null)
                    ? ['slug' => $parent['slug'], 'name' => $parent['name']] : null,
            ];
        }
    }
    foreach (sn_publish_meta_keys() as $key) {
        if (is_string($raw['meta'][$key] ?? null)) $item['meta'][$key] = $raw['meta'][$key];
    }
    foreach (sn_publish_reference_keys() as $key) {
        $reference = sn_publish_clean_reference($raw['references'][$key] ?? null);
        if ($reference !== null) $item['references'][$key] = $reference;
    }
    $file = is_string($raw['image']['file'] ?? null) ? sn_publish_media_path($raw['image']['file']) : '';
    if ($file) {
        $item['image'] = [
            'file' => $file,
            'title' => (string) ($raw['image']['title'] ?? ''),
            'alt' => (string) ($raw['image']['alt'] ?? ''),
        ];
    }
    return $item;
}

/** @return array{source:string,created:string,items:array}|WP_Error */
function sn_publish_read($path) {
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return new WP_Error('sn_publish', 'No se pudo abrir el archivo. Sube el .zip tal como se descargó.');
    $json = $zip->getFromName('lessons.json');
    $is_theme = $json === false && $zip->locateName('style.css', ZipArchive::FL_NODIR) !== false;
    $zip->close();
    if ($is_theme) return new WP_Error('sn_publish', 'Ese es el archivo del diseño. Se sube en Apariencia > Temas > Añadir tema > Subir tema.');
    $data = $json === false ? null : json_decode($json, true);
    if (!is_array($data) || ($data['format'] ?? '') !== SN_PUBLISH_FORMAT || ($data['version'] ?? 0) !== 1 || !is_array($data['items'] ?? null)) {
        return new WP_Error('sn_publish', 'Este archivo no es de lecciones de SpanishNova.');
    }
    $source = is_string($data['source'] ?? null) ? $data['source'] : '';
    $items = [];
    foreach ($data['items'] as $raw) {
        $item = sn_publish_clean_item($raw);
        if ($item) $items[$item['type'] . '/' . $item['slug']] = sn_publish_localize($item, $source);
    }
    if (!$items) return new WP_Error('sn_publish', 'El archivo no trae ninguna lección.');
    return ['source' => $source, 'created' => (string) ($data['created'] ?? ''), 'items' => $items];
}

/* ---------- Writing ---------- */

function sn_publish_term_id($taxonomy, $term, $parent_id = 0) {
    $found = get_term_by('slug', $term['slug'], $taxonomy);
    if ($found) return (int) $found->term_id;
    if (!empty($term['parent'])) {
        $parent_id = sn_publish_term_id($taxonomy, $term['parent'] + ['parent' => null]);
        if (is_wp_error($parent_id)) return $parent_id;
    }
    $created = wp_insert_term(wp_slash($term['name']), $taxonomy, ['slug' => $term['slug'], 'parent' => $parent_id]);
    return is_wp_error($created) ? $created : (int) $created['term_id'];
}

/** Copy the media the lesson uses. Files already here are left alone. */
function sn_publish_copy_media($zip, $item) {
    $uploads = wp_upload_dir(null, false);
    $missing = [];
    foreach (sn_publish_item_media($item) as $path) {
        $target = $uploads['basedir'] . '/' . $path;
        if (is_file($target)) continue;
        $data = $zip->getFromName('uploads/' . $path);
        if ($data === false || !wp_mkdir_p(dirname($target)) || file_put_contents($target, $data) === false) $missing[] = $path;
    }
    return $missing;
}

function sn_publish_set_image($post_id, $image) {
    if (!$image) {
        delete_post_thumbnail($post_id);
        return true;
    }
    $found = get_posts([
        'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids',
        'meta_key' => '_wp_attached_file', 'meta_value' => $image['file'],
    ]);
    $id = $found ? (int) $found[0] : 0;
    if (!$id) {
        $path = wp_upload_dir(null, false)['basedir'] . '/' . $image['file'];
        if (!is_file($path)) return false;
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $id = wp_insert_attachment(wp_slash([
            'post_title' => $image['title'],
            'post_mime_type' => wp_check_filetype(basename($path))['type'],
            'post_status' => 'inherit',
        ]), $path);
        if (!$id || is_wp_error($id)) return false;
        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $path));
        if ($image['alt'] !== '') update_post_meta($id, '_wp_attachment_image_alt', wp_slash($image['alt']));
    }
    // set_post_thumbnail() returns false when the same image was already set.
    set_post_thumbnail($post_id, $id);
    return (int) get_post_thumbnail_id($post_id) === $id;
}

/** Create or update one lesson. Related lessons are linked later, once all of them exist. */
function sn_publish_apply($item, $post, $zip) {
    $fields = [
        'post_type' => $item['type'],
        'post_name' => $item['slug'],
        'post_title' => $item['title'],
        'post_content' => $item['content'],
        'post_excerpt' => $item['excerpt'],
        'post_status' => 'publish',
        'menu_order' => $item['menu_order'],
    ];
    $missing = sn_publish_copy_media($zip, $item);
    if ($post) {
        $id = wp_update_post(wp_slash(['ID' => $post->ID] + $fields), true);
    } else {
        $fields += ['post_date' => $item['date'], 'post_date_gmt' => $item['date_gmt'], 'post_author' => get_current_user_id()];
        $id = wp_insert_post(wp_slash($fields), true);
    }
    if (is_wp_error($id)) return $id;

    foreach ($item['terms'] as $taxonomy => $terms) {
        $ids = [];
        foreach ($terms as $term) {
            $term_id = sn_publish_term_id($taxonomy, $term);
            if (is_wp_error($term_id)) return $term_id;
            $ids[] = $term_id;
        }
        $result = wp_set_object_terms($id, $ids, $taxonomy, false);
        if (is_wp_error($result)) return $result;
    }
    foreach (sn_publish_meta_keys() as $key) {
        if (isset($item['meta'][$key])) update_post_meta($id, $key, wp_slash($item['meta'][$key]));
        else delete_post_meta($id, $key);
    }
    if (!sn_publish_set_image($id, $item['image'])) $missing[] = $item['image']['file'];
    if ($missing) return new WP_Error('sn_publish', 'se guardó, pero faltan archivos: ' . implode(', ', array_unique($missing)));
    return $id;
}

function sn_publish_link_references($item) {
    $post = sn_publish_find($item['type'], $item['slug']);
    if (!$post) return;
    foreach (sn_publish_reference_keys() as $key) {
        $wanted = $item['references'][$key] ?? null;
        if ($wanted === null) delete_post_meta($post->ID, $key);
        elseif ($wanted === 0) update_post_meta($post->ID, $key, 0);
        elseif ($target = sn_publish_reference_target($wanted)) update_post_meta($post->ID, $key, $target->ID);
    }
}

/* ---------- Admin screen ---------- */

add_action('admin_menu', function () {
    add_management_page('Publicar SpanishNova', 'Publicar SpanishNova', 'manage_options', 'sn-publish', 'sn_publish_screen');
});

function sn_publish_check($action) {
    if (!current_user_can('manage_options') || !current_user_can('unfiltered_html')) {
        wp_die('Tu usuario no tiene permiso para publicar lecciones.', '', ['response' => 403]);
    }
    check_admin_referer($action);
    if (!class_exists('ZipArchive')) wp_die('Este servidor no tiene activada la extensión "zip" de PHP.');
}

function sn_publish_back($notice = null) {
    if ($notice) update_user_meta(get_current_user_id(), '_sn_publish_notice', wp_slash($notice));
    wp_safe_redirect(admin_url('tools.php?page=sn-publish'));
    exit;
}

/** Path of the uploaded file waiting for review, or an empty string. */
function sn_publish_pending() {
    $path = get_user_meta(get_current_user_id(), '_sn_publish_file', true);
    return is_string($path) && $path !== '' && is_file($path) ? $path : '';
}

function sn_publish_discard() {
    $path = sn_publish_pending();
    if ($path) wp_delete_file($path);
    delete_user_meta(get_current_user_id(), '_sn_publish_file');
}

function sn_publish_send_zip($path, $name) {
    while (ob_get_level()) ob_end_clean();
    nocache_headers();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    wp_delete_file($path);
    exit;
}

function sn_publish_new_zip() {
    $path = wp_tempnam('sn-publish');
    $zip = new ZipArchive();
    if (!$path || $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) wp_die('No se pudo crear el archivo.');
    return [$zip, $path];
}

add_action('admin_post_sn_publish_theme', function () {
    sn_publish_check('sn_publish_theme');
    [$zip, $path] = sn_publish_new_zip();
    $root = get_template_directory();
    foreach (sn_publish_theme_files($root) as $file) $zip->addFile($root . '/' . $file, get_template() . '/' . $file);
    if (!$zip->close()) wp_die('No se pudo crear el archivo del diseño.');
    sn_publish_send_zip($path, 'spanishnova-diseno-' . wp_date('Y-m-d-Hi') . '.zip');
});

add_action('admin_post_sn_publish_lessons', function () {
    sn_publish_check('sn_publish_lessons');
    [$zip, $path] = sn_publish_new_zip();
    $items = array_map('sn_publish_item', sn_publish_posts(sn_publish_types()));
    $json = wp_json_encode([
        'format' => SN_PUBLISH_FORMAT, 'version' => 1,
        'source' => home_url(), 'created' => wp_date('d/m/Y H:i'), 'items' => $items,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!$json) wp_die('No se pudieron leer las lecciones.');
    $zip->addFromString('lessons.json', $json);
    $base = wp_upload_dir(null, false)['basedir'];
    $media = $items ? array_unique(array_merge(...array_map('sn_publish_item_media', $items))) : [];
    foreach ($media as $file) {
        if (is_file($base . '/' . $file)) $zip->addFile($base . '/' . $file, 'uploads/' . $file);
    }
    if (!$zip->close()) wp_die('No se pudo crear el archivo de lecciones.');
    sn_publish_send_zip($path, 'spanishnova-lecciones-' . wp_date('Y-m-d-Hi') . '.zip');
});

add_action('admin_post_sn_publish_upload', function () {
    sn_publish_check('sn_publish_upload');
    $file = $_FILES['sn_file'] ?? null;
    if (!$file || !is_string($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        sn_publish_back('No llegó ningún archivo. El máximo de este servidor es ' . size_format(wp_max_upload_size()) . '.');
    }
    $package = sn_publish_read($file['tmp_name']);
    if (is_wp_error($package)) sn_publish_back($package->get_error_message());
    sn_publish_discard();
    $path = wp_tempnam('sn-publish');
    if (!$path || !move_uploaded_file($file['tmp_name'], $path)) sn_publish_back('No se pudo guardar el archivo en este servidor.');
    update_user_meta(get_current_user_id(), '_sn_publish_file', wp_slash($path));
    sn_publish_back();
});

add_action('admin_post_sn_publish_discard', function () {
    sn_publish_check('sn_publish_discard');
    sn_publish_discard();
    sn_publish_back('Listo. No se cambió nada más.');
});

add_action('admin_post_sn_publish_apply', function () {
    sn_publish_check('sn_publish_apply');
    $path = sn_publish_pending();
    $package = $path ? sn_publish_read($path) : new WP_Error('sn_publish', 'El archivo ya no está. Súbelo otra vez.');
    if (is_wp_error($package)) sn_publish_back($package->get_error_message());
    $chosen = isset($_POST['items']) && is_array($_POST['items']) ? array_filter(wp_unslash($_POST['items']), 'is_string') : [];
    $items = array_intersect_key($package['items'], array_flip($chosen));
    if (!$items) sn_publish_back('No marcaste ninguna lección.');

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) sn_publish_back('No se pudo abrir el archivo. Súbelo otra vez.');
    $started = microtime(true);
    $created = $updated = 0;
    $done = $errors = [];
    foreach ($items as $key => $item) {
        // Shared hosting stops long requests; whatever is left stays in the list.
        if (microtime(true) - $started > SN_PUBLISH_SECONDS) break;
        $post = sn_publish_target($item, $package['items']);
        $result = sn_publish_apply($item, $post, $zip);
        if (is_wp_error($result)) $errors[] = $item['title'] . ': ' . $result->get_error_message();
        elseif ($post) $updated++;
        else $created++;
        $done[$key] = $item;
    }
    $zip->close();
    foreach ($done as $item) sn_publish_link_references($item);

    $notice = sprintf('Listo: %d actualizadas y %d nuevas.', $updated, $created);
    $left = count($items) - count($done);
    if ($left) $notice .= sprintf(' Quedan %d: pulsa "Publicar lo marcado" otra vez.', $left);
    if ($errors) $notice .= ' Con problemas: ' . implode(' | ', $errors);
    sn_publish_back($notice);
});

function sn_publish_button($action, $label, $class = 'button') {
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="' . esc_attr($action) . '">';
    wp_nonce_field($action);
    echo '<button class="' . esc_attr($class) . '">' . esc_html($label) . '</button></form>';
}

function sn_publish_screen() {
    $notice = get_user_meta(get_current_user_id(), '_sn_publish_notice', true);
    delete_user_meta(get_current_user_id(), '_sn_publish_notice');
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    $local = wp_get_environment_type() === 'local' || preg_match('/\.(local|test)$/', (string) $host);
    echo '<div class="wrap"><h1>Publicar SpanishNova</h1>';
    echo '<p style="font-size:15px">Estás en <strong>' . esc_html($host) . '</strong> (' . ($local ? 'WordPress local' : 'WordPress online') . ').</p>';
    if ($notice) echo '<div class="notice notice-info"><p>' . esc_html($notice) . '</p></div>';
    $path = sn_publish_pending();
    if ($path) {
        sn_publish_review($path);
    } else {
        echo '<h2>1. Descargar de aquí</h2><p>Se descarga a tu computadora. No cambia nada en esta página.</p>';
        echo '<div style="display:flex;gap:12px">';
        sn_publish_button('sn_publish_lessons', 'Descargar lecciones');
        sn_publish_button('sn_publish_theme', 'Descargar diseño');
        echo '</div>';
        echo '<h2 style="margin-top:2em">2. Traer lecciones a esta página</h2>';
        echo '<p>Sube el archivo de lecciones. Primero verás qué cambia; nada se guarda hasta que lo confirmes. No toca usuarios, progreso, comentarios ni suscriptores.</p>';
        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="sn_publish_upload">';
        wp_nonce_field('sn_publish_upload');
        echo '<input type="file" name="sn_file" accept=".zip" required> <button class="button button-primary">Ver qué cambia</button></form>';
        echo '<p class="description">Tamaño máximo en este servidor: ' . esc_html(size_format(wp_max_upload_size())) . '.</p>';
        echo '<p class="description">El archivo del diseño se sube en Apariencia &gt; Temas &gt; Añadir tema &gt; Subir tema.</p>';
    }
    echo '</div>';
}

function sn_publish_review($path) {
    $package = sn_publish_read($path);
    if (is_wp_error($package)) {
        echo '<p>' . esc_html($package->get_error_message()) . '</p>';
        sn_publish_button('sn_publish_discard', 'Volver');
        return;
    }
    $rows = [];
    $matched = [];
    $same = 0;
    foreach ($package['items'] as $key => $item) {
        $post = sn_publish_target($item, $package['items']);
        if ($post) $matched[$post->ID] = true;
        $changes = $post ? sn_publish_changes($item, $post) : ['nueva'];
        if ($changes) $rows[$key] = [$item, $changes];
        else $same++;
    }
    echo '<h2>Qué cambia</h2><p>Archivo de <strong>' . esc_html($package['source']) . '</strong>, descargado el ' . esc_html($package['created']) . '. ';
    echo esc_html(sprintf('%d con cambios, %d iguales.', count($rows), $same)) . '</p>';
    if ($rows) {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="sn_publish_apply">';
        wp_nonce_field('sn_publish_apply');
        echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th></th><th>Título</th><th>Tipo</th><th>Cambia</th></tr></thead><tbody>';
        foreach ($rows as $key => [$item, $changes]) {
            $id = 'sn-publish-' . md5($key);
            // Pages can hold content written only online, so they are never ticked by default.
            echo '<tr><td><input type="checkbox" name="items[]" id="' . esc_attr($id) . '" value="' . esc_attr($key) . '"' . ($item['type'] === 'page' ? '' : ' checked') . '></td>';
            echo '<td><label for="' . esc_attr($id) . '">' . esc_html($item['title']) . '</label></td>';
            echo '<td>' . esc_html($item['type'] === 'page' ? 'página' : $item['type']) . '</td><td>' . esc_html(implode(', ', $changes)) . '</td></tr>';
        }
        echo '</tbody></table><p>Las páginas vienen sin marcar: márcalas solo si las cambiaste.</p>';
        echo '<p><button class="button button-primary">Publicar lo marcado</button></p></form>';
    } else {
        echo '<p><strong>Todo está igual. No hay nada que publicar.</strong></p>';
    }
    $only_here = [];
    foreach (sn_publish_posts(spanishnova_lesson_types()) as $post) {
        if (!isset($matched[$post->ID])) $only_here[] = $post->post_title;
    }
    if ($only_here) {
        echo '<details style="margin:1em 0"><summary>' . esc_html(count($only_here) . ' lecciones están aquí pero no en el archivo. No se borran.') . '</summary><ul style="list-style:disc;padding-left:2em">';
        foreach ($only_here as $title) echo '<li>' . esc_html($title) . '</li>';
        echo '</ul></details>';
    }
    sn_publish_button('sn_publish_discard', $rows ? 'Salir sin publicar lo que falta' : 'Terminar');
}
