"""Publishing lessons and theme between sites without touching IDs or private files."""
import json
from pathlib import Path
import subprocess
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[1]

# Small in-memory WordPress: only what the tool calls.
STUBS = r"""<?php
define('ABSPATH', '/'); 
class WP_Error { public $m; function __construct($c, $m = '') { $this->m = $m; } function get_error_message() { return $this->m; } }
$GLOBALS['posts'] = []; $GLOBALS['meta'] = []; $GLOBALS['terms'] = []; $GLOBALS['rel'] = []; $GLOBALS['home'] = 'http://local.test';
$GLOBALS['uploads'] = sys_get_temp_dir();
function is_wp_error($v) { return $v instanceof WP_Error; }
function add_action() {}
function spanishnova_lesson_types() { return ['grammar', 'vocabulary', 'readings', 'conversations', 'practice', 'resource']; }
function home_url($p = '') { return $GLOBALS['home'] . $p; }
function untrailingslashit($v) { return rtrim($v, '/'); }
function sanitize_title($v) { return strtolower(preg_replace('/[^A-Za-z0-9%_-]+/', '-', $v)); }
function wp_slash($v) { return is_array($v) ? array_map('wp_slash', $v) : (is_string($v) ? addslashes($v) : $v); }
function unslash($v) { return is_array($v) ? array_map('unslash', $v) : (is_string($v) ? stripslashes($v) : $v); }
function wp_check_filetype($n) { $t = ['png' => 'image/png', 'pdf' => 'application/pdf'][strtolower(pathinfo($n, PATHINFO_EXTENSION))] ?? false; return ['type' => $t]; }
function wp_upload_dir() { return ['basedir' => $GLOBALS['uploads']]; }
function wp_mkdir_p($d) { return is_dir($d) || mkdir($d, 0777, true); }
function get_current_user_id() { return 7; }
function get_post($id) { return $GLOBALS['posts'][$id] ?? null; }
function get_posts($a) {
    $out = [];
    foreach ($GLOBALS['posts'] as $p) {
        if (!in_array($p->post_type, (array) $a['post_type'], true) || !in_array($p->post_status, (array) $a['post_status'], true)) continue;
        if (isset($a['name']) && $p->post_name !== $a['name']) continue;
        if (isset($a['meta_key']) && ($GLOBALS['meta'][$p->ID][$a['meta_key']] ?? null) !== $a['meta_value']) continue;
        $out[] = ($a['fields'] ?? '') === 'ids' ? $p->ID : $p;
    }
    return $a['numberposts'] > 0 ? array_slice($out, 0, $a['numberposts']) : $out;
}
function get_post_meta($id, $k, $single = false) { $v = $GLOBALS['meta'][$id][$k] ?? null; return $single ? ($v ?? '') : ($v === null ? [] : [$v]); }
function update_post_meta($id, $k, $v) { $GLOBALS['meta'][$id][$k] = is_array($v) ? $v : (string) unslash($v); return true; }
function delete_post_meta($id, $k) { unset($GLOBALS['meta'][$id][$k]); return true; }
function get_post_thumbnail_id($p) { return (int) get_post_meta(is_object($p) ? $p->ID : $p, '_thumbnail_id', true); }
function set_post_thumbnail($p, $id) { return update_post_meta($p, '_thumbnail_id', $id); }
function delete_post_thumbnail($p) { return delete_post_meta($p, '_thumbnail_id'); }
function get_the_title($id) { return get_post($id)->post_title; }
function is_object_in_taxonomy($type, $tax) { return $type !== 'page' && $tax !== 'topic_tax'; }
function get_term($id) { return $GLOBALS['terms'][$id] ?? null; }
function get_term_by($f, $v, $tax) { foreach ($GLOBALS['terms'] as $t) if ($t->taxonomy === $tax && $t->slug === $v) return $t; return false; }
function wp_insert_term($n, $tax, $a) { $id = count($GLOBALS['terms']) + 500; $GLOBALS['terms'][$id] = (object) ['term_id' => $id, 'taxonomy' => $tax, 'name' => unslash($n), 'slug' => $a['slug'], 'parent' => $a['parent']]; return ['term_id' => $id]; }
function get_the_terms($p, $tax) { return array_map('get_term', $GLOBALS['rel'][$p->ID][$tax] ?? []); }
function wp_set_object_terms($id, $ids, $tax) { $GLOBALS['rel'][$id][$tax] = $ids; return $ids; }
function wp_insert_post($f) { $id = $f['ID'] ?? ($GLOBALS['posts'] ? max(array_keys($GLOBALS['posts'])) + 1 : 1); $f['ID'] = $id; $GLOBALS['posts'][$id] = (object) (unslash($f) + ['post_excerpt' => '', 'post_date' => '2026-01-01 00:00:00', 'post_date_gmt' => '2026-01-01 00:00:00', 'menu_order' => 0, 'post_status' => 'publish']); return $id; }
function wp_update_post($f) {
    $old = (array) get_post($f['ID']); $new = unslash($f);
    if ($old['post_name'] !== $new['post_name']) $GLOBALS['meta'][$f['ID']]['_wp_old_slug'] = $old['post_name'];
    $GLOBALS['posts'][$f['ID']] = (object) ($new + $old); return $f['ID'];
}
function wp_insert_attachment($f, $path) { $id = wp_insert_post($f + ['post_type' => 'attachment', 'post_name' => 'x', 'post_content' => '']); update_post_meta($id, '_wp_attached_file', substr($path, strlen($GLOBALS['uploads']) + 1)); return $id; }
function wp_update_attachment_metadata() {} function wp_generate_attachment_metadata() { return []; }
function check($ok, $what) { if (!$ok) { fwrite(STDERR, 'FAILED: ' . $what . "\n"); exit(1); } }
function site($home) { foreach (['posts', 'meta', 'terms', 'rel'] as $k) $GLOBALS[$k] = []; $GLOBALS['home'] = $home; $GLOBALS['uploads'] = tempnam(sys_get_temp_dir(), 'up'); unlink($GLOBALS['uploads']); mkdir($GLOBALS['uploads']); }
function lesson($id, $type, $slug, $content, $status = 'publish') { return wp_insert_post(wp_slash(['ID' => $id, 'post_type' => $type, 'post_name' => $slug, 'post_title' => 'T ' . $slug, 'post_content' => $content, 'post_status' => $status])); }
function export_zip() {
    $zip = new ZipArchive(); $path = tempnam(sys_get_temp_dir(), 'z'); $zip->open($path, ZipArchive::OVERWRITE);
    $items = array_map('sn_publish_item', sn_publish_posts(sn_publish_types()));
    $zip->addFromString('lessons.json', json_encode(['format' => SN_PUBLISH_FORMAT, 'version' => 1, 'source' => home_url(), 'items' => $items]));
    foreach ($items as $item) foreach (sn_publish_item_media($item) as $f) if (is_file($GLOBALS['uploads'] . '/' . $f)) $zip->addFile($GLOBALS['uploads'] . '/' . $f, 'uploads/' . $f);
    $zip->close(); return $path;
}
function pending($package) { $out = []; foreach ($package['items'] as $k => $i) { $p = sn_publish_target($i, $package['items']); $c = $p ? sn_publish_changes($i, $p) : ['nueva']; if ($c) $out[$k] = $c; } return $out; }
function publish($path, $package, $keys) {
    $zip = new ZipArchive(); $zip->open($path); $done = [];
    foreach ($keys as $k) { $i = $package['items'][$k]; $r = sn_publish_apply($i, sn_publish_target($i, $package['items']), $zip); check(!is_wp_error($r), $k . ' ' . (is_wp_error($r) ? $r->m : '')); $done[] = $i; }
    foreach ($done as $i) sn_publish_link_references($i);
}
"""


def run_php(body, *args):
    with tempfile.TemporaryDirectory() as folder:
        (Path(folder) / "wp-admin/includes").mkdir(parents=True)
        (Path(folder) / "wp-admin/includes/image.php").write_text("<?php")
        stubs = STUBS.replace("define('ABSPATH', '/');", "define('ABSPATH', " + json.dumps(folder + "/") + ");")
        script = Path(folder) / "test.php"
        script.write_text(stubs + "require " + json.dumps(str(ROOT / "inc/publish-tool.php")) + ";\n" + body)
        return subprocess.run(["php", "-d", "display_errors=stderr", "-d", "error_reporting=-1", str(script), *args],
                              capture_output=True, text=True)


class PublishToolTests(unittest.TestCase):
    def check_php(self, body, *args):
        result = run_php(body, *args)
        self.assertEqual((result.returncode, result.stderr), (0, ""), result.stdout + result.stderr)
        return result.stdout

    def test_lessons_update_in_place_and_nothing_is_deleted(self):
        self.check_php(r"""
site('http://local.test');
lesson(10, 'grammar', 'ser', "<p>It\\'s \"new\" \\ text</p> <a href=\"http://local.test/x/\">x</a> <img src=\"http://local.test/wp-content/uploads/2026/11/in.png\">");
lesson(11, 'practice', 'ser-practice', 'practice');
lesson(12, 'vocabulary', 'colors', 'same');
lesson(13, 'vocabulary', 'hidden', 'draft', 'draft');
lesson(14, 'grammar', 'renamed', 'moved');
update_post_meta(14, '_wp_old_slug', 'before');
update_post_meta(10, 'route_step', '3');
update_post_meta(10, '_sn_lesson_practice_id', 11);
$a1 = wp_insert_term('A1', 'level_tax', ['slug' => 'a1', 'parent' => 0])['term_id'];
$tense = wp_insert_term('Tenses', 'grammar_tax', ['slug' => 'tenses', 'parent' => 0])['term_id'];
$present = wp_insert_term('Present', 'grammar_tax', ['slug' => 'present', 'parent' => $tense])['term_id'];
wp_set_object_terms(10, [$a1], 'level_tax'); wp_set_object_terms(10, [$present], 'grammar_tax');
wp_mkdir_p($GLOBALS['uploads'] . '/2026/11');
file_put_contents($GLOBALS['uploads'] . '/2026/11/in.png', 'inline'); file_put_contents($GLOBALS['uploads'] . '/2026/11/top.png', 'top');
$image = wp_insert_attachment(['post_title' => 'Top', 'post_status' => 'inherit'], $GLOBALS['uploads'] . '/2026/11/top.png');
set_post_thumbnail(10, $image);
$file = export_zip();
check(pending(sn_publish_read($file)) === [], 'round trip on the same site has no changes');

site('https://online.test');
lesson(900, 'grammar', 'ser', 'old');
lesson(901, 'vocabulary', 'colors', 'same');
lesson(902, 'readings', 'only-online', 'keep');
lesson(903, 'grammar', 'before', 'moved');
update_post_meta(900, '_sn_comments_disabled', '1');
$package = sn_publish_read($file);
$changes = pending($package);
check(array_keys($changes) === ['grammar/ser', 'practice/ser-practice', 'grammar/renamed'], json_encode($changes));
check(!isset($package['items']['vocabulary/hidden']), 'drafts do not travel');
check(in_array('texto', $changes['grammar/ser'], true) && in_array('imagen destacada', $changes['grammar/ser'], true), 'changes are named');
publish($file, $package, array_keys($changes));
check(pending($package) === [], 'publishing leaves nothing pending: ' . json_encode(pending($package)));
$ser = sn_publish_find('grammar', 'ser');
check($ser->ID === 900, 'the lesson keeps its ID, so saved progress survives');
check(strpos($ser->post_content, "<p>It\\'s \"new\" \\ text</p>") === 0, 'quotes and backslashes survive: ' . $ser->post_content);
check(strpos($ser->post_content, 'local.test') === false && strpos($ser->post_content, 'https://online.test/x/') !== false, 'links point to this site');
check(sn_publish_find('grammar', 'renamed')->ID === 903, 'a renamed lesson is not duplicated');
check(get_post(902)->post_content === 'keep' && get_post(902)->post_status === 'publish', 'lessons missing from the file stay');
check(get_post_meta(900, '_sn_comments_disabled', true) === '1', 'comment setting stays');
check((int) get_post_meta(900, '_sn_lesson_practice_id', true) === sn_publish_find('practice', 'ser-practice')->ID, 'related lesson is linked by slug');
check(get_term(get_term_by('slug', 'present', 'grammar_tax')->parent)->slug === 'tenses', 'term parent is kept');
check(file_get_contents($GLOBALS['uploads'] . '/2026/11/in.png') === 'inline' && get_post_thumbnail_id(900) > 0, 'images arrive');
""")

    def test_file_paths_and_wrong_files_are_rejected(self):
        self.check_php(r"""
foreach (['../wp-config.php', '/etc/x.png', '2026/../../x.png', 'a/.htaccess', 'shell.php', 'C:/x.png', 'a\\..\\x.png'] as $bad) check(sn_publish_media_path($bad) === '', $bad);
check(sn_publish_media_path('2026/11/ok.png') === '2026/11/ok.png', 'valid path');
$zip = new ZipArchive(); $path = tempnam(sys_get_temp_dir(), 'z'); $zip->open($path, ZipArchive::OVERWRITE); $zip->addFromString('spanishnova/style.css', 'x'); $zip->close();
$error = sn_publish_read($path);
check(is_wp_error($error) && strpos($error->m, 'diseño') !== false, 'the theme file is explained');
check(sn_publish_clean_item(['type' => 'sn_subscriber', 'slug' => 'x']) === null, 'other post types are refused');
""")

    def test_theme_file_has_runtime_files_and_no_private_ones(self):
        with tempfile.TemporaryDirectory() as folder:
            for name in ["style.css", "functions.php", ".env.local", ".git/config", ".sync/a", "backups/a.php", "scripts/a.php",
                         "tests/a.php", "assets/css/a.css", "assets/.hidden", "inc/questions.json", "content/imported/a.html",
                         "content/wordpress-pages/a.html", "docs/content-system/route-plan/r.csv",
                         "docs/content-system/route-plan/README.md", "docs/a.md"]:
                path = Path(folder) / name
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_text("x")
            files = json.loads(self.check_php("echo json_encode(sn_publish_theme_files($argv[1]));", folder))
        self.assertEqual(files, ["assets/css/a.css", "content/wordpress-pages/a.html",
                                 "docs/content-system/route-plan/r.csv", "functions.php", "inc/questions.json", "style.css"])

    def test_theme_file_covers_every_file_the_theme_reads(self):
        files = json.loads(self.check_php("echo json_encode(sn_publish_theme_files($argv[1]));", str(ROOT)))
        for name in ["docs/content-system/route-plan/route-inventory.csv", "docs/content-system/roadmaps/vocabulary-roadmap.csv",
                     "docs/content-system/route-plan/grammar-practice-links.csv", "content/wordpress-pages/classes.html",
                     "content/wordpress-pages/contact.html", "content/wordpress-pages/donations.html", "inc/publish-tool.php"]:
            self.assertIn(name, files)


if __name__ == "__main__":
    unittest.main()
