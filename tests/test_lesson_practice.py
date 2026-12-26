"""Regression checks for explicit Grammar → Practice assignments."""
import csv
import shutil
import subprocess
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
ROUTE = ROOT / "docs/content-system/route-plan"


def read_rows(name):
    with (ROUTE / name).open(encoding="utf-8-sig", newline="") as source:
        return list(csv.DictReader(source))


class LessonPracticeTests(unittest.TestCase):
    def test_assignments_reference_exact_curricular_slugs(self):
        rows = read_rows("route-inventory.csv")
        grammar = {r["Slug"] for r in rows if r["CPT"] == "Grammar"}
        practice = {r["Slug"] for r in rows if r["CPT"] == "Practice"}
        assignments = read_rows("grammar-practice-links.csv")
        links = {r["grammar_slug"]: r["practice_slug"] for r in assignments}
        self.assertEqual(len(links), len(assignments))
        self.assertTrue(links.keys() <= grammar)
        self.assertTrue(set(links.values()) <= practice)
        self.assertEqual(links["ser-presente"], "practice-verb-ser")
        self.assertNotIn("pronombres-interrogativos", links)
        self.assertNotIn("tener-presente", links)

    def test_basic_verbs_start_abilities_and_activities(self):
        rows = read_rows("route-inventory.csv")
        verbs = [r for r in rows if r["Slug"] == "basic-verbs"]
        self.assertEqual(len(verbs), 1)
        self.assertEqual(verbs[0]["Módulo"], "6")
        self.assertEqual(verbs[0]["Nombre del módulo"], "Abilities and activities")
        self.assertEqual(verbs[0]["CPT"], "Practice")
        self.assertLess(rows.index(verbs[0]), next(i for i, r in enumerate(rows) if r["Slug"] == "poder-presente"))
        self.assertGreater(rows.index(verbs[0]), next(i for i, r in enumerate(rows) if r["Slug"] == "ser-presente"))

    def test_template_hides_unassigned_practice(self):
        src = (ROOT / "single-grammar.php").read_text()
        self.assertIn("sn_assigned_lesson_practice($post_id)", src)
        self.assertNotIn("get_topic_recommendations", src)
        self.assertNotIn("$route['related']", src)
        self.assertIn("if ($assigned_practice)", src)
        self.assertIn("if ($has_resources || $assigned_practice)", src)
        self.assertIn("$has_resources || $assigned_practice || $flashcard_word", src)

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_resolver_with_wordpress_stubs(self):
        script = r"""<?php
define('ABSPATH', __DIR__);
define('OBJECT', 'OBJECT');
class WP_Post {
    public $ID, $post_name, $post_type, $post_status, $post_password;
    function __construct($id, $slug, $type, $status='publish', $password='') {
        $this->ID=$id; $this->post_name=$slug; $this->post_type=$type;
        $this->post_status=$status; $this->post_password=$password;
    }
}
$posts = [
  1 => new WP_Post(1,'ser-presente','grammar'),
  2 => new WP_Post(2,'pronombres-interrogativos','grammar'),
  3 => new WP_Post(3,'practice-verb-ser','practice'),
  4 => new WP_Post(4,'draft-practice','practice','draft'),
  5 => new WP_Post(5,'private-practice','practice','publish','password'),
  6 => new WP_Post(6,'wrong-type','vocabulary')
];
$meta=[];
function add_action(...$args) {}
function get_template_directory() { return getcwd(); }
function get_post($id) { global $posts; return $posts[$id] ?? null; }
function get_post_type($id) { return get_post($id)->post_type ?? null; }
function get_post_field($field,$id) { return get_post($id)->$field ?? ''; }
function get_page_by_path($slug,$output,$type) {
    global $posts;
    foreach ($posts as $post) if ($post->post_name===$slug && $post->post_type===$type) return $post;
    return null;
}
function metadata_exists($type,$id,$key) { global $meta; return array_key_exists($id,$meta); }
function get_post_meta($id,$key,$single) { global $meta; return $meta[$id] ?? ''; }
function absint($value) { return abs((int)$value); }
function check($actual,$expected) {
    if (($actual->ID ?? null) !== $expected) { fwrite(STDERR,'Unexpected practice assignment'); exit(1); }
}
require 'inc/lesson-navigation.php';
check(sn_assigned_lesson_practice(1),3);
check(sn_assigned_lesson_practice(2),null);
$meta[1]=0; check(sn_assigned_lesson_practice(1),null);
$meta[2]=3; check(sn_assigned_lesson_practice(2),3);
foreach ([4,5,6,999] as $id) { $meta[2]=$id; check(sn_assigned_lesson_practice(2),null); }
unset($meta[2]); $posts[3]->post_status='draft';
unset($meta[1]); check(sn_assigned_lesson_practice(1),null);
"""
        result = subprocess.run(["php"], input=script, text=True, cwd=ROOT, capture_output=True)
        self.assertEqual(result.returncode, 0, result.stderr)


if __name__ == "__main__":
    unittest.main()
