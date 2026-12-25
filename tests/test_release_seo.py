"""Focused pre-release SEO checks; runtime smoke test needs PHP CLI."""
import shutil
import subprocess
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PHP = shutil.which("php")


class TestReleaseSEO(unittest.TestCase):
    def test_seo_hooks_loaded(self):
        self.assertIn("'/inc/seo.php'", (ROOT / "functions.php").read_text())
        seo = (ROOT / "inc/seo.php").read_text()
        self.assertIn("add_filter('wp_robots'", seo)
        self.assertIn("add_filter('wp_sitemaps_taxonomies'", seo)
        self.assertIn("unset($taxonomies['grammar_tax'])", seo)
        self.assertIn("remove_action('wp_head', 'rel_canonical')", seo)

    def test_home_has_one_stable_heading(self):
        source = (ROOT / "front-page.php").read_text()
        self.assertEqual(source.count("<h1>"), 1)
        self.assertIn("<h1>Learn Spanish with SpanishNova</h1>", source)
        self.assertNotIn("<h1><?php echo esc_html(get_the_title", source)

    def test_tools_do_not_force_status_200(self):
        source = (ROOT / "inc/engagement.php").read_text()
        before_enqueue = source.split("add_action('wp_enqueue_scripts'", 1)[0]
        self.assertIn("is_404() || !is_front_page()", before_enqueue)
        self.assertNotIn("status_header(200)", before_enqueue)

    @unittest.skipUnless(PHP, "PHP CLI is not installed")
    def test_seo_runtime_policy(self):
        # Unit test the theme logic using WordPress API stubs, without a database.
        # The rendered head, real WP routing and active plugin still need staging.
        harness = r"""
define('ABSPATH', __DIR__);
$GLOBALS['hooks'] = [];
function add_filter($name, $cb, ...$rest) { $GLOBALS['hooks'][$name][] = $cb; }
function add_action($name, $cb, ...$rest) { add_filter($name, $cb, ...$rest); }
function apply_filters($name, $value) { foreach ($GLOBALS['hooks'][$name] ?? [] as $cb) { $value = $cb($value); } return $value; }
function wp_parse_url($url, $part) { return parse_url($url, $part); }
function wp_unslash($s) { return $s; }
function sanitize_key($s) { return preg_replace('/[^a-z0-9_-]/', '', strtolower($s)); }
function home_url($path) { return 'https://test.invalid/subdir' . $path; }
function untrailingslashit($path) { return rtrim($path, '/'); }
function is_404() { return $GLOBALS['missing'] ?? false; }
function is_search() { return $GLOBALS['search'] ?? false; }
function is_front_page() { return $GLOBALS['front'] ?? true; }
function add_query_arg($args, $base) { return $base . (strpos($base, '?') === false ? '?' : '&') . http_build_query($args); }
function get_post_type_archive_link($type) { return home_url('/' . $type . '/'); }
class WP_Term {
    public $term_id, $taxonomy, $slug, $name;
    function __construct($id, $tax, $slug, $name) {
        $this->term_id = $id; $this->taxonomy = $tax; $this->slug = $slug; $this->name = $name;
    }
}
function get_ancestors($id, $taxonomy, $kind) { return $id === 2 ? [1] : []; }
function get_term($id, $taxonomy) { return new WP_Term(1, 'grammar_tax', 'verbs', 'Verbs'); }
function check($condition, $name) {
    if (!$condition) { fwrite(STDERR, $name . PHP_EOL); exit(1); }
}
require 'inc/engagement.php';
require 'inc/seo.php';
$_GET = ['sn_tool' => 'level-test'];
$_SERVER['REQUEST_URI'] = '/subdir/?sn_tool=level-test';
check(spanishnova_active_tool() === 'level-test', 'tool root');
check(spanishnova_seo_canonical_url() === 'https://test.invalid/subdir/?sn_tool=level-test', 'tool canonical');
check(!spanishnova_seo_noindex(), 'test indexable');
$_SERVER['REQUEST_URI'] = '/subdir/missing/?sn_tool=level-test';
check(spanishnova_active_tool() === '', 'tool cannot mask another path');
$_SERVER['REQUEST_URI'] = '/subdir/?sn_tool=level-test';
$GLOBALS['missing'] = true;
check(spanishnova_active_tool() === '', 'tool cannot mask 404');
check(spanishnova_seo_noindex(), '404 noindex');
$GLOBALS['missing'] = false;
$_GET = ['sn_tool' => 'newsletter'];
check(spanishnova_seo_noindex(), 'newsletter noindex');
$_GET = [];
$GLOBALS['front'] = false;
$ctx = [
    'type' => 'grammar', 'fixed' => 'grammar', 'base' => home_url('/grammar/'),
    'global_search' => false, 'keyword' => '', 'level' => '', 'page' => 2,
    'topic' => new WP_Term(2, 'grammar_tax', 'past', 'Past'),
    'topic_key' => 'sn_category', 'total' => 13, 'invalid_page' => false,
];
$GLOBALS['spanishnova_catalog_seo'] = $ctx;
check(spanishnova_seo_canonical_url() === 'https://test.invalid/subdir/grammar/?sn_category=verbs&sn_subtopic=past&sn_page=2', 'grammar child and pagination canonical');
check(!spanishnova_seo_noindex(), 'single topic landing indexable');
$GLOBALS['spanishnova_catalog_seo']['level'] = 'starter';
check(spanishnova_seo_noindex(), 'combined facets noindex');
$GLOBALS['spanishnova_catalog_seo']['level'] = '';
$GLOBALS['spanishnova_catalog_seo']['keyword'] = '0';
check(spanishnova_seo_noindex(), 'search noindex even for 0');
$GLOBALS['spanishnova_catalog_seo']['invalid_page'] = true;
check(spanishnova_seo_canonical_url() === '', 'invalid page no canonical');
check(spanishnova_seo_noindex(), 'invalid page noindex');
$tax = apply_filters('wp_sitemaps_taxonomies', ['grammar_tax' => true, 'topic_tax' => true]);
check(!isset($tax['grammar_tax']) && isset($tax['topic_tax']), 'sitemap exclusion');
"""
        result = subprocess.run([PHP, "-r", harness], cwd=ROOT, capture_output=True, text=True)
        self.assertEqual(result.returncode, 0, result.stdout + result.stderr)


if __name__ == "__main__":
    unittest.main()
